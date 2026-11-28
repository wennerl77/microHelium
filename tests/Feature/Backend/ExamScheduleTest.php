<?php

namespace Tests\Feature\Backend;

use App\Models\Contest;
use App\Models\ExamParticipation;
use App\Models\ExamTemplate;
use App\Models\ProblemBank;
use App\Models\Run;
use App\Models\School;
use Database\Seeders\ExamTemplateSeeder;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExamScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function seedBank(): void
    {
        $codes = collect(ExamTemplateSeeder::TEMPLATES)->pluck('problems')->flatten()->unique();
        foreach ($codes as $code) {
            ProblemBank::create([
                'code' => $code, 'name' => "Q $code", 'difficulty' => 'easy', 'description' => 'd',
                'input_description' => 'i', 'output_description' => 'o', 'time_limit' => 1,
                'memory_limit' => 128, 'is_active' => true,
            ]);
        }
        $this->seed(ExamTemplateSeeder::class);
    }

    public function test_seeder_creates_three_templates_in_documented_order_and_is_idempotent(): void
    {
        $this->seedBank();
        $this->seed(ExamTemplateSeeder::class);

        $this->assertSame(3, ExamTemplate::count());
        $n2 = ExamTemplate::where('code', 'N2')->first();
        $this->assertSame(
            ['I03', 'T01', 'I04', 'T02', 'I07', 'I09', 'T03', 'T04', 'G01', 'G04', 'G05', 'G06'],
            $n2->problems->pluck('code')->all()
        );
        $this->assertSame(300, $n2->duration);
    }

    public function test_seeder_upgrades_legacy_prova1_template_without_overwriting_ui_edits(): void
    {
        $this->seedBank();
        $ids = ProblemBank::pluck('id', 'code');

        // Simula assinatura legada exata da Prova 1 em N2 (180 min + ordem antiga)
        $n2 = ExamTemplate::where('code', 'N2')->firstOrFail();
        $n2->update(['duration' => 180]);
        $n2->problems()->detach();
        foreach (['I03', 'T01', 'T02', 'I04', 'T03', 'T04', 'I07', 'I09', 'G01', 'G04', 'G05', 'G06'] as $i => $code) {
            $n2->problems()->attach($ids[$code], ['position' => $i + 1]);
        }

        // Edição manual da UI em N1 deve permanecer intacta
        ExamTemplate::where('code', 'N1')->update(['duration' => 90]);
        $this->seed(ExamTemplateSeeder::class);

        $this->assertSame(90, ExamTemplate::where('code', 'N1')->value('duration'));
        $this->assertSame(300, ExamTemplate::where('code', 'N2')->value('duration'));
        $this->assertSame(
            ['I03', 'T01', 'I04', 'T02', 'I07', 'I09', 'T03', 'T04', 'G01', 'G04', 'G05', 'G06'],
            ExamTemplate::where('code', 'N2')->firstOrFail()->problems->pluck('code')->all()
        );
    }

    public function test_seeder_fails_when_bank_is_missing_problems(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->seed(ExamTemplateSeeder::class);
    }

    public function test_schedule_creates_contest_with_ordered_problems_and_only_matching_level_teams(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola X']);
        $teamA = $school->teams()->create(['name' => 'A', 'level' => 2]);
        $teamA->members()->create(['name' => 'Carlos Silva', 'position' => 1]);
        $teamA->members()->create(['name' => 'Ana Souza', 'position' => 2]);
        $teamB = $school->teams()->create(['name' => 'B', 'level' => 2]);
        $school->teams()->create(['name' => 'C', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N2')->first();

        $response = $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$teamA->id, $teamB->id],
        ]);

        $response->assertOk()->assertViewIs('backend.exams.scheduled');
        $credentials = $response->viewData('credentials');
        $this->assertCount(2, $credentials);

        $credA = collect($credentials)->firstWhere('team', 'A');
        $this->assertNotNull($credA);
        $this->assertSame('Carlos Silva', $credA['leader']);
        $this->assertSame('Escola X', $credA['school']);
        $this->assertMatchesRegularExpression('/^team-[a-z0-9]{4}$/', $credA['username']);
        $this->assertSame(8, strlen($credA['password']));

        $userA = User::where('username', $credA['username'])->first();
        $this->assertNotNull($userA);
        $this->assertSame('A', $userA->fullname);
        $this->assertTrue(Hash::check($credA['password'], $userA->password));
        $this->assertTrue((bool) $userA->is_enabled);

        $contest = Contest::where('exam_template_id', $template->id)->firstOrFail();
        $this->assertSame(300, (int) $contest->duration);
        $this->assertTrue($contest->is_active);
        $this->assertSame(
            ['I03', 'T01', 'I04', 'T02', 'I07', 'I09', 'T03', 'T04', 'G01', 'G04', 'G05', 'G06'],
            $contest->problems->pluck('basename')->map('strtoupper')->all()
        );
        $this->assertSame(['A', 'B', 'C'], array_slice($contest->problems->pluck('short_name')->all(), 0, 3));
        $this->assertSame(2, $contest->users()->count());
        $this->assertDatabaseCount('exam_participations', 2);
    }

    public function test_team_can_retake_exam_only_when_explicitly_selected(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola X']);
        $teamA = $school->teams()->create(['name' => 'A', 'level' => 1]);
        $teamB = $school->teams()->create(['name' => 'B', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        // 1. Agenda prova 1 só com o time A
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$teamA->id],
        ])->assertOk();

        $firstUser = ExamParticipation::where('school_team_id', $teamA->id)->firstOrFail()->user;

        // 2. Tela de criação mostra selo "já fez:" para A e mantém B marcado por padrão
        $createRes = $this->actingAs($admin)->get(route('backend.exams.create', ['template_id' => $template->id]));
        $createRes->assertOk();
        $createRes->assertSee('já fez:');
        $createRes->assertSee('2 time(s) elegíveis N1');
        $createRes->assertSee('1 nunca fizeram');

        // 3. Reagenda explicitamente o time A em nova prova: recebe conta nova e nova participação
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$teamA->id],
        ])->assertOk();

        $this->assertSame(2, Contest::where('exam_template_id', $template->id)->count());
        $this->assertDatabaseCount('exam_participations', 2);

        $participations = ExamParticipation::where('school_team_id', $teamA->id)->get();
        $this->assertCount(2, $participations);
        $this->assertNotSame($firstUser->user_id, $participations->last()->user_id);
    }

    public function test_editing_template_does_not_change_existing_contest(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola X']);
        $teamA = $school->teams()->create(['name' => 'A', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id, 'start_time' => now()->addDay()->format('Y-m-d H:i:s'), 'school_ids' => [$school->id], 'team_ids' => [$teamA->id],
        ])->assertOk();

        $this->actingAs($admin)->put(route('backend.exam-templates.update', $template), [
            'name' => $template->name, 'duration' => 60, 'penalty' => 20, 'freeze_minutes' => 10,
            'problems' => [$template->problems->first()->id],
        ])->assertRedirect();

        $contest = Contest::where('exam_template_id', $template->id)->first();
        $this->assertSame(300, (int) $contest->duration);
        $this->assertSame(12, $contest->problems()->count());
        $this->assertSame(1, $template->fresh()->problems()->count());
    }

    public function test_templates_cannot_be_created_or_deleted_and_non_admin_is_blocked(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $template = ExamTemplate::first();

        $this->actingAs($admin)->post('/backend/exam-templates', [])->assertStatus(405);
        $this->actingAs($admin)->delete("/backend/exam-templates/{$template->id}")->assertStatus(405);
        $this->actingAs($this->createTestUser())->get(route('backend.exam-templates'))->assertStatus(403);
    }

    public function test_admin_pages_render(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        School::create(['name' => 'E'])->teams()->create(['name' => 'T', 'level' => 1]);

        foreach (['backend.exam-templates', 'backend.exams', 'backend.schools'] as $r) {
            $this->actingAs($admin)->get(route($r))->assertOk();
        }
        $this->actingAs($admin)->get(route('backend.exam-templates.edit', ExamTemplate::first()))->assertOk();
        $this->actingAs($admin)->get(route('backend.exams.create', ['template_id' => ExamTemplate::first()->id]))->assertOk();
    }

    public function test_exam_template_selection_ui_renders_continue_button_and_schedule_flow(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Instituto Alfa', 'city' => 'Belo Horizonte']);
        $school->teams()->create(['name' => 'Team 1', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        // 1. Templates listing has the "Agendar Prova" button pointing to create with template_id
        $templatesRes = $this->actingAs($admin)->get(route('backend.exam-templates'));
        $templatesRes->assertOk();
        $templatesRes->assertSee('Agendar Prova');
        $templatesRes->assertSee(route('backend.exams.create', ['template_id' => $template->id]));

        // 2. Exam create screen without template_id renders template select and visible "Continuar" button
        $createRes = $this->actingAs($admin)->get(route('backend.exams.create'));
        $createRes->assertOk();
        $createRes->assertSee('Template de prova');
        $createRes->assertSee('Continuar');
        $createRes->assertDontSee('Agendar Prova');

        // 3. Exam create screen with template_id renders template info and scheduling form
        $createWithTemplateRes = $this->actingAs($admin)->get(route('backend.exams.create', ['template_id' => $template->id]));
        $createWithTemplateRes->assertOk();
        $createWithTemplateRes->assertSee($template->name);
        $createWithTemplateRes->assertSee('Data e Horário de Início');
        $createWithTemplateRes->assertSee('name="start_date"', false);
        $createWithTemplateRes->assertSee('data-br-date', false);
        $createWithTemplateRes->assertSee('placeholder="dd/mm/aaaa"', false);
        $createWithTemplateRes->assertSee('name="start_time"', false);
        $createWithTemplateRes->assertSee('data-br-time', false);
        $createWithTemplateRes->assertSee('data-br-hour', false);
        $createWithTemplateRes->assertSee('data-br-minute', false);
        $createWithTemplateRes->assertSee('Horário do servidor:');
        $createWithTemplateRes->assertSee('name="duration"', false);
        $createWithTemplateRes->assertSee('value="'.$template->duration.'"', false);
        $createWithTemplateRes->assertSee('name="freeze_minutes"', false);
        $createWithTemplateRes->assertSee('value="'.$template->freeze_minutes.'"', false);
        $createWithTemplateRes->assertSee('Instituto Alfa');
        $createWithTemplateRes->assertSee('1 time(s) elegíveis N1');
        $createWithTemplateRes->assertSee('Agendar Prova');
    }

    public function test_schedule_creates_contest_with_separated_date_and_time_inputs(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Y']);
        $team = $school->teams()->create(['name' => 'Team N1', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        $targetDate = now()->addDays(2)->format('Y-m-d');
        $targetTime = '14:30';

        $response = $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_date' => $targetDate,
            'start_time' => $targetTime,
            'school_ids' => [$school->id],
            'team_ids' => [$team->id],
        ]);

        $response->assertOk()->assertViewIs('backend.exams.scheduled');
        $contest = Contest::where('exam_template_id', $template->id)->firstOrFail();
        $this->assertSame("$targetDate $targetTime:00", $contest->start_time->format('Y-m-d H:i:s'));
    }

    public function test_schedule_rejects_past_start_time_with_friendly_validation_error(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Z']);
        $team = $school->teams()->create(['name' => 'Team N1', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        $pastDate = now()->subDay()->format('Y-m-d');
        $pastTime = '10:00';

        $response = $this->actingAs($admin)->from(route('backend.exams.create', ['template_id' => $template->id]))
            ->post(route('backend.exams.store'), [
                'template_id' => $template->id,
                'start_date' => $pastDate,
                'start_time' => $pastTime,
                'school_ids' => [$school->id],
                'team_ids' => [$team->id],
            ]);

        $response->assertRedirect(route('backend.exams.create', ['template_id' => $template->id]));
        $response->assertSessionHasErrors('combined_start');
        $this->assertStringContainsString('posterior ao horário atual do servidor', session('errors')->first('combined_start'));
    }

    public function test_cancel_exam_disables_accounts_deletes_participations_soft_deletes_contest_preserves_runs_and_logs(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Cancel']);
        $team = $school->teams()->create(['name' => 'Time Cancel', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$team->id],
        ])->assertOk();

        $contest = Contest::where('exam_template_id', $template->id)->firstOrFail();
        $participation = ExamParticipation::where('contest_id', $contest->id)->firstOrFail();
        $teamUser = $participation->user;
        $problem = $contest->problems()->firstOrFail();
        $language = $contest->languages()->firstOrFail();

        $run = Run::create([
            'contest_id' => $contest->id,
            'site_id' => $teamUser->site_id,
            'user_id' => $teamUser->user_id,
            'problem_id' => $problem->id,
            'language_id' => $language->id,
            'run_number' => 1,
            'filename' => 'Main.cpp',
            'source_file' => 'runs/Main.cpp',
            'source_hash' => hash('sha256', 'int main(){}'),
            'contest_time' => 10,
            'status' => 'judged',
        ]);

        // Antes do cancelamento, a conta consegue acessar rotas autenticadas
        $this->actingAs($teamUser)->get(route('exercises'))->assertOk();

        $cancelRes = $this->actingAs($admin)->post(route('backend.exams.cancel', $contest));
        $cancelRes->assertRedirect(route('backend.exams'));

        $contest->refresh();
        $this->assertFalse((bool) $contest->is_active);
        $this->assertTrue($contest->trashed());
        $this->assertDatabaseCount('exam_participations', 0);
        $this->assertFalse((bool) $teamUser->fresh()->is_enabled);
        $this->assertDatabaseHas('runs', ['id' => $run->id]);
        $this->assertDatabaseHas('contest_logs', ['contest_id' => $contest->id, 'type' => 'warning']);

        // Listagem de provas não exibe a prova cancelada (a 1ª requisição exibe apenas o flash de sucesso)
        $this->actingAs($admin)->get(route('backend.exams'))
            ->assertViewHas('contests', fn ($contests) => $contests->where('id', $contest->id)->isEmpty());
        $this->actingAs($admin)->get(route('backend.exams'))->assertDontSee($contest->name);

        // EnsureAccountIsEnabled derruba a sessão aberta do time na próxima requisição
        $this->actingAs($teamUser->fresh())->get(route('exercises'))->assertRedirect(route('login'));
    }

    public function test_show_renders_exam_details_and_returns_404_for_non_exam_contest(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Show']);
        $team = $school->teams()->create(['name' => 'Time Show', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$team->id],
        ])->assertOk();

        $examContest = Contest::where('exam_template_id', $template->id)->firstOrFail();
        $participation = ExamParticipation::where('contest_id', $examContest->id)->firstOrFail();

        $showRes = $this->actingAs($admin)->get(route('backend.exams.show', $examContest));
        $showRes->assertOk();
        $showRes->assertSee($examContest->name);
        $showRes->assertSee('Time Show');
        $showRes->assertSee('Escola Show');
        $showRes->assertSee($participation->user->username);
        $showRes->assertSee('Remover da prova');

        // Contest comum (sem exam_template_id) retorna 404 em todas as ações de prova
        $regularContest = Contest::factory()->create(['exam_template_id' => null]);
        $this->actingAs($admin)->get(route('backend.exams.show', $regularContest))->assertNotFound();
        $this->actingAs($admin)->post(route('backend.exams.cancel', $regularContest))->assertNotFound();
        $this->actingAs($admin)->delete(route('backend.exams.teams.remove', [$regularContest, $team]))->assertNotFound();
    }

    public function test_remove_team_disables_account_deletes_participation_and_logs(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Rem']);
        $teamA = $school->teams()->create(['name' => 'Time A', 'level' => 1]);
        $teamB = $school->teams()->create(['name' => 'Time B', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$teamA->id, $teamB->id],
        ])->assertOk();

        $contest = Contest::where('exam_template_id', $template->id)->firstOrFail();
        $partA = ExamParticipation::where('contest_id', $contest->id)->where('school_team_id', $teamA->id)->firstOrFail();

        $res = $this->actingAs($admin)->delete(route('backend.exams.teams.remove', [$contest, $teamA]));
        $res->assertRedirect(route('backend.exams.show', $contest));

        $this->assertDatabaseMissing('exam_participations', ['id' => $partA->id]);
        $this->assertFalse((bool) $partA->user->fresh()->is_enabled);
        $this->assertTrue((bool) $contest->fresh()->is_active);
        $this->assertDatabaseHas('contest_logs', ['contest_id' => $contest->id, 'type' => 'warning']);

        // Remover time que não participa desta prova retorna 404
        $this->actingAs($admin)->delete(route('backend.exams.teams.remove', [$contest, $teamA]))->assertNotFound();
    }

    public function test_store_rejects_empty_team_ids_wrong_school_wrong_level_and_deduplicates_ids(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $schoolA = School::create(['name' => 'Escola A']);
        $schoolB = School::create(['name' => 'Escola B']);
        $teamA1 = $schoolA->teams()->create(['name' => 'A N1', 'level' => 1]);
        $teamA2 = $schoolA->teams()->create(['name' => 'A N2', 'level' => 2]);
        $teamB1 = $schoolB->teams()->create(['name' => 'B N1', 'level' => 1]);
        $templateN1 = ExamTemplate::where('code', 'N1')->first();
        $start = now()->addDay()->format('Y-m-d H:i:s');

        // Lista vazia
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $templateN1->id,
            'start_time' => $start,
            'school_ids' => [$schoolA->id],
            'team_ids' => [],
        ])->assertSessionHasErrors('team_ids');

        // Time de escola não selecionada
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $templateN1->id,
            'start_time' => $start,
            'school_ids' => [$schoolA->id],
            'team_ids' => [$teamB1->id],
        ])->assertSessionHasErrors('team_ids');

        // Time de nível diferente do template
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $templateN1->id,
            'start_time' => $start,
            'school_ids' => [$schoolA->id],
            'team_ids' => [$teamA2->id],
        ])->assertSessionHasErrors('team_ids');

        // Mesmo time duplicado no payload não falha e entra uma única vez
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $templateN1->id,
            'start_time' => $start,
            'school_ids' => [$schoolA->id],
            'team_ids' => [$teamA1->id, $teamA1->id],
        ])->assertOk();

        $this->assertDatabaseCount('exam_participations', 1);
    }

    public function test_api_and_web_contest_delete_cancel_exam_and_free_teams(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Del']);
        $team1 = $school->teams()->create(['name' => 'Time 1', 'level' => 1]);
        $team2 = $school->teams()->create(['name' => 'Time 2', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        // 1. Exclusão via API
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$team1->id],
        ])->assertOk();

        $contest1 = Contest::where('exam_template_id', $template->id)->firstOrFail();
        $user1 = ExamParticipation::where('contest_id', $contest1->id)->firstOrFail()->user;

        $this->actingAs($admin)->deleteJson("/api/contests/{$contest1->id}")->assertNoContent();
        $this->assertTrue($contest1->fresh()->trashed());
        $this->assertFalse((bool) $user1->fresh()->is_enabled);
        $this->assertDatabaseCount('exam_participations', 0);

        // 2. Exclusão via web (/backend/contest/{id}/delete)
        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$team2->id],
        ])->assertOk();

        $contest2 = Contest::where('exam_template_id', $template->id)->where('id', '!=', $contest1->id)->firstOrFail();
        $user2 = ExamParticipation::where('contest_id', $contest2->id)->firstOrFail()->user;

        $this->actingAs($admin)->delete("/backend/contest/{$contest2->id}/delete")->assertRedirect(route('backend.configurations'));
        $this->assertTrue($contest2->fresh()->trashed());
        $this->assertFalse((bool) $user2->fresh()->is_enabled);
        $this->assertDatabaseCount('exam_participations', 0);
    }

    public function test_school_and_team_can_be_deleted_after_exam_is_cancelled(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Free']);
        $team = $school->teams()->create(['name' => 'Time Free', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->first();

        $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'school_ids' => [$school->id],
            'team_ids' => [$team->id],
        ])->assertOk();

        $contest = Contest::where('exam_template_id', $template->id)->firstOrFail();

        // Enquanto a prova está ativa, remover time/escola é bloqueado
        $this->actingAs($admin)->delete(route('backend.schools.teams.destroy', $team))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('backend.schools.destroy', $school))->assertSessionHas('error');

        // Após cancelar a prova, ambos podem ser removidos
        $this->actingAs($admin)->post(route('backend.exams.cancel', $contest))->assertRedirect(route('backend.exams'));

        $this->actingAs($admin)->delete(route('backend.schools.teams.destroy', $team))->assertSessionHas('success');
        $this->actingAs($admin)->delete(route('backend.schools.destroy', $school))->assertSessionHas('success');
        $this->assertDatabaseMissing('schools', ['id' => $school->id]);
    }

    public function test_schedule_allows_custom_duration_and_freeze_minutes_per_exam_without_changing_template(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Custom']);
        $team = $school->teams()->create(['name' => 'Time Custom', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $template->id,
            'start_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '15:00',
            'duration' => 90,
            'freeze_minutes' => 15,
            'school_ids' => [$school->id],
            'team_ids' => [$team->id],
        ]);

        $response->assertOk()->assertViewIs('backend.exams.scheduled');
        $response->assertSee('90 min');
        $response->assertSee('15 min');

        $contest = Contest::where('exam_template_id', $template->id)->firstOrFail();
        $this->assertSame(90, (int) $contest->duration);
        $this->assertSame(15, (int) $contest->getRawOriginal('freeze_time'));

        // Template original permanece inalterado
        $template->refresh();
        $this->assertSame(300, (int) $template->duration);
        $this->assertSame(60, (int) $template->freeze_minutes);
    }

    public function test_schedule_validates_duration_and_freeze_minutes_bounds(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Validação']);
        $team = $school->teams()->create(['name' => 'Time Validação', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->firstOrFail();
        $basePayload = [
            'template_id' => $template->id,
            'start_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '15:00',
            'school_ids' => [$school->id],
            'team_ids' => [$team->id],
        ];

        // Duração menor que 1
        $this->actingAs($admin)->post(route('backend.exams.store'), array_merge($basePayload, [
            'duration' => 0,
            'freeze_minutes' => 0,
        ]))->assertSessionHasErrors('duration');

        // Duração maior que 10080
        $this->actingAs($admin)->post(route('backend.exams.store'), array_merge($basePayload, [
            'duration' => 10081,
            'freeze_minutes' => 60,
        ]))->assertSessionHasErrors('duration');

        // Congelamento negativo
        $this->actingAs($admin)->post(route('backend.exams.store'), array_merge($basePayload, [
            'duration' => 120,
            'freeze_minutes' => -1,
        ]))->assertSessionHasErrors('freeze_minutes');

        // Congelamento maior que a duração da prova
        $this->actingAs($admin)->post(route('backend.exams.store'), array_merge($basePayload, [
            'duration' => 45,
            'freeze_minutes' => 60,
        ]))->assertSessionHasErrors('freeze_minutes');

        // Campos enviados vazios no formulário
        $this->actingAs($admin)->post(route('backend.exams.store'), array_merge($basePayload, [
            'duration' => '',
            'freeze_minutes' => '',
        ]))->assertSessionHasErrors(['duration', 'freeze_minutes']);

        $this->assertSame(0, Contest::where('exam_template_id', $template->id)->count());
    }

    public function test_scheduler_clamps_template_freeze_when_only_short_duration_is_passed(): void
    {
        $this->seedBank();
        $admin = $this->createAdminUser();
        $school = School::create(['name' => 'Escola Clamp']);
        $school->teams()->create(['name' => 'Time Clamp', 'level' => 1]);
        $template = ExamTemplate::where('code', 'N1')->firstOrFail();

        $result = app(\App\Services\ExamScheduler::class)->schedule(
            $template,
            now()->addHour(),
            [$school->id],
            $admin->user_id,
            duration: 30,
        );

        $contest = $result['contest'];
        $this->assertSame(30, (int) $contest->duration);
        $this->assertSame(30, (int) $contest->getRawOriginal('freeze_time'));
    }
}
