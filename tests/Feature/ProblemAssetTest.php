<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\Problem;
use App\Models\ProblemAsset;
use App\Models\ProblemStatement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProblemAssetTest extends TestCase
{
    use RefreshDatabase;

    private const ONE_BY_ONE_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function test_admin_can_upload_valid_image_for_statement(): void
    {
        Storage::fake('local');

        $admin = $this->createAdminUser();
        $statement = ProblemStatement::create([
            'html' => '<p>Enunciado</p>',
            'created_by' => $admin->user_id,
        ]);

        $file = $this->fakePng('diagrama.png');

        $response = $this->actingAs($admin)->postJson(route('backend.problem-assets.store'), [
            'statement_id' => $statement->id,
            'image' => $file,
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['uuid', 'url', 'original_name'])
            ->assertJsonPath('original_name', 'diagrama.png');

        $uuid = $response->json('uuid');
        $this->assertSame("/problem-assets/{$uuid}", $response->json('url'));

        Storage::disk('local')->assertExists("problem-assets/{$uuid}.png");

        $this->assertDatabaseHas('problem_assets', [
            'uuid' => $uuid,
            'statement_id' => $statement->id,
            'disk_path' => "problem-assets/{$uuid}.png",
            'original_name' => 'diagrama.png',
            'mime_type' => 'image/png',
            'uploaded_by' => $admin->user_id,
        ]);
    }

    public function test_non_admin_cannot_upload_problem_asset(): void
    {
        Storage::fake('local');

        $team = $this->createTestUser(['role' => 'team']);
        $statement = ProblemStatement::create(['html' => '<p>Enunciado</p>']);
        $file = $this->fakePng('diagrama.png');

        $this->post(route('backend.problem-assets.store'), [
            'statement_id' => $statement->id,
            'image' => $file,
        ])->assertRedirect();

        $this->actingAs($team)->postJson(route('backend.problem-assets.store'), [
            'statement_id' => $statement->id,
            'image' => $file,
        ])->assertForbidden();
    }

    public function test_upload_rejects_svg_oversized_file_and_invalid_statement(): void
    {
        Storage::fake('local');

        $admin = $this->createAdminUser();
        $statement = ProblemStatement::create(['html' => '<p>Enunciado</p>']);

        $svg = UploadedFile::fake()->createWithContent(
            'xss.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        $this->actingAs($admin)->postJson(route('backend.problem-assets.store'), [
            'statement_id' => $statement->id,
            'image' => $svg,
        ])->assertUnprocessable()->assertJsonValidationErrors(['image']);

        $oversized = UploadedFile::fake()->createWithContent(
            'huge.png',
            base64_decode(self::ONE_BY_ONE_PNG_BASE64).str_repeat("\0", 5200 * 1024)
        );

        $this->actingAs($admin)->postJson(route('backend.problem-assets.store'), [
            'statement_id' => $statement->id,
            'image' => $oversized,
        ])->assertUnprocessable()->assertJsonValidationErrors(['image']);

        $valid = $this->fakePng('ok.png');

        $this->actingAs($admin)->postJson(route('backend.problem-assets.store'), [
            'statement_id' => 999999,
            'image' => $valid,
        ])->assertUnprocessable()->assertJsonValidationErrors(['statement_id']);
    }

    public function test_team_cannot_access_asset_before_contest_starts_but_can_after_start(): void
    {
        Storage::fake('local');

        $contest = Contest::factory()->create([
            'is_active' => true,
            'is_public' => false,
            'start_time' => now()->addHour(),
        ]);
        $otherContest = Contest::factory()->create([
            'is_active' => true,
            'is_public' => false,
            'start_time' => now()->subHour(),
        ]);

        $admin = $this->createAdminUser();
        $team = $this->createTestUser(['role' => 'team', 'contest_id' => $contest->id]);
        $outsider = $this->createTestUser(['role' => 'team', 'contest_id' => $otherContest->id]);

        $statement = ProblemStatement::create(['html' => '<p>Com imagem</p>']);
        Problem::factory()->create([
            'contest_id' => $contest->id,
            'statement_id' => $statement->id,
        ]);

        $asset = $this->createStoredAsset($statement, $admin->user_id);

        // Antes da prova: equipe da competição é bloqueada; admin pode visualizar.
        $this->actingAs($team)->get($this->assetUrl($asset))->assertNotFound();
        $this->actingAs($admin)->get($this->assetUrl($asset))->assertOk();

        // Após o início da prova: equipe da competição acessa com headers seguros;
        // equipe de outra competição privada continua bloqueada.
        $contest->update(['start_time' => now()->subMinutes(5)]);

        $this->actingAs($outsider)->get($this->assetUrl($asset))->assertNotFound();

        $response = $this->actingAs($team)->get($this->assetUrl($asset));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }

    public function test_unlinked_statement_asset_requires_backend_user(): void
    {
        Storage::fake('local');

        $admin = $this->createAdminUser();
        $team = $this->createTestUser(['role' => 'team']);
        $statement = ProblemStatement::create(['html' => '<p>Rascunho Polygon</p>']);

        $asset = $this->createStoredAsset($statement, $admin->user_id);

        $this->actingAs($team)->get($this->assetUrl($asset))->assertForbidden();

        $response = $this->actingAs($admin)->get($this->assetUrl($asset));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }

    public function test_missing_asset_returns_404(): void
    {
        Storage::fake('local');

        $admin = $this->createAdminUser();

        $this->actingAs($admin)
            ->get(route('problem-assets.show', ['uuid' => (string) Str::uuid()]))
            ->assertNotFound();

        $statement = ProblemStatement::create(['html' => '<p>Sem arquivo</p>']);
        $asset = ProblemAsset::create([
            'uuid' => (string) Str::uuid(),
            'statement_id' => $statement->id,
            'disk_path' => 'problem-assets/missing.png',
            'original_name' => 'missing.png',
            'mime_type' => 'image/png',
            'size_bytes' => 128,
            'uploaded_by' => $admin->user_id,
        ]);

        $this->actingAs($admin)->get($this->assetUrl($asset))->assertNotFound();
    }

    private function fakePng(string $name = 'diagrama.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            (string) base64_decode(self::ONE_BY_ONE_PNG_BASE64)
        );
    }

    private function createStoredAsset(ProblemStatement $statement, int $uploadedBy): ProblemAsset
    {
        $uuid = (string) Str::uuid();
        $diskPath = "problem-assets/{$uuid}.png";
        $file = $this->fakePng('figura.png');

        Storage::disk('local')->putFileAs('problem-assets', $file, "{$uuid}.png");

        return ProblemAsset::create([
            'uuid' => $uuid,
            'statement_id' => $statement->id,
            'disk_path' => $diskPath,
            'original_name' => 'figura.png',
            'mime_type' => 'image/png',
            'size_bytes' => (int) $file->getSize(),
            'uploaded_by' => $uploadedBy,
        ]);
    }

    private function assetUrl(ProblemAsset $asset): string
    {
        return route('problem-assets.show', ['uuid' => $asset->uuid]);
    }
}
