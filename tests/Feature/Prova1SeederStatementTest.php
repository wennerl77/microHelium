<?php

namespace Tests\Feature;

use App\Models\PolygonExercise;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Services\Statements\LegacyStatementConverter;
use Database\Seeders\ProvaPolygonSeeder;
use Database\Seeders\ProvaProblemBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Prova1SeederStatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_statement_converter_renders_semantic_html_from_prova_markdown(): void
    {
        $converter = app(LegacyStatementConverter::class);

        $html = $converter->buildStructuredHtml([
            [
                'key' => 'description',
                'title' => 'Descrição',
                'text' => "Dados **N** e *M*, calcule `N % M`.\n\nSegunda linha.",
                'pre' => false,
            ],
            [
                'key' => 'sample_input',
                'title' => 'Exemplo de Entrada',
                'text' => '17 5',
                'pre' => true,
            ],
            [
                'key' => 'notes',
                'title' => 'Observações',
                'text' => "- `0 ≤ N ≤ 10^18`\n- `1 ≤ M ≤ 10^18`",
                'pre' => false,
            ],
        ]);

        $this->assertStringContainsString('<section data-section="description">', $html);
        $this->assertStringContainsString('<h2>Descrição</h2>', $html);
        $this->assertStringContainsString('<strong>N</strong>', $html);
        $this->assertStringContainsString('<em>M</em>', $html);
        $this->assertStringContainsString('<code>N % M</code>', $html);
        $this->assertStringContainsString('<pre><code>17 5</code></pre>', $html);
        $this->assertStringContainsString('<ul><li><code>0 ≤ N ≤ 10^18</code></li><li><code>1 ≤ M ≤ 10^18</code></li></ul>', $html);
    }

    public function test_prova_problem_bank_seeder_syncs_and_updates_statements_idempotently(): void
    {
        $bank = ProblemBank::create([
            'code' => 'I01',
            'name' => 'O resto da visita de Turing',
            'description' => 'Dados **N** e **M**.',
            'input_description' => 'Dois inteiros **N** e **M**.',
            'output_description' => 'Imprima `PAR` ou `IMPAR`.',
            'sample_input' => '17 5',
            'sample_output' => "IMPAR\n2",
            'notes' => '- `0 ≤ N ≤ 10^18`',
            'time_limit' => 1,
            'memory_limit' => 256,
            'difficulty' => 'easy',
            'is_active' => true,
        ]);

        $seeder = new ProvaProblemBankSeeder;
        $seeder->syncStatements();

        $bank->refresh();
        $this->assertNotNull($bank->statement_id);
        $firstStatementId = $bank->statement_id;
        $this->assertStringContainsString('<strong>N</strong>', (string) $bank->statement?->html);
        $this->assertStringContainsString('<code>PAR</code>', (string) $bank->statement?->html);

        // Second run updates in place without creating duplicate statements
        $bank->update(['description' => 'Nova descrição com *itálico*.']);
        $seeder->syncStatements();

        $bank->refresh();
        $this->assertSame($firstStatementId, $bank->statement_id);
        $this->assertSame(1, ProblemStatement::count());
        $this->assertStringContainsString('<em>itálico</em>', (string) $bank->statement?->html);
    }

    public function test_prova_polygon_seeder_syncs_statements_and_cleans_orphans(): void
    {
        $owner = $this->createAdminUser();

        $orphan = ProblemStatement::create([
            'html' => '<p>Antigo</p>',
            'css' => null,
            'created_by' => $owner->user_id,
        ]);

        $exercise = PolygonExercise::create([
            'name' => 'O resto da visita de Turing',
            'short_name' => 'I01',
            'basename' => 'i01_o_resto_da_visita_de_turing',
            'time_limit' => 1,
            'memory_limit' => 256,
            'output_limit' => 1024,
            'description' => 'Dados **N** e **M**.',
            'input_description' => 'Uma linha com **N** e **M**.',
            'output_description' => 'Imprima `PAR`.',
            'notes' => '- `0 ≤ N ≤ 10^18`',
            'created_by' => $owner->user_id,
        ]);

        $seeder = new ProvaPolygonSeeder;
        $seeder->cleanupOrphanedStatements([$orphan->id]);
        $seeder->syncStatements((int) $owner->user_id);

        $exercise->refresh();
        $this->assertDatabaseMissing('problem_statements', ['id' => $orphan->id]);
        $this->assertNotNull($exercise->statement_id);
        $this->assertSame((int) $owner->user_id, $exercise->statement?->created_by);
        $this->assertStringContainsString('<strong>N</strong>', (string) $exercise->statement?->html);
        $this->assertStringContainsString('<ul><li><code>0 ≤ N ≤ 10^18</code></li></ul>', (string) $exercise->statement?->html);
    }
}
