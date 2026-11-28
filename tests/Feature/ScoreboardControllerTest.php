<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Contest;
use App\Models\Language;
use App\Models\Leaderboard;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Score;
use App\Models\Site;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScoreboardControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test the scoreboard index page.
     *
     * @return void
     */
    public function test_scoreboard_index_page_loads_and_displays_teams()
    {
        // 1. Arrange
        $contest = Contest::factory()->create(['is_public' => true, 'is_active' => true]);
        $alpha = User::factory()->create(['fullname' => 'Team Alpha']);
        $bravo = User::factory()->create(['fullname' => 'Team Bravo']);

        Leaderboard::create(['contest_id' => $contest->id, 'user_id' => $alpha->user_id, 'problems_solved' => 1, 'total_time' => 50, 'rank' => 2]);
        Leaderboard::create(['contest_id' => $contest->id, 'user_id' => $bravo->user_id, 'problems_solved' => 2, 'total_time' => 30, 'rank' => 1]);

        // 2. Act
        $viewer = $this->createTestUser(['user_type' => User::TYPE_SCORE, 'contest_id' => $contest->id]);
        $response = $this->actingAs($viewer)->get('/scoreboard');

        // 3. Assert
        $response->assertStatus(200);
        $response->assertViewIs('scoreboard');
        $response->assertViewHas('entries', function ($entries) {
            // Ranked by the Leaderboard rank field, best first
            return $entries[0]['user']->fullname === 'Team Bravo' && $entries[1]['user']->fullname === 'Team Alpha';
        });
        $response->assertSeeText('Team Bravo');
    }

    /**
     * Test the scoreboard CSV export.
     *
     * @return void
     */
    public function test_scoreboard_export_generates_correct_csv()
    {
        // 1. Arrange
        $contest = Contest::factory()->create(['is_public' => true, 'is_active' => true]);
        $user = User::factory()->create(['fullname' => 'Team CSV']);
        Leaderboard::create(['contest_id' => $contest->id, 'user_id' => $user->user_id, 'problems_solved' => 0, 'total_time' => 0, 'rank' => 1]);

        // 2. Act
        $viewer = $this->createTestUser(['user_type' => User::TYPE_SCORE, 'contest_id' => $contest->id]);
        $response = $this->actingAs($viewer)->get('/scoreboard/export');

        // 3. Assert
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        // Check for header
        $this->assertStringContainsString('Posicao,Time,"Problemas Resolvidos","Tempo Total"', $content);

        // Check for data
        $this->assertStringContainsString('1,"Team CSV",0,0', $content);
    }

    /**
     * A fullname starting with =, +, -, or @ opened in Excel/Sheets is
     * interpreted as a formula (CSV/formula injection) unless neutralized.
     */
    public function test_scoreboard_export_neutralizes_formula_injection_in_team_name()
    {
        $contest = Contest::factory()->create(['is_public' => true, 'is_active' => true]);
        $user = User::factory()->create(['fullname' => '=HYPERLINK("http://evil.example")']);
        Leaderboard::create(['contest_id' => $contest->id, 'user_id' => $user->user_id, 'problems_solved' => 0, 'total_time' => 0, 'rank' => 1]);

        $viewer = $this->createTestUser(['user_type' => User::TYPE_SCORE, 'contest_id' => $contest->id]);
        $response = $this->actingAs($viewer)->get('/scoreboard/export');

        $content = $response->streamedContent();

        $this->assertStringNotContainsString(',=HYPERLINK', $content);
        $this->assertStringContainsString("'=HYPERLINK", $content);
    }

    public function test_scoreboard_orders_problems_in_contest_order_and_excludes_fake_problems(): void
    {
        $contest = Contest::factory()->running()->create(['is_public' => true]);
        $viewer = $this->createTestUser(['user_type' => User::TYPE_SCORE]);

        $fake = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'F',
            'sort_order' => 0,
            'is_fake' => true,
        ]);
        $tieSecondByShortName = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'B',
            'sort_order' => 2,
            'is_fake' => false,
        ]);
        $tieFirstByShortName = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'A',
            'sort_order' => 2,
            'is_fake' => false,
        ]);
        $firstBySortOrder = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'Z',
            'sort_order' => 1,
            'is_fake' => false,
        ]);

        $response = $this->actingAs($viewer)->get('/scoreboard');

        $response->assertStatus(200);
        $response->assertViewHas('problems', function ($problems) use ($fake, $firstBySortOrder, $tieFirstByShortName, $tieSecondByShortName) {
            $ids = $problems->pluck('id')->all();

            return ! in_array($fake->id, $ids, true)
                && $ids === [$firstBySortOrder->id, $tieFirstByShortName->id, $tieSecondByShortName->id];
        });
        $response->assertViewHas('summary', function (array $summary) {
            return $summary['total_problems'] === 3;
        });
        $response->assertViewHas('problemStats', function (array $problemStats) use ($fake) {
            return ! array_key_exists($fake->id, $problemStats) && count($problemStats) === 3;
        });
        $response->assertViewHas('balloonColors', function (array $balloonColors) use ($fake) {
            return ! array_key_exists($fake->id, $balloonColors) && count($balloonColors) === 3;
        });
    }

    public function test_scoreboard_computes_problem_stats_summary_site_names_and_viewer_flags(): void
    {
        $contest = Contest::factory()->running()->create([
            'is_public' => true,
            'penalty' => 20,
        ]);
        $siteA = Site::factory()->create([
            'contest_id' => $contest->id,
            'name' => 'Sede Campinas',
            'ip_address' => '10.99.88.77',
        ]);
        $problemA = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'A', 'sort_order' => 1]);
        $problemB = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'B', 'sort_order' => 2]);

        $yes = Answer::factory()->create(['contest_id' => $contest->id, 'short_name' => 'YES', 'is_accepted' => true]);
        $no = Answer::factory()->create(['contest_id' => $contest->id, 'short_name' => 'NO', 'is_accepted' => false]);
        $language = Language::factory()->create(['contest_id' => $contest->id]);

        $team1 = $this->createTestUser([
            'fullname' => 'Team One',
            'contest_id' => $contest->id,
            'site_id' => $siteA->id,
        ]);
        $team2 = $this->createTestUser([
            'fullname' => 'Team Two',
            'contest_id' => $contest->id,
            'site_id' => null,
        ]);
        $team3 = $this->createTestUser([
            'fullname' => 'Team Three',
            'contest_id' => $contest->id,
            'site_id' => $siteA->id,
        ]);

        // Team 1 solves A on second attempt at minute 20 (first solver) and B on first at minute 40
        $this->recordJudgedRun($contest, $siteA, $team1, $problemA, $language, 10, $no);
        $this->recordJudgedRun($contest, $siteA, $team1, $problemA, $language, 20, $yes);
        $this->recordJudgedRun($contest, $siteA, $team1, $problemB, $language, 40, $yes);

        // Team 2 solves A at minute 30 and fails B once
        $this->recordJudgedRun($contest, $siteA, $team2, $problemA, $language, 30, $yes);
        $this->recordJudgedRun($contest, $siteA, $team2, $problemB, $language, 35, $no);

        // Team 3 has 0 solves, only 2 wrong attempts on A
        $this->recordJudgedRun($contest, $siteA, $team3, $problemA, $language, 15, $no);
        $this->recordJudgedRun($contest, $siteA, $team3, $problemA, $language, 25, $no);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $response = $this->actingAs($team2)->get('/scoreboard');

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $siteQueries = array_filter($queries, fn (array $q) => str_contains($q['query'], '"sites"') || str_contains($q['query'], '`sites`'));
        $this->assertLessThanOrEqual(3, count($siteQueries));

        $response->assertStatus(200);
        $response->assertViewHas('currentUserId', (int) $team2->user_id);
        $response->assertViewHas('currentUserInScoreboard', true);
        $response->assertViewHas('entries', function (array $entries) use ($team1, $team2) {
            $byUser = collect($entries)->keyBy('user_id');

            return $byUser[$team1->user_id]['site_name'] === 'Sede Campinas'
                && $byUser[$team2->user_id]['site_name'] === null
                && ! $byUser[$team1->user_id]['user']->relationLoaded('site');
        });
        $response->assertViewHas('summary', [
            'total_teams' => 3,
            'active_teams' => 2,
            'total_problems' => 2,
            'total_balloons' => 3,
            'contest_status' => 'live',
        ]);
        $response->assertViewHas('problemStats', function (array $stats) use ($problemA, $problemB, $team1) {
            $a = $stats[$problemA->id];
            $b = $stats[$problemB->id];

            return $a['solved_count'] === 2
                && $a['attempted_count'] === 3
                && $a['pending_count'] === 0
                && $a['total_attempts'] === 5
                && $a['solve_rate'] === 66.7
                && $a['first_solver_user_id'] === (int) $team1->user_id
                && $b['solved_count'] === 1
                && $b['attempted_count'] === 2
                && $b['pending_count'] === 0
                && $b['total_attempts'] === 2
                && $b['solve_rate'] === 50.0
                && $b['first_solver_user_id'] === (int) $team1->user_id;
        });
    }

    public function test_scoreboard_balloon_colors_fallback_and_contrast_strokes_for_white_yellow_and_black(): void
    {
        $contest = Contest::factory()->running()->create(['is_public' => true]);
        $viewer = $this->createTestUser(['user_type' => User::TYPE_SCORE]);

        $white = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'A',
            'sort_order' => 1,
            'color_hex' => '#ffffff',
            'color_name' => null,
        ]);
        $yellow = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'B',
            'sort_order' => 2,
            'color_hex' => '#FFD900',
            'color_name' => 'Ouro Custom',
        ]);
        $black = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'C',
            'sort_order' => 3,
            'color_hex' => '#000000',
            'color_name' => '   ',
        ]);
        $invalidFallback = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'D',
            'sort_order' => 4,
            'color_hex' => '#zzzzzz',
            'color_name' => null,
        ]);
        $midTone = Problem::factory()->create([
            'contest_id' => $contest->id,
            'short_name' => 'E',
            'sort_order' => 5,
            'color_hex' => '#079BD0',
            'color_name' => 'Azul',
        ]);

        $response = $this->actingAs($viewer)->get('/scoreboard');

        $response->assertStatus(200);
        $response->assertViewHas('balloonColors', function (array $colors) use ($white, $yellow, $black, $invalidFallback, $midTone) {
            return $colors[$white->id] === [
                'hex' => '#FFFFFF',
                'stroke' => '#091B4A',
                'name' => '#FFFFFF',
            ]
                && $colors[$yellow->id] === [
                    'hex' => '#FFD900',
                    'stroke' => '#091B4A',
                    'name' => 'Ouro Custom',
                ]
                && $colors[$black->id] === [
                    'hex' => '#000000',
                    'stroke' => '#9BACC1',
                    'name' => '#000000',
                ]
                && $colors[$invalidFallback->id] === [
                    'hex' => '#DC2626',
                    'stroke' => '#07152A',
                    'name' => __('Vermelho Rubi'),
                ]
                && $colors[$midTone->id] === [
                    'hex' => '#079BD0',
                    'stroke' => '#07152A',
                    'name' => 'Azul',
                ];
        });
    }

    public function test_frozen_scoreboard_does_not_leak_post_freeze_ac_into_problem_stats_or_total_balloons(): void
    {
        // Contest ended, still frozen (unfrozen_at = null) -> status must be 'frozen' (Issues #189/#225)
        $contest = Contest::factory()->finished()->create([
            'is_public' => true,
            'unfrozen_at' => null,
        ]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $problemA = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'A', 'sort_order' => 1]);
        $problemB = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'B', 'sort_order' => 2]);

        $yes = Answer::factory()->create(['contest_id' => $contest->id, 'short_name' => 'YES', 'is_accepted' => true]);
        $language = Language::factory()->create(['contest_id' => $contest->id]);

        $team = $this->createTestUser([
            'fullname' => 'Frozen Team',
            'contest_id' => $contest->id,
            'site_id' => $site->id,
        ]);

        // Pre-freeze AC at minute 50 (cutoff is 240)
        $this->recordJudgedRun($contest, $site, $team, $problemA, $language, 50, $yes);
        // Post-freeze AC at minute 270 (written to Score/Leaderboard, must be hidden while frozen)
        $this->recordJudgedRun($contest, $site, $team, $problemB, $language, 270, $yes);

        $response = $this->actingAs($team)->get('/scoreboard');

        $response->assertStatus(200);
        $response->assertViewHas('frozen', true);
        $response->assertViewHas('summary', [
            'total_teams' => 1,
            'active_teams' => 1,
            'total_problems' => 2,
            'total_balloons' => 1,
            'contest_status' => 'frozen',
        ]);
        $response->assertViewHas('problemStats', function (array $stats) use ($problemA, $problemB, $team) {
            return $stats[$problemA->id]['solved_count'] === 1
                && $stats[$problemA->id]['pending_count'] === 0
                && $stats[$problemA->id]['first_solver_user_id'] === (int) $team->user_id
                && $stats[$problemB->id]['solved_count'] === 0
                && $stats[$problemB->id]['attempted_count'] === 1
                && $stats[$problemB->id]['pending_count'] === 1
                && $stats[$problemB->id]['total_attempts'] === 1
                && $stats[$problemB->id]['solve_rate'] === 0.0
                && $stats[$problemB->id]['first_solver_user_id'] === null;
        });
    }

    public function test_scoreboard_contest_status_precedence_for_none_upcoming_and_ended(): void
    {
        $viewer = $this->createTestUser(['user_type' => User::TYPE_SCORE]);

        // 1. No active contest -> 'none'
        $responseNone = $this->actingAs($viewer)->get('/scoreboard');
        $responseNone->assertStatus(200);
        $responseNone->assertViewHas('summary', function (array $summary) {
            return $summary['contest_status'] === 'none' && $summary['total_teams'] === 0;
        });

        // 2. Upcoming contest -> 'upcoming'
        $upcoming = Contest::factory()->notStarted()->create(['is_public' => true]);
        $responseUpcoming = $this->actingAs($viewer)->get('/scoreboard');
        $responseUpcoming->assertStatus(200);
        $responseUpcoming->assertViewHas('summary', fn (array $s) => $s['contest_status'] === 'upcoming');

        // 3. Unfrozen ended contest -> 'ended'
        $upcoming->update([
            'start_time' => now()->subMinutes(400),
            'unfrozen_at' => now()->subMinute(),
        ]);
        $responseEnded = $this->actingAs($viewer)->get('/scoreboard');
        $responseEnded->assertStatus(200);
        $responseEnded->assertViewHas('summary', fn (array $s) => $s['contest_status'] === 'ended');

        // 4. Finalized contest (even if end_time not reached) -> 'ended'
        $upcoming->update([
            'start_time' => now()->subMinutes(10),
            'finalized_at' => now()->subSecond(),
        ]);
        $responseFinalized = $this->actingAs($viewer)->get('/scoreboard');
        $responseFinalized->assertStatus(200);
        $responseFinalized->assertViewHas('summary', fn (array $s) => $s['contest_status'] === 'ended');

        // 5. Admin viewer is not in scoreboard even when authenticated
        $admin = $this->createAdminUser();
        $responseAdmin = $this->actingAs($admin)->get('/scoreboard');
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertViewHas('currentUserId', (int) $admin->user_id);
        $responseAdmin->assertViewHas('currentUserInScoreboard', false);
    }

    public function test_scoreboard_separates_total_time_from_error_penalty_in_view_and_entries(): void
    {
        $contest = Contest::factory()->running()->create([
            'is_public' => true,
            'penalty' => 20,
        ]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $problemA = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'A']);
        $problemB = Problem::factory()->create(['contest_id' => $contest->id, 'short_name' => 'B']);
        $yes = Answer::factory()->create(['contest_id' => $contest->id, 'short_name' => 'YES', 'is_accepted' => true]);
        $no = Answer::factory()->create(['contest_id' => $contest->id, 'short_name' => 'NO', 'is_accepted' => false]);
        $language = Language::factory()->create(['contest_id' => $contest->id]);

        $teamNoErrors = $this->createTestUser(['fullname' => 'Clean Team', 'contest_id' => $contest->id, 'site_id' => $site->id]);
        $teamWithError = $this->createTestUser(['fullname' => 'Penalty Team', 'contest_id' => $contest->id, 'site_id' => $site->id]);

        // Clean Team: solves A at 24 min with 0 errors -> total_time = 24, penalty_time = 0
        $this->recordJudgedRun($contest, $site, $teamNoErrors, $problemA, $language, 24, $yes);

        // Penalty Team: 1 error on B at 10 min, then AC at 15 min -> total_time = 35, penalty_time = 20
        $this->recordJudgedRun($contest, $site, $teamWithError, $problemB, $language, 10, $no);
        $this->recordJudgedRun($contest, $site, $teamWithError, $problemB, $language, 15, $yes);

        $response = $this->actingAs($teamNoErrors)->get('/scoreboard');

        $response->assertOk();
        $response->assertSeeText('Tempo Total');
        $response->assertDontSee('sb-col-penalty', false);
        $response->assertDontSee('sb-cell-penalty', false);
        $response->assertSee('sb-legend-section', false);
        $response->assertDontSee('sb-legend-disclosure', false);
        $response->assertViewHas('entries', function (array $entries) use ($teamNoErrors, $teamWithError) {
            $byUser = collect($entries)->keyBy('user_id');

            return $byUser[$teamNoErrors->user_id]['total_time'] === 24
                && $byUser[$teamNoErrors->user_id]['solved_time_total'] === 24
                && $byUser[$teamNoErrors->user_id]['penalty_time'] === 0
                && $byUser[$teamWithError->user_id]['total_time'] === 35
                && $byUser[$teamWithError->user_id]['solved_time_total'] === 15
                && $byUser[$teamWithError->user_id]['penalty_time'] === 20;
        });
    }

    private function recordJudgedRun(
        Contest $contest,
        Site $site,
        User $team,
        Problem $problem,
        Language $language,
        int $minute,
        Answer $answer
    ): void {
        $run = Run::factory()
            ->at($minute)
            ->judged($answer)
            ->create([
                'contest_id' => $contest->id,
                'site_id' => $site->id,
                'user_id' => $team->user_id,
                'problem_id' => $problem->id,
                'language_id' => $language->id,
            ]);

        Score::updateScore($run);
    }
}
