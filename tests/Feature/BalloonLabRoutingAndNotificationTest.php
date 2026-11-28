<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Contest;
use App\Models\Lab;
use App\Models\LabAssignment;
use App\Models\Language;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Score;
use App\Models\Site;
use App\Models\Task;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalloonLabRoutingAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_balloon_service_routes_balloon_to_teams_lab_and_pc_and_notifies_only_that_labs_staff(): void
    {
        $contest = Contest::factory()->create(['is_active' => true, 'is_practice' => false]);
        $site = Site::factory()->for($contest)->create();
        $labs = Lab::ensureDefaultsForSite($site);

        $staff1 = $this->createTestUser(['user_type' => User::TYPE_STAFF]);
        $staff2 = $this->createTestUser(['user_type' => User::TYPE_STAFF]);
        $labs[0]->update(['staff_id' => $staff1->user_id]);
        $labs[1]->update(['staff_id' => $staff2->user_id]);

        $team1 = $this->createTestUser([
            'user_type' => User::TYPE_TEAM,
            'fullname' => 'Equipe Lab Um',
            'contest_id' => $contest->id,
            'site_id' => $site->id,
        ]);
        $team2 = $this->createTestUser([
            'user_type' => User::TYPE_TEAM,
            'fullname' => 'Equipe Lab Dois',
            'contest_id' => $contest->id,
            'site_id' => $site->id,
        ]);

        LabAssignment::create([
            'site_id' => $site->id,
            'lab_id' => $labs[0]->id,
            'user_id' => $team1->user_id,
            'pc_number' => 7,
        ]);
        LabAssignment::create([
            'site_id' => $site->id,
            'lab_id' => $labs[1]->id,
            'user_id' => $team2->user_id,
            'pc_number' => 14,
        ]);

        $language = Language::factory()->for($contest)->create();
        $problemA = Problem::factory()->for($contest)->create([
            'short_name' => 'A',
            'name' => 'Soma Simples',
            'color_name' => 'Vermelho',
            'color_hex' => '#EF4444',
        ]);
        $problemB = Problem::factory()->for($contest)->create([
            'short_name' => 'B',
            'name' => 'Produto',
            'color_name' => 'Azul',
            'color_hex' => '#3B82F6',
        ]);
        $ac = Answer::factory()->for($contest)->create([
            'name' => 'Yes',
            'short_name' => 'AC',
            'is_accepted' => true,
            'is_fake' => false,
        ]);

        $run1 = Run::factory()->judged($ac)->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team1->user_id,
            'problem_id' => $problemA->id,
            'language_id' => $language->id,
        ]);
        $run2 = Run::factory()->judged($ac)->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team2->user_id,
            'problem_id' => $problemB->id,
            'language_id' => $language->id,
        ]);

        Score::updateScore($run1);
        Score::updateScore($run2);

        $task1 = Task::where('user_id', $team1->user_id)->where('problem_id', $problemA->id)->firstOrFail();
        $task2 = Task::where('user_id', $team2->user_id)->where('problem_id', $problemB->id)->firstOrFail();

        $this->assertSame($labs[0]->id, $task1->lab_id);
        $this->assertSame(7, $task1->pc_number);
        $this->assertSame($labs[1]->id, $task2->lab_id);
        $this->assertSame(14, $task2->pc_number);

        // Staff do Lab 1 recebe apenas a tarefa do Lab 1 com equipe, cor e PC 07.
        $this->actingAs($staff1)->getJson('/api/frontend/staff/notifications')
            ->assertOk()
            ->assertJsonPath('data.has_assigned_lab', true)
            ->assertJsonPath('data.lab.lab_number', 1)
            ->assertJsonPath('data.pending_count', 1)
            ->assertJsonPath('data.tasks.0.id', $task1->id)
            ->assertJsonPath('data.tasks.0.pc_number', 7)
            ->assertJsonPath('data.tasks.0.color_name', 'Vermelho')
            ->assertJsonPath('data.tasks.0.color_hex', '#EF4444')
            ->assertJsonPath('data.tasks.0.team_name', 'Equipe Lab Um');

        // Staff do Lab 2 recebe apenas a tarefa do Lab 2.
        $this->actingAs($staff2)->getJson('/api/frontend/staff/notifications')
            ->assertOk()
            ->assertJsonPath('data.lab.lab_number', 2)
            ->assertJsonPath('data.pending_count', 1)
            ->assertJsonPath('data.tasks.0.id', $task2->id)
            ->assertJsonPath('data.tasks.0.pc_number', 14);

        // /staff/tasks também fica escopado ao lab do staff.
        $this->actingAs($staff1)->get('/staff/tasks')
            ->assertOk()
            ->assertSee('Equipe Lab Um')
            ->assertSee('PC 07')
            ->assertDontSee('Equipe Lab Dois');

        // Staff do Lab 1 NÃO pode concluir tarefa do Lab 2 (nem via API nem via POST web).
        $this->actingAs($staff1)->postJson("/api/frontend/staff/tasks/{$task2->id}/complete")->assertStatus(403);
        $this->actingAs($staff1)->post("/staff/tasks/{$task2->id}/complete")->assertStatus(403);

        // Staff do Lab 1 conclui a tarefa do Lab 1 com sucesso.
        $this->actingAs($staff1)->postJson("/api/frontend/staff/tasks/{$task1->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'done');

        $this->assertSame('done', $task1->fresh()->status);
    }

    public function test_unassigned_staff_receives_clear_empty_state_and_cannot_view_other_labs(): void
    {
        $contest = Contest::factory()->create(['is_active' => true]);
        $site = Site::factory()->for($contest)->create();
        $labs = Lab::ensureDefaultsForSite($site);
        $team = $this->createTestUser([
            'user_type' => User::TYPE_TEAM,
            'fullname' => 'Equipe Oculta Lab 1',
            'contest_id' => $contest->id,
            'site_id' => $site->id,
        ]);

        Task::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'lab_id' => $labs[0]->id,
            'pc_number' => 3,
            'user_id' => $team->user_id,
            'status' => 'pending',
        ]);

        $unassignedStaff = $this->createTestUser(['user_type' => User::TYPE_STAFF]);

        $this->actingAs($unassignedStaff)->getJson('/api/frontend/staff/notifications')
            ->assertOk()
            ->assertJsonPath('data.has_assigned_lab', false)
            ->assertJsonPath('data.pending_count', 0)
            ->assertJsonCount(0, 'data.tasks');

        $this->actingAs($unassignedStaff)->get('/staff/tasks')
            ->assertOk()
            ->assertSee('ainda não está vinculada a nenhum laboratório')
            ->assertDontSee($team->fullname);
    }

    public function test_staff_assigned_to_multiple_contests_sees_private_contests_and_their_tasks(): void
    {
        $demoContest = Contest::factory()->create([
            'name' => 'Demo Contest',
            'is_active' => true,
            'is_public' => true,
            'start_time' => now()->subMinutes(10),
            'duration' => 300,
        ]);
        $demoSite = Site::factory()->for($demoContest)->create();
        $demoLabs = Lab::ensureDefaultsForSite($demoSite);

        $scheduledContest = Contest::factory()->create([
            'name' => 'Prova Turing N1',
            'is_active' => true,
            'is_public' => false,
            'start_time' => now()->subMinutes(5),
            'duration' => 300,
        ]);
        $scheduledSite = Site::factory()->for($scheduledContest)->create();
        $scheduledLabs = Lab::ensureDefaultsForSite($scheduledSite);

        $staff = $this->createTestUser(['user_type' => User::TYPE_STAFF, 'contest_id' => null, 'site_id' => null]);
        $demoLabs[0]->update(['staff_id' => $staff->user_id]);
        $scheduledLabs[0]->update(['staff_id' => $staff->user_id]);

        $teamScheduled = $this->createTestUser([
            'user_type' => User::TYPE_TEAM,
            'fullname' => 'Equipe Prova N1',
            'contest_id' => $scheduledContest->id,
            'site_id' => $scheduledSite->id,
        ]);

        Task::factory()->create([
            'contest_id' => $scheduledContest->id,
            'site_id' => $scheduledSite->id,
            'lab_id' => $scheduledLabs[0]->id,
            'pc_number' => 9,
            'user_id' => $teamScheduled->user_id,
            'description' => 'Balao Prova N1',
            'status' => 'pending',
        ]);

        // O relógio/seleção de contests do Staff inclui a prova privada além da Demo.
        $clocks = $this->actingAs($staff)->getJson('/api/contest/clocks')->assertOk()->json();
        $this->assertContains('Prova Turing N1', array_column($clocks, 'name'));
        $this->assertContains('Demo Contest', array_column($clocks, 'name'));

        // Na tela de tarefas (geral e filtrada pelo outro contest), enxerga as tarefas da Prova N1.
        $this->actingAs($staff)->get('/staff/tasks')
            ->assertOk()
            ->assertSee('Prova Turing N1')
            ->assertSee('Balao Prova N1');

        $this->actingAs($staff)->get('/staff/tasks?contest_id='.$scheduledContest->id)
            ->assertOk()
            ->assertSee('Balao Prova N1');

        // Notificações em tempo real também trazem balões da Prova N1.
        $this->actingAs($staff)->getJson('/api/frontend/staff/notifications')
            ->assertOk()
            ->assertJsonPath('data.pending_count', 1)
            ->assertJsonPath('data.tasks.0.contest_name', 'Prova Turing N1')
            ->assertJsonPath('data.tasks.0.pc_number', 9);
    }
}
