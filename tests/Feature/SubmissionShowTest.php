<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Contest;
use App\Models\Language;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionShowTest extends TestCase
{
    use RefreshDatabase;

    private function makeRun(array $overrides = []): Run
    {
        $contest = Contest::factory()->create();
        $problem = Problem::factory()->create(['contest_id' => $contest->id]);
        $language = Language::factory()->create(['contest_id' => $contest->id]);
        $answer = Answer::factory()->create(['contest_id' => $contest->id, 'short_name' => 'AC', 'is_accepted' => true]);

        return Run::factory()->create($overrides + [
            'contest_id' => $contest->id,
            'problem_id' => $problem->id,
            'language_id' => $language->id,
            'answer_id' => $answer->id,
            'status' => 'judged',
            'source_file' => 'sources/does-not-exist.c',
        ]);
    }

    public function test_owner_can_view_their_submission()
    {
        $owner = $this->createTestUser(['user_type' => 'team']);
        $run = $this->makeRun(['user_id' => $owner->user_id]);

        $response = $this->actingAs($owner)->get("/submission/{$run->id}");

        $response->assertStatus(200);
        $response->assertViewIs('submission-show');
    }

    public function test_another_team_cannot_view_someone_elses_submission()
    {
        $owner = $this->createTestUser(['user_type' => 'team']);
        $other = $this->createTestUser(['user_type' => 'team']);
        $run = $this->makeRun(['user_id' => $owner->user_id]);

        $response = $this->actingAs($other)->get("/submission/{$run->id}");

        $response->assertStatus(403);
    }

    public function test_admin_can_view_any_submission()
    {
        $owner = $this->createTestUser(['user_type' => 'team']);
        $admin = $this->createAdminUser();
        $run = $this->makeRun(['user_id' => $owner->user_id]);

        $response = $this->actingAs($admin)->get("/submission/{$run->id}");

        $response->assertStatus(200);
    }

    public function test_post_freeze_verdict_is_masked_on_show_api_and_export_for_team_but_visible_to_staff(): void
    {
        $contest = Contest::factory()->create([
            'duration' => 300,
            'freeze_time' => 60,
            'unfrozen_at' => null,
        ]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $problem = Problem::factory()->create(['contest_id' => $contest->id]);
        $language = Language::factory()->create(['contest_id' => $contest->id]);
        $answer = Answer::factory()->create(['contest_id' => $contest->id, 'short_name' => 'AC', 'is_accepted' => true]);

        $owner = $this->createTestUser([
            'user_type' => 'team',
            'contest_id' => $contest->id,
            'site_id' => $site->id,
        ]);
        $admin = $this->createAdminUser(['contest_id' => $contest->id]);

        $preFreezeRun = Run::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $owner->user_id,
            'problem_id' => $problem->id,
            'language_id' => $language->id,
            'answer_id' => $answer->id,
            'status' => 'judged',
            'contest_time' => 1000,
            'source_file' => 'sources/does-not-exist.c',
        ]);

        $postFreezeRun = Run::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $owner->user_id,
            'problem_id' => $problem->id,
            'language_id' => $language->id,
            'answer_id' => $answer->id,
            'status' => 'judged',
            'contest_time' => 15000,
            'auto_judge_result' => 'AC',
            'auto_judge_stdout' => 'leaked stdout',
            'auto_judge_stderr' => 'leaked stderr',
            'measured_wall_ms' => 512,
            'measured_cpu_ms' => 480,
            'auto_judge_start' => now()->subSeconds(4),
            'auto_judge_end' => now(),
            'source_file' => 'sources/does-not-exist.c',
        ]);

        // /submission/{run}
        $showPre = $this->actingAs($owner)->get("/submission/{$preFreezeRun->id}");
        $showPre->assertStatus(200);
        $showPre->assertDontSeeText('Placar congelado');
        $showPre->assertViewHas('run', fn (Run $r) => $r->status === 'judged' && $r->answer_id === $answer->id);

        $showPost = $this->actingAs($owner)->get("/submission/{$postFreezeRun->id}");
        $showPost->assertStatus(200);
        $showPost->assertSeeText('Placar congelado');
        $showPost->assertDontSeeText('Em avaliação');
        $showPost->assertDontSeeText('Julgando…');
        $showPost->assertViewHas('isFrozen', true);
        $showPost->assertViewHas('run', fn (Run $r) => $r->status === 'judging'
            && $r->answer_id === null
            && $r->auto_judge_result === null
            && $r->auto_judge_stdout === null
            && $r->auto_judge_stderr === null
            && $r->measured_wall_ms === null
            && $r->measured_cpu_ms === null
            && $r->auto_judge_start === null
            && $r->auto_judge_end === null);

        // Judge também vê congelado/mascarado em /submission/{run}; somente ADMIN vê o veredito real
        $judge = $this->createTestUser(['user_type' => 'judge', 'contest_id' => $contest->id, 'site_id' => $site->id]);
        $showJudge = $this->actingAs($judge)->get("/submission/{$postFreezeRun->id}");
        $showJudge->assertStatus(200);
        $showJudge->assertSeeText('Placar congelado');
        $showJudge->assertViewHas('run', fn (Run $r) => $r->status === 'judging' && $r->answer_id === null);

        // Admin continua vendo o veredito real
        $showStaff = $this->actingAs($admin)->get("/submission/{$postFreezeRun->id}");
        $showStaff->assertStatus(200);
        $showStaff->assertDontSeeText('Placar congelado');
        $showStaff->assertViewHas('run', fn (Run $r) => $r->status === 'judged' && $r->answer_id === $answer->id);

        // /api/runs/{run} e /api/runs
        $apiShow = $this->actingAs($owner)->getJson("/api/runs/{$postFreezeRun->id}");
        $apiShow->assertStatus(200);
        $apiShow->assertJsonPath('status', 'judging');
        $apiShow->assertJsonPath('answer_id', null);
        $apiShow->assertJsonPath('measured_wall_ms', null);
        $apiShow->assertJsonPath('measured_cpu_ms', null);
        $apiShow->assertJsonPath('auto_judge_start', null);
        $apiShow->assertJsonPath('auto_judge_end', null);

        $apiIndex = $this->actingAs($owner)->getJson('/api/runs');
        $apiIndex->assertStatus(200);
        $items = collect($apiIndex->json('data'));
        $this->assertSame('judged', $items->firstWhere('id', $preFreezeRun->id)['status']);
        $this->assertSame('judging', $items->firstWhere('id', $postFreezeRun->id)['status']);
        $this->assertNull($items->firstWhere('id', $postFreezeRun->id)['answer_id']);

        // /profile/export
        $export = $this->actingAs($owner)->getJson('/profile/export');
        $export->assertStatus(200);
        $exportedRuns = collect($export->json('submissoes'));
        $exportedPost = $exportedRuns->firstWhere('numero', $postFreezeRun->run_number);
        $this->assertNotNull($exportedPost);
        $this->assertSame('judging', $exportedPost['status']);
        $this->assertNull($exportedPost['veredito']);

        // Após unfreeze: veredito visível
        $contest->update(['unfrozen_at' => now()]);
        $showAfterUnfreeze = $this->actingAs($owner)->get("/submission/{$postFreezeRun->id}");
        $showAfterUnfreeze->assertStatus(200);
        $showAfterUnfreeze->assertViewHas('run', fn (Run $r) => $r->status === 'judged' && $r->answer_id === $answer->id);
    }
}
