<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\ContestWizardController;
use App\Models\Contest;
use App\Models\PolygonExercise;
use App\Models\Problem;
use App\Models\ProblemAsset;
use App\Models\ProblemBank;
use App\Models\ProblemStatement;
use App\Services\Polygon\PolygonPublishService;
use App\Services\Practice\PracticePublisher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PolygonHtmlPublishTest extends TestCase
{
    private const MINIMAL_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    public function test_polygon_create_and_update_persist_sanitized_html_and_css(): void
    {
        $admin = $this->createAdminUser();

        $createResponse = $this->actingAs($admin)
            ->postJson('/api/backend/polygon', [
                'name' => 'Soma HTML',
                'short_name' => 'A',
                'basename' => 'soma-html',
                'html' => '<p>Calcule <strong>A + B</strong>.</p><script>alert(1)</script>',
                'css' => '.problem-statement-html p { color: #111827; }',
            ])
            ->assertCreated();

        $exerciseId = (int) $createResponse->json('data.id');
        $statementId = (int) $createResponse->json('data.statement_id');
        $this->assertGreaterThan(0, $statementId);

        $statement = ProblemStatement::findOrFail($statementId);
        $this->assertStringContainsString('<p>Calcule <strong>A + B</strong>.</p>', $statement->html);
        $this->assertStringNotContainsString('<script>', $statement->html);
        $this->assertStringContainsString('#111827', $statement->css);

        $this->actingAs($admin)
            ->putJson("/api/backend/polygon/{$exerciseId}", [
                'html' => '<h3>Entrada</h3><p>Dois inteiros ≤ 10<sup>9</sup>.</p><img src="javascript:alert(1)" alt="bad">',
                'css' => '.problem-statement-html h3 { font-weight: 700; } body { background: url(https://evil.test/x.png); }',
            ])
            ->assertOk()
            ->assertJsonPath('data.statement_id', $statementId);

        $statement->refresh();
        $this->assertStringContainsString('<h3>Entrada</h3>', $statement->html);
        $this->assertStringContainsString('<sup>9</sup>', $statement->html);
        $this->assertStringNotContainsString('javascript:', $statement->html);
        $this->assertStringContainsString('font-weight: 700', $statement->css);
        $this->assertStringNotContainsString('evil.test', $statement->css);

        $this->actingAs($admin)
            ->getJson("/api/backend/polygon/{$exerciseId}")
            ->assertOk()
            ->assertJsonPath('data.statement_id', $statementId)
            ->assertJsonPath('data.statement.id', $statementId);
    }

    public function test_polygon_to_bank_to_contest_and_practice_preserve_html_css_and_assets(): void
    {
        Storage::fake('local');
        $admin = $this->createAdminUser();

        // 1. Cria exercício no Polygon com enunciado HTML + CSS
        $createResponse = $this->actingAs($admin)
            ->postJson('/api/backend/polygon', [
                'name' => 'Grafo Visual',
                'short_name' => 'G',
                'basename' => 'grafo-visual',
                'time_limit' => 2,
                'memory_limit' => 256,
                'html' => '<p>Veja o grafo:</p>',
                'css' => '.problem-statement-html img { max-width: 100%; }',
            ])
            ->assertCreated();

        $exercise = PolygonExercise::findOrFail((int) $createResponse->json('data.id'));
        $draftStatementId = (int) $exercise->statement_id;

        // 2. Faz upload de imagem via /backend/problem-assets e insere no HTML
        $pngFile = UploadedFile::fake()->createWithContent(
            'grafo.png',
            (string) base64_decode(self::MINIMAL_PNG_BASE64)
        );

        $uploadResponse = $this->actingAs($admin)
            ->postJson('/backend/problem-assets', [
                'statement_id' => $draftStatementId,
                'image' => $pngFile,
            ])
            ->assertCreated();

        $draftAssetUuid = (string) $uploadResponse->json('uuid');
        $assetUrl = (string) $uploadResponse->json('url');
        $this->assertStringContainsString($draftAssetUuid, $assetUrl);

        $this->actingAs($admin)
            ->putJson("/api/backend/polygon/{$exercise->id}", [
                'html' => "<p>Veja o grafo:</p><img src=\"{$assetUrl}\" alt=\"grafo.png\" />",
                'css' => '.problem-statement-html img { max-width: 100%; }',
            ])
            ->assertOk();

        // Prepara testes e calibração para permitir publicação
        $testsDir = $exercise->getTempDirectory().'/tests';
        @mkdir($testsDir, 0775, true);
        file_put_contents($testsDir.'/001.in', "3 2\n");
        file_put_contents($testsDir.'/001.out', "SIM\n");

        $exercise->update([
            'status' => PolygonExercise::STATUS_CALIBRATED,
            'calibration_results' => [
                'summary' => ['accept_passed' => true],
                'cases' => [['number' => 1, 'is_sample' => true]],
            ],
        ]);

        // 3. Publica Polygon -> ProblemBank
        $publishService = app(PolygonPublishService::class);
        $bankResult = $publishService->publish($exercise->fresh(), 'bank');
        $this->assertSame('bank', $bankResult['target']);

        /** @var ProblemBank $bankProblem */
        $bankProblem = $bankResult['problem_bank']->fresh('statement.assets');
        $this->assertNotNull($bankProblem->statement_id);
        $this->assertNotSame($draftStatementId, $bankProblem->statement_id);
        $this->assertStringContainsString('max-width: 100%', (string) $bankProblem->statement?->css);
        $this->assertStringNotContainsString('## Entrada', (string) $bankProblem->description);

        $bankAsset = $bankProblem->statement?->assets->first();
        $this->assertInstanceOf(ProblemAsset::class, $bankAsset);
        $this->assertNotSame($draftAssetUuid, $bankAsset->uuid);
        $this->assertStringContainsString($bankAsset->uuid, (string) $bankProblem->statement?->html);

        // 4. Importa ProblemBank -> Contest Problem via ContestWizardController
        $contest = Contest::factory()->create();
        $added = ContestWizardController::addProblemsFromBank($contest->id, [$bankProblem->id]);
        $this->assertSame(1, $added);

        $contestProblem = Problem::where('contest_id', $contest->id)
            ->with('statement.assets')
            ->firstOrFail();

        $this->assertNotNull($contestProblem->statement_id);
        $this->assertNotSame($bankProblem->statement_id, $contestProblem->statement_id);
        $this->assertStringContainsString('max-width: 100%', (string) $contestProblem->statement?->css);
        $this->assertStringNotContainsString('## Entrada', (string) $contestProblem->description);

        $contestAsset = $contestProblem->statement?->assets->first();
        $this->assertInstanceOf(ProblemAsset::class, $contestAsset);
        $this->assertNotSame($bankAsset->uuid, $contestAsset->uuid);
        $this->assertStringContainsString($contestAsset->uuid, (string) $contestProblem->statement?->html);

        // 5. Publica ProblemBank -> Practice via PracticePublisher
        $publication = app(PracticePublisher::class)->publish($bankProblem, (string) $bankProblem->version, $admin);
        $practiceProblem = Problem::with('statement.assets')->findOrFail($publication->problem_id);

        $this->assertNotNull($practiceProblem->statement_id);
        $this->assertNotSame($bankProblem->statement_id, $practiceProblem->statement_id);
        $this->assertStringContainsString('max-width: 100%', (string) $practiceProblem->statement?->css);
        $practiceAsset = $practiceProblem->statement?->assets->first();
        $this->assertInstanceOf(ProblemAsset::class, $practiceAsset);
        $this->assertStringContainsString($practiceAsset->uuid, (string) $practiceProblem->statement?->html);
    }
}
