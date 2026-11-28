<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\Language;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Site;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubmissionCooldownTest extends TestCase
{
    use RefreshDatabase;

    private function createRunningEnvironment(): array
    {
        Queue::fake();
        Storage::fake('local');

        $contest = Contest::factory()->running(30)->create([
            'is_active' => true,
            'is_public' => true,
        ]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $problemA = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'A']);
        $problemB = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'B']);
        $language = Language::factory()->create(['contest_id' => $contest->id, 'is_active' => true]);
        $team = $this->createTestUser([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_type' => User::TYPE_TEAM,
        ]);

        return [$contest, $site, $problemA, $problemB, $language, $team];
    }

    public function test_web_submission_blocks_second_attempt_within_one_minute_with_friendly_notice(): void
    {
        [$contest, , $problemA, $problemB, $language, $team] = $this->createRunningEnvironment();

        // 1st submission succeeds.
        $this->actingAs($team)
            ->post("/submit/{$problemA->id}", [
                'language_id' => $language->id,
                'code_text' => 'int main() { return 0; }',
            ])
            ->assertRedirect(route('submissions'));

        // 2nd submission within 60s (even on a different problem) is gently deferred.
        $secondResponse = $this->actingAs($team)
            ->from("/submit/{$problemB->id}")
            ->post("/submit/{$problemB->id}", [
                'language_id' => $language->id,
                'code_text' => 'int main() { return 1; }',
            ]);

        $secondResponse->assertRedirect("/submit/{$problemB->id}");
        $secondResponse->assertSessionHasNoErrors();
        $secondResponse->assertSessionHas('submission_cooldown', function (array $cooldown): bool {
            return ($cooldown['retry_after'] ?? 0) >= 1 && ($cooldown['retry_after'] ?? 0) <= 60;
        });

        // Only the first run exists in DB; input code is preserved.
        $this->assertSame(1, Run::where('contest_id', $contest->id)->where('user_id', $team->user_id)->count());

        $formHtml = $this->actingAs($team)->get("/submit/{$problemB->id}")->assertOk()->getContent();
        $this->assertStringContainsString('Intervalo entre submissões', $formHtml);
        $this->assertStringContainsString('esperar pelo menos um minuto', $formHtml);
    }

    public function test_web_submission_is_allowed_again_after_one_minute(): void
    {
        [$contest, , $problemA, $problemB, $language, $team] = $this->createRunningEnvironment();

        $this->actingAs($team)
            ->post("/submit/{$problemA->id}", [
                'language_id' => $language->id,
                'code_text' => 'int main() { return 0; }',
            ])
            ->assertRedirect(route('submissions'));

        $this->travel(61)->seconds();

        $this->actingAs($team)
            ->post("/submit/{$problemB->id}", [
                'language_id' => $language->id,
                'code_text' => 'int main() { return 2; }',
            ])
            ->assertRedirect(route('submissions'));

        $this->assertSame(2, Run::where('contest_id', $contest->id)->where('user_id', $team->user_id)->count());
    }

    public function test_failed_validation_does_not_trigger_submission_cooldown(): void
    {
        [$contest, , $problemA, , $language, $team] = $this->createRunningEnvironment();

        // Missing source/code fails validation.
        $this->actingAs($team)
            ->from("/submit/{$problemA->id}")
            ->post("/submit/{$problemA->id}", [
                'language_id' => $language->id,
            ])
            ->assertSessionHasErrors('source_file');

        // Immediate valid submission still succeeds.
        $this->actingAs($team)
            ->post("/submit/{$problemA->id}", [
                'language_id' => $language->id,
                'code_text' => 'int main() { return 0; }',
            ])
            ->assertRedirect(route('submissions'));

        $this->assertSame(1, Run::where('contest_id', $contest->id)->where('user_id', $team->user_id)->count());
    }

    public function test_api_submission_enforces_one_minute_cooldown_and_allows_after_expiry(): void
    {
        [$contest, , $problemA, $problemB, $language, $team] = $this->createRunningEnvironment();
        Sanctum::actingAs($team);

        $this->postJson('/api/runs', [
            'contest_id' => $contest->id,
            'problem_id' => $problemA->id,
            'language_id' => $language->id,
            'source_file' => UploadedFile::fake()->createWithContent('a.cpp', 'int main() { return 0; }'),
        ])->assertStatus(201);

        $blocked = $this->postJson('/api/runs', [
            'contest_id' => $contest->id,
            'problem_id' => $problemB->id,
            'language_id' => $language->id,
            'source_file' => UploadedFile::fake()->createWithContent('b.cpp', 'int main() { return 1; }'),
        ]);

        $blocked->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonStructure(['error', 'message', 'retry_after']);
        $this->assertStringContainsString('esperar pelo menos um minuto', $blocked->json('message'));

        $this->travel(61)->seconds();

        $this->postJson('/api/runs', [
            'contest_id' => $contest->id,
            'problem_id' => $problemB->id,
            'language_id' => $language->id,
            'source_file' => UploadedFile::fake()->createWithContent('b.cpp', 'int main() { return 1; }'),
        ])->assertStatus(201);
    }

    public function test_admin_and_judge_are_exempt_from_submission_cooldown(): void
    {
        [$contest, $site, $problemA, $problemB, $language] = $this->createRunningEnvironment();

        $admin = $this->createAdminUser(['contest_id' => $contest->id, 'site_id' => $site->id]);
        $judge = $this->createTestUser(['user_type' => User::TYPE_JUDGE, 'contest_id' => $contest->id, 'site_id' => $site->id]);

        foreach ([$admin, $judge] as $staffUser) {
            $this->actingAs($staffUser)
                ->post("/submit/{$problemA->id}", [
                    'language_id' => $language->id,
                    'code_text' => "int main() { return {$staffUser->user_id}; }",
                ])
                ->assertRedirect(route('submissions'));

            $this->actingAs($staffUser)
                ->post("/submit/{$problemB->id}", [
                    'language_id' => $language->id,
                    'code_text' => "int main() { return {$staffUser->user_id} + 1; }",
                ])
                ->assertRedirect(route('submissions'));
        }

        $this->assertSame(4, Run::where('contest_id', $contest->id)->count());
    }
}
