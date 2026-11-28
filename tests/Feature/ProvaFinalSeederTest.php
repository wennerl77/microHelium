<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\ExamTemplate;
use App\Models\PolygonExercise;
use App\Models\ProblemAsset;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Models\School;
use App\Services\ExamScheduler;
use App\Services\Statements\LegacyStatementConverter;
use Database\Seeders\ProvaPolygonSeeder;
use Database\Seeders\ProvaProblemBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProvaFinalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_statement_converter_renders_semantic_html_from_prova_markdown(): void
    {
        $converter = app(LegacyStatementConverter::class);

        $html = $converter->buildStructuredHtml([
            [
                'key' => 'description',
                'title' => 'Descrição',
                'text' => "Dados **N** e *K*, calcule `N * K`.\n\nSegunda linha.",
                'pre' => false,
            ],
            [
                'key' => 'sample_input',
                'title' => 'Exemplo de Entrada',
                'text' => '10 3 8 10',
                'pre' => true,
            ],
            [
                'key' => 'notes',
                'title' => 'Limites',
                'text' => "- `1 ≤ N, K ≤ 10^4`\n- `0 ≤ E ≤ 10^8`",
                'pre' => false,
            ],
        ]);

        $this->assertStringContainsString('<section data-section="description">', $html);
        $this->assertStringContainsString('<h2>Descrição</h2>', $html);
        $this->assertStringContainsString('<strong>N</strong>', $html);
        $this->assertStringContainsString('<em>K</em>', $html);
        $this->assertStringContainsString('<code>N * K</code>', $html);
        $this->assertStringContainsString('<pre><code>10 3 8 10</code></pre>', $html);
        $this->assertStringContainsString('<ul><li><code>1 ≤ N, K ≤ 10^4</code></li><li><code>0 ≤ E ≤ 10^8</code></li></ul>', $html);
    }

    public function test_prova_problem_bank_seeder_imports_22_problems_with_visual_assets_and_3_examples_idempotently(): void
    {
        Storage::fake('local');

        $seeder = new ProvaProblemBankSeeder;
        $seeder->run();

        $this->assertSame(22, ProblemBank::whereIn('code', ProvaProblemBankSeeder::CODES)->count());
        $this->assertSame(22, ProblemAsset::count());

        $i01 = ProblemBank::where('code', 'I01')->with('statement.assets')->firstOrFail();
        $this->assertSame('As fornadas de Turing', $i01->name);
        $this->assertSame(5, $i01->time_limit);
        $this->assertNotNull($i01->statement_id);
        $this->assertCount(1, $i01->statement->assets);

        $asset = $i01->statement->assets->first();
        Storage::disk('local')->assertExists($asset->disk_path);

        $html = (string) $i01->statement->html;
        $this->assertStringContainsString("/problem-assets/{$asset->uuid}", $html);
        $this->assertStringContainsString('Exemplo 1', $html);
        $this->assertStringContainsString('Exemplo 2', $html);
        $this->assertStringContainsString('Exemplo 3', $html);
        $this->assertStringNotContainsString('Nota para a organização', $html);

        // Limites folgados anti-loop infinito (<= 1500ms -> 5s base, >= 2000ms -> 8s base)
        $this->assertSame(5, ProblemBank::where('code', 'I08')->value('time_limit'));
        $this->assertSame(8, ProblemBank::where('code', 'I11')->value('time_limit'));
        $this->assertSame(8, ProblemBank::where('code', 'G02')->value('time_limit'));

        $firstStatementId = $i01->statement_id;
        $firstUuid = $asset->uuid;

        // Reexecução idempotente preserva statement_id, UUIDs e não duplica assets
        $seeder->run();
        $i01->refresh();
        $this->assertSame($firstStatementId, $i01->statement_id);
        $this->assertSame(22, ProblemAsset::count());
        $this->assertSame($firstUuid, $i01->statement->assets->first()->uuid);
    }

    public function test_prova_polygon_seeder_syncs_22_exercises_with_assets_and_cleans_orphans(): void
    {
        Storage::fake('local');
        $owner = $this->createAdminUser();

        $orphan = ProblemStatement::create([
            'html' => '<p>Antigo</p>',
            'css' => null,
            'created_by' => $owner->user_id,
        ]);

        (new ProvaProblemBankSeeder)->run();

        $seeder = new ProvaPolygonSeeder;
        $seeder->cleanupOrphanedStatements([$orphan->id]);
        $seeder->run();

        $this->assertDatabaseMissing('problem_statements', ['id' => $orphan->id]);
        $this->assertSame(22, PolygonExercise::whereIn('short_name', ProvaProblemBankSeeder::CODES)->count());

        $g02 = PolygonExercise::where('short_name', 'G02')->with('statement.assets')->firstOrFail();
        $this->assertSame('Placar dinâmico de Tarjan', $g02->name);
        $this->assertSame(8, $g02->time_limit);
        $this->assertNotNull($g02->statement_id);
        $this->assertCount(1, $g02->statement->assets);
        $this->assertCount(3, $g02->manual_tests);
        $this->assertStringContainsString('Fenwick', (string) $g02->solution_accept);
    }

    public function test_production_database_seeder_imports_only_fase_final_without_demo_data(): void
    {
        Storage::fake('local');
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, Contest::count());
        $this->assertSame(22, ProblemBank::count());
        $this->assertSame(3, ExamTemplate::count());
        $this->assertDatabaseMissing('users', ['username' => 'team1']);
        $this->assertDatabaseMissing('users', ['username' => 'judge1']);
        $this->assertDatabaseMissing('problem_bank', ['code' => 'PLACAR']);

        $n3 = ExamTemplate::where('code', 'N3')->with('problems')->firstOrFail();
        $this->assertSame(300, (int) $n3->duration);
        $this->assertSame(
            ['I02', 'T01', 'I05', 'T02', 'I06', 'T04', 'G01', 'G04', 'G02', 'G05', 'G03', 'G06'],
            $n3->problems->pluck('code')->all()
        );
    }

    public function test_dev_database_seeder_includes_demo_and_fase_final(): void
    {
        Storage::fake('local');
        $this->app->detectEnvironment(fn () => 'local');

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseHas('contests', ['name' => 'MicroHelium Demo Contest']);
        $this->assertDatabaseHas('users', ['username' => 'team1']);
        $this->assertSame(22, ProblemBank::whereIn('code', ProvaProblemBankSeeder::CODES)->count());
        $this->assertSame(22, PolygonExercise::whereIn('short_name', ProvaProblemBankSeeder::CODES)->count());
        $this->assertSame(3, ExamTemplate::count());
    }

    public function test_scheduling_fase_final_template_clones_assets_and_derives_language_limits(): void
    {
        Storage::fake('local');
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $admin = $this->createAdminUser();
        $school = School::firstOrCreate(['name' => 'IFMG - Campus Ouro Branco'], ['city' => 'Ouro Branco']);
        $school->teams()->create(['name' => 'Equipe Final', 'level' => 2]);

        $templateN2 = ExamTemplate::where('code', 'N2')->firstOrFail();
        $scheduler = app(ExamScheduler::class);
        $result = $scheduler->schedule($templateN2, now()->addHour(), [$school->id], $admin->user_id, phase: 2);

        $contest = $result['contest'];
        $this->assertSame(300, (int) $contest->duration);
        $this->assertSame(12, $contest->problems()->count());

        // Verifica clonagem independente de ProblemAsset e derivação de limite para Python (3x)
        $problemJ = $contest->problems()->where('short_name', 'J')->with(['statement.assets', 'languageLimits.language'])->firstOrFail();
        $this->assertSame('A revanche de Newton', $problemJ->name);
        $this->assertSame(5, $problemJ->time_limit);
        $this->assertCount(1, $problemJ->statement->assets);
        $clonedUuid = $problemJ->statement->assets->first()->uuid;
        $this->assertStringContainsString("/problem-assets/{$clonedUuid}", (string) $problemJ->statement->html);

        $pythonLimit = $problemJ->languageLimits->first(fn ($limit) => $limit->language?->extension === 'py3');
        $this->assertNotNull($pythonLimit);
        $this->assertSame(15, $pythonLimit->time_limit);

        $javaLimit = $problemJ->languageLimits->first(fn ($limit) => $limit->language?->extension === 'java21');
        $this->assertNotNull($javaLimit);
        $this->assertSame(11, $javaLimit->time_limit);
        $this->assertSame(384, $javaLimit->memory_limit);
    }
}
