<?php

namespace Tests\Integration\Api;

use App\Models\Answer;
use App\Models\Contest;
use App\Models\Leaderboard;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Score;
use App\Models\Site;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScoreboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_scoreboard()
    {
        $contest = Contest::factory()->create();
        // A competitor in this contest -- issue #134 scoped the scoreboard
        // to viewers who may see the contest, and ContestFactory randomises
        // is_public, so a passer-by here would pass or fail by coin toss.
        $user = User::factory()->create(['contest_id' => $contest->id]);
        Leaderboard::factory()->create(['contest_id' => $contest->id, 'user_id' => $user->user_id]);
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/contests/{$contest->id}/scoreboard");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'contest',
                'problems',
                'scoreboard',
                'updated_at',
            ]);
    }

    public function test_user_score_returns_scores_for_authenticated_user()
    {
        $contest = Contest::factory()->create();
        $user = User::factory()->create(['contest_id' => $contest->id]);
        Sanctum::actingAs($user);
        $problems = Problem::factory()->count(3)->create(['contest_id' => $contest->id]);
        foreach ($problems as $problem) {
            Score::factory()->create([
                'contest_id' => $contest->id,
                'user_id' => $user->user_id,
                'problem_id' => $problem->id,
            ]);
        }
        Leaderboard::factory()->create(['contest_id' => $contest->id, 'user_id' => $user->user_id]);

        $response = $this->getJson("/api/contests/{$contest->id}/my-score");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'problems');
    }

    public function test_export_returns_json_scoreboard()
    {
        $contest = Contest::factory()->create();
        Sanctum::actingAs(User::factory()->create(['user_type' => 'admin']));
        $response = $this->getJson("/api/contests/{$contest->id}/scoreboard/export?format=json");

        $response->assertStatus(200)
            ->assertJsonStructure(['contest', 'scoreboard', 'exported_at']);
    }

    public function test_export_returns_icpc_format_scoreboard()
    {
        $contest = Contest::factory()->create();
        $user = User::factory()->create();
        Leaderboard::factory()->create([
            'contest_id' => $contest->id,
            'user_id' => $user->user_id,
        ]);
        Sanctum::actingAs(User::factory()->create(['user_type' => 'admin']));
        $response = $this->getJson("/api/contests/{$contest->id}/scoreboard/export?format=icpc");
        $response->assertStatus(200)
            ->assertJsonStructure(['contest_id', 'contest_name', 'results']);
    }

    public function test_statistics_returns_problem_statistics()
    {
        $contest = Contest::factory()->create();
        Problem::factory()->count(2)->create(['contest_id' => $contest->id]);
        Sanctum::actingAs(User::factory()->create(['user_type' => 'admin']));

        $response = $this->getJson("/api/contests/{$contest->id}/statistics");

        $response->assertStatus(200)
            ->assertJsonStructure(['contest_id', 'problems'])
            ->assertJsonCount(2, 'problems');
    }

    public function test_user_score_does_not_leak_post_freeze_solves_or_attempts_when_frozen(): void
    {
        $contest = Contest::factory()->create([
            'is_active' => true,
            'is_public' => true,
            'start_time' => now()->subMinutes(270),
            'duration' => 300,
            'freeze_time' => 60,
            'unfrozen_at' => null,
            'penalty' => 20,
        ]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $problemA = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'A']);
        $problemB = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'B']);
        $yes = Answer::factory()->create(['contest_id' => $contest->id, 'short_name' => 'YES', 'is_accepted' => true]);

        $team = User::factory()->create([
            'user_type' => 'team',
            'contest_id' => $contest->id,
            'site_id' => $site->id,
        ]);

        // Pre-freeze solve (minute 50)
        $preRun = Run::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team->user_id,
            'problem_id' => $problemA->id,
            'contest_time' => 50 * 60,
            'status' => 'judged',
            'answer_id' => $yes->id,
            'judged_time' => 50 * 60,
        ]);
        Score::updateScore($preRun);

        // Post-freeze solve (minute 260) — Score/Leaderboard have 2 solved, frozen has 1 solved
        $postRun = Run::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team->user_id,
            'problem_id' => $problemB->id,
            'contest_time' => 260 * 60,
            'status' => 'judged',
            'answer_id' => $yes->id,
            'judged_time' => 260 * 60,
        ]);
        Score::updateScore($postRun);

        Sanctum::actingAs($team);
        $teamResponse = $this->getJson("/api/contests/{$contest->id}/my-score")->assertOk();
        $teamResponse->assertJsonPath('is_frozen', true);
        $teamResponse->assertJsonPath('problems_solved', 1);
        $teamResponse->assertJsonPath('total_time', 50);

        $problemsById = collect($teamResponse->json('problems'))->keyBy('problem_id');
        $this->assertTrue($problemsById[$problemA->id]['is_solved']);
        $this->assertFalse($problemsById[$problemB->id]['is_solved']);
        $this->assertSame(0, $problemsById[$problemB->id]['attempts']);

        // Only admin sees the unfrozen live user score during freeze
        $admin = User::factory()->create(['user_type' => 'admin']);
        Sanctum::actingAs($admin);
        $adminResponse = $this->getJson("/api/contests/{$contest->id}/my-score")->assertOk();
        $adminResponse->assertJsonPath('is_frozen', false);
    }
}
