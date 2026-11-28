<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\ExamParticipation;
use App\Models\ExamTemplate;
use App\Models\PolygonExercise;
use App\Models\ProblemAsset;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Models\School;
use App\Services\ExamScheduler;
use Database\Seeders\AquecimentoPolygonSeeder;
use Database\Seeders\AquecimentoProblemBankSeeder;
use Database\Seeders\AquecimentoTemplateSeeder;
use Database\Seeders\AquecimentoTestCasesSeeder;
use Database\Seeders\ExamTemplateSeeder;
use Database\Seeders\ProvaFinalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProvaAquecimentoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_aquecimento_problem_bank_seeder_imports_3_problems_with_diagrams_and_3_examples_idempotently(): void
    {
        Storage::fake('local');

        $seeder = new AquecimentoProblemBankSeeder;
        $seeder->run();

        $this->assertSame(3, ProblemBank::whereIn('code', AquecimentoProblemBankSeeder::CODES)->count());
        $this->assertSame(3, ProblemAsset::count());

        $aq01 = ProblemBank::where('code', 'AQ01')->with('statement.assets')->firstOrFail();
        $this->assertSame('Os pacotes de Kernighan', $aq01->name);
        $this->assertSame(5, $aq01->time_limit);
        $this->assertSame(256, $aq01->memory_limit);
        $this->assertSame('easy', $aq01->difficulty);
        $this->assertNotNull($aq01->statement_id);
        $this->assertCount(1, $aq01->statement->assets);

        $asset01 = $aq01->statement->assets->first();
        Storage::disk('local')->assertExists($asset01->disk_path);

        $html01 = (string) $aq01->statement->html;
        $this->assertStringContainsString("/problem-assets/{$asset01->uuid}", $html01);
        $this->assertStringContainsString('Exemplo 1', $html01);
        $this->assertStringContainsString('Exemplo 2', $html01);
        $this->assertStringContainsString('Exemplo 3', $html01);
        $this->assertStringNotContainsString('Nota para a organização', $html01);

        $aq03 = ProblemBank::where('code', 'AQ03')->with('statement.assets')->firstOrFail();
        $this->assertSame('A fila de compilação de Frances Allen', $aq03->name);
        $this->assertSame(5, $aq03->time_limit);
        $this->assertSame(256, $aq03->memory_limit);
        $this->assertSame('medium', $aq03->difficulty);
        $this->assertStringNotContainsString('Nota para a organização', (string) $aq03->statement->html);

        $firstStatementId = $aq01->statement_id;
        $firstUuid = $asset01->uuid;

        // Reexecução idempotente preserva statement_id, UUIDs e não duplica assets
        $seeder->run();
        $aq01->refresh();
        $this->assertSame($firstStatementId, $aq01->statement_id);
        $this->assertSame(3, ProblemAsset::count());
        $this->assertSame($firstUuid, $aq01->statement->assets->first()->uuid);
    }

    public function test_aquecimento_polygon_seeder_syncs_3_exercises_with_colors_solutions_and_cleans_orphans(): void
    {
        Storage::fake('local');
        $owner = $this->createAdminUser();

        $orphan = ProblemStatement::create([
            'html' => '<p>Antigo</p>',
            'css' => null,
            'created_by' => $owner->user_id,
        ]);

        (new AquecimentoProblemBankSeeder)->run();

        $seeder = new AquecimentoPolygonSeeder;
        $seeder->cleanupOrphanedStatements([$orphan->id]);
        $seeder->run();

        $this->assertDatabaseMissing('problem_statements', ['id' => $orphan->id]);
        $this->assertSame(3, PolygonExercise::whereIn('short_name', AquecimentoProblemBankSeeder::CODES)->count());

        $aq01 = PolygonExercise::where('short_name', 'AQ01')->with('statement.assets')->firstOrFail();
        $this->assertSame('Branco', $aq01->color_name);
        $this->assertSame('#F8FAFC', $aq01->color_hex);
        $this->assertCount(1, $aq01->statement->assets);
        $this->assertCount(3, $aq01->manual_tests);
        $this->assertStringContainsString('SUPORTA', (string) $aq01->solution_accept);
        $this->assertSame('python3', $aq01->additional_solutions[0]['language'] ?? null);

        $aq02 = PolygonExercise::where('short_name', 'AQ02')->firstOrFail();
        $this->assertSame('Verde', $aq02->color_name);
        $this->assertSame('#22C55E', $aq02->color_hex);

        $aq03 = PolygonExercise::where('short_name', 'AQ03')->firstOrFail();
        $this->assertSame('Azul', $aq03->color_name);
        $this->assertSame('#3B82F6', $aq03->color_hex);
    }

    public function test_aquecimento_test_cases_seeder_validates_and_installs_all_24_cases(): void
    {
        Storage::fake('local');
        $this->createAdminUser();

        (new AquecimentoProblemBankSeeder)->run();
        (new AquecimentoPolygonSeeder)->run();

        putenv('PROVA_FORCE_TESTCASE_BUILD=true');
        try {
            (new AquecimentoTestCasesSeeder)->run();
        } finally {
            putenv('PROVA_FORCE_TESTCASE_BUILD');
        }

        foreach (AquecimentoProblemBankSeeder::CODES as $code) {
            for ($i = 1; $i <= 8; $i++) {
                Storage::disk('local')->assertExists("problem_bank/{$code}/input/{$i}");
                Storage::disk('local')->assertExists("problem_bank/{$code}/output/{$i}");
            }

            $poly = PolygonExercise::where('short_name', $code)->firstOrFail();
            $this->assertSame(PolygonExercise::STATUS_PUBLISHED, $poly->status);
            $this->assertSame(8, $poly->calibration_results['summary']['total_tests'] ?? null);
        }
    }

    public function test_aquecimento_template_and_fase_final_remain_strictly_isolated(): void
    {
        Storage::fake('local');
        $this->createAdminUser();

        // 1. Rodar ProvaFinalSeeder isoladamente não deve criar AQ nem AQ01..AQ03
        putenv('PROVA_SKIP_TESTCASE_BUILD=true');
        try {
            $this->seed(ProvaFinalSeeder::class);
        } finally {
            putenv('PROVA_SKIP_TESTCASE_BUILD');
        }

        $this->assertSame(3, ExamTemplate::count());
        $this->assertDatabaseMissing('exam_templates', ['code' => 'AQ']);
        $this->assertDatabaseMissing('problem_bank', ['code' => 'AQ01']);

        // 2. Rodar os seeders do Aquecimento adiciona template AQ sem alterar N1/N2/N3
        (new AquecimentoProblemBankSeeder)->run();
        (new AquecimentoPolygonSeeder)->run();
        (new AquecimentoTemplateSeeder)->run();
        (new AquecimentoTemplateSeeder)->run();

        $this->assertSame(4, ExamTemplate::count());
        $this->assertSame(25, ProblemBank::count());

        $aq = ExamTemplate::where('code', 'AQ')->with('problems')->firstOrFail();
        $this->assertNull($aq->level);
        $this->assertSame(0, $aq->phase);
        $this->assertSame(60, $aq->duration);
        $this->assertSame(0, $aq->freeze_minutes);
        $this->assertSame(['AQ01', 'AQ02', 'AQ03'], $aq->problems->pluck('code')->all());

        // N1/N2/N3 permanecem intactos
        foreach (ExamTemplateSeeder::TEMPLATES as $code => $def) {
            $tpl = ExamTemplate::where('code', $code)->with('problems')->firstOrFail();
            $this->assertSame($def['level'], $tpl->level);
            $this->assertSame(1, $tpl->phase);
            $this->assertSame($def['problems'], $tpl->problems->pluck('code')->all());
        }
    }

    public function test_scheduling_aquecimento_accepts_all_levels_and_preserves_fase_final_eligibility(): void
    {
        Storage::fake('local');
        $admin = $this->createAdminUser();

        putenv('PROVA_SKIP_TESTCASE_BUILD=true');
        try {
            $this->seed(ProvaFinalSeeder::class);
        } finally {
            putenv('PROVA_SKIP_TESTCASE_BUILD');
        }

        (new AquecimentoProblemBankSeeder)->run();
        (new AquecimentoPolygonSeeder)->run();
        (new AquecimentoTemplateSeeder)->run();

        $school = School::firstOrCreate(['name' => 'IFMG - Campus Ouro Branco'], ['city' => 'Ouro Branco']);
        $teamN1 = $school->teams()->create(['name' => 'Time Aquecimento N1', 'level' => 1]);
        $teamN2 = $school->teams()->create(['name' => 'Time Aquecimento N2', 'level' => 2]);
        $teamN3 = $school->teams()->create(['name' => 'Time Aquecimento N3', 'level' => 3]);

        $aqTemplate = ExamTemplate::where('code', 'AQ')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('backend.exams.store'), [
            'template_id' => $aqTemplate->id,
            'start_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '09:00',
            'school_ids' => [$school->id],
            'team_ids' => [$teamN1->id, $teamN2->id, $teamN3->id],
        ]);

        $response->assertOk()->assertViewIs('backend.exams.scheduled');
        $contest = Contest::where('exam_template_id', $aqTemplate->id)->firstOrFail();

        $this->assertSame(60, (int) $contest->duration);
        $this->assertSame(0, (int) $contest->getRawOriginal('freeze_time'));
        $this->assertSame(3, $contest->problems()->count());
        $this->assertSame(3, $contest->users()->count());

        // Verifica ordem, cores oficiais dos balões, assets e limites derivados
        $problems = $contest->problems()->with(['statement.assets', 'languageLimits.language'])->get();
        $this->assertSame(['A', 'B', 'C'], $problems->pluck('short_name')->all());
        $this->assertSame(['Branco', 'Verde', 'Azul'], $problems->pluck('color_name')->all());
        $this->assertSame(['#F8FAFC', '#22C55E', '#3B82F6'], $problems->pluck('color_hex')->all());

        $problemA = $problems->firstWhere('short_name', 'A');
        $this->assertNotNull($problemA);
        $this->assertCount(1, $problemA->statement->assets);
        $this->assertSame(5, $problemA->time_limit);
        $this->assertSame(15, $problemA->languageLimits->first(fn ($l) => $l->language?->extension === 'py3')?->time_limit);
        $this->assertSame(11, $problemA->languageLimits->first(fn ($l) => $l->language?->extension === 'java21')?->time_limit);
        $this->assertSame(384, $problemA->languageLimits->first(fn ($l) => $l->language?->extension === 'java21')?->memory_limit);

        // Participações do Aquecimento ficam na fase 0
        $this->assertSame(3, ExamParticipation::where('contest_id', $contest->id)->where('phase', 0)->count());

        // Isolamento crítico: times que participaram do Aquecimento continuam 100% elegíveis e "nunca fizeram" na Fase Final (N1/N2/N3)
        $n1Template = ExamTemplate::where('code', 'N1')->firstOrFail();
        $scheduler = app(ExamScheduler::class);
        $eligibleN1 = $scheduler->eligibleTeams($n1Template, [$school->id]);
        $this->assertTrue($eligibleN1->contains('id', $teamN1->id));

        $createN1 = $this->actingAs($admin)->get(route('backend.exams.create', ['template_id' => $n1Template->id]));
        $createN1->assertOk();
        $createN1->assertDontSee('já fez:');
    }
}
