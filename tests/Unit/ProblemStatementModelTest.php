<?php

namespace Tests\Unit;

use App\Models\Contest;
use App\Models\PolygonExercise;
use App\Models\Problem;
use App\Models\ProblemAsset;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProblemStatementModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_plain_summary_strips_html_preserves_word_boundaries_and_truncates(): void
    {
        $statement = ProblemStatement::create([
            'html' => '<section><h2>Descrição</h2><p>Dado um grafo &amp; <strong>N</strong> vértices.</p><p>Calcule o menor caminho.</p></section>',
            'css' => null,
        ]);

        $summary = $statement->plainSummary(40);

        $this->assertSame('Descrição Dado um grafo & N vértices. Ca...', $summary);
        $this->assertSame('Descrição Dado um grafo & N vértices. Calcule o menor caminho.', $statement->plainSummary(200));
    }

    public function test_duplicate_clones_statement_and_assets_independently(): void
    {
        $author = User::factory()->create();
        $publisher = User::factory()->create();

        $original = ProblemStatement::create([
            'html' => '<p>Veja a figura:</p><img src="/problem-assets/orig-uuid-123" alt="grafo">',
            'css' => '.problem-statement-html p { margin: 0; }',
            'created_by' => $author->user_id,
        ]);

        $asset = ProblemAsset::create([
            'uuid' => 'orig-uuid-123',
            'statement_id' => $original->id,
            'disk_path' => 'statements/1/grafo.png',
            'original_name' => 'grafo.png',
            'mime_type' => 'image/png',
            'size_bytes' => 2048,
            'uploaded_by' => $author->user_id,
        ]);

        $copy = $original->duplicate($publisher->user_id);

        $this->assertNotSame($original->id, $copy->id);
        $this->assertSame($publisher->user_id, $copy->created_by);
        $this->assertSame($original->css, $copy->css);
        $this->assertCount(1, $copy->assets);

        $copiedAsset = $copy->assets->first();
        $this->assertNotNull($copiedAsset);
        $this->assertNotSame($asset->id, $copiedAsset->id);
        $this->assertNotSame($asset->uuid, $copiedAsset->uuid);
        $this->assertSame('statements/1/grafo.png', $copiedAsset->disk_path);
        $this->assertStringContainsString($copiedAsset->uuid, $copy->html);
        $this->assertStringNotContainsString($asset->uuid, $copy->html);

        // Excluir a cópia não afeta o original.
        $copy->delete();
        $this->assertDatabaseHas('problem_statements', ['id' => $original->id]);
        $this->assertDatabaseHas('problem_assets', ['id' => $asset->id]);
    }

    public function test_shared_has_problem_statement_trait_works_across_all_three_models(): void
    {
        $user = User::factory()->create();
        $contest = Contest::factory()->create();

        $statement = ProblemStatement::create([
            'html' => '<p>Enunciado compartilhado</p>',
            'css' => null,
            'created_by' => $user->user_id,
        ]);

        $problem = Problem::create([
            'contest_id' => $contest->id,
            'short_name' => 'A',
            'name' => 'Problema A',
            'basename' => 'problema_a',
            'statement_id' => $statement->id,
        ]);

        $bank = ProblemBank::create([
            'code' => 'BANK-001',
            'name' => 'Banco 1',
            'description' => 'Desc',
            'input_description' => 'In',
            'output_description' => 'Out',
            'statement_id' => $statement->id,
        ]);

        $polygon = PolygonExercise::create([
            'contest_id' => $contest->id,
            'name' => 'Polygon 1',
            'short_name' => 'B',
            'basename' => 'polygon_1',
            'created_by' => $user->user_id,
            'statement_id' => $statement->id,
        ]);

        $this->assertSame($statement->id, $problem->statement?->id);
        $this->assertSame($statement->id, $bank->statement?->id);
        $this->assertSame($statement->id, $polygon->statement?->id);
    }
}
