<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Contest;
use App\Models\Problem;
use App\Models\Run;
use App\Models\Score;
use App\Models\Site;
use App\Services\FrozenScoreboard;
use Helium\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ScoreboardResolverTest extends TestCase
{
    private Contest $contest;

    private Site $site;

    private Problem $problemA;

    private Problem $problemB;

    private Answer $yes;

    private Answer $no;

    protected function setUp(): void
    {
        parent::setUp();

        $this->contest = Contest::factory()->create([
            'is_active' => true,
            'is_practice' => false,
            'is_public' => true,
            'start_time' => now()->subMinutes(310),
            'duration' => 300,
            'freeze_time' => 60,
            'penalty' => 20,
        ]);
        $this->site = Site::factory()->create(['contest_id' => $this->contest->id]);
        $this->problemA = Problem::factory()->create(['contest_id' => $this->contest->id, 'short_name' => 'A']);
        $this->problemB = Problem::factory()->create(['contest_id' => $this->contest->id, 'short_name' => 'B']);
        $this->yes = Answer::factory()->create(['contest_id' => $this->contest->id, 'short_name' => 'YES', 'is_accepted' => true]);
        $this->no = Answer::factory()->create(['contest_id' => $this->contest->id, 'short_name' => 'NO', 'is_accepted' => false]);
    }

    private function createUserWithType(string $userType, string $name): User
    {
        return $this->createTestUser([
            'fullname' => $name,
            'user_type' => $userType,
            'contest_id' => $this->contest->id,
            'site_id' => $this->site->id,
        ]);
    }

    private function submit(User $team, Problem $problem, int $atMinute, Answer $answer): Run
    {
        $run = Run::factory()->create([
            'contest_id' => $this->contest->id,
            'site_id' => $this->site->id,
            'user_id' => $team->user_id,
            'problem_id' => $problem->id,
            'contest_time' => $atMinute * 60,
            'status' => 'judged',
            'answer_id' => $answer->id,
            'judged_time' => $atMinute * 60,
        ]);

        Score::updateScore($run);

        return $run;
    }

    public function test_guest_is_redirected_and_team_receives_403(): void
    {
        $this->get('/scoreboard/resolver')->assertRedirect('/login');

        $team = $this->createUserWithType('team', 'Competidor');
        $this->actingAs($team)->get('/scoreboard/resolver')->assertStatus(403);
    }

    public function test_only_admin_can_access_resolver(): void
    {
        $admin = $this->createUserWithType('admin', 'User admin');
        $this->actingAs($admin)
            ->get('/scoreboard/resolver?contest_id='.$this->contest->id)
            ->assertStatus(200)
            ->assertSee('Modo Revelação', false);

        foreach (['judge', 'staff', 'site', 'team'] as $role) {
            $user = $this->createUserWithType($role, "User {$role}");
            $this->actingAs($user)
                ->get('/scoreboard/resolver?contest_id='.$this->contest->id)
                ->assertStatus(403);
        }
    }

    public function test_payload_matches_frozen_scoreboard_and_pending_runs_stop_at_first_ac(): void
    {
        $admin = $this->createUserWithType('admin', 'Admin');
        $teamA = $this->createUserWithType('team', 'Equipe Alpha');
        $teamB = $this->createUserWithType('team', 'Equipe Beta');

        // Antes do corte (240 min): Team A resolve A aos 50 min.
        $this->submit($teamA, $this->problemA, 50, $this->yes);

        // Durante o congelamento (>= 240 min): Team B envia NO, YES, e um NO extra depois do AC.
        $run1 = $this->submit($teamB, $this->problemB, 250, $this->no);
        $run2 = $this->submit($teamB, $this->problemB, 260, $this->yes);
        $this->submit($teamB, $this->problemB, 270, $this->no);

        $frozenRows = collect(FrozenScoreboard::rows($this->contest))->keyBy('user_id');

        DB::enableQueryLog();
        $response = $this->actingAs($admin)
            ->get('/scoreboard/resolver?contest_id='.$this->contest->id)
            ->assertStatus(200);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $runQueries = collect($queries)->filter(
            fn (array $q): bool => str_contains($q['query'], 'from "runs"') || str_contains($q['query'], 'from `runs`')
        );
        $this->assertCount(1, $runQueries, 'Os runs devem ser carregados em uma única consulta');

        $resolverData = $response->viewData('resolverData');
        $this->assertNotNull($resolverData);

        $teamsById = collect($resolverData['teams'])->keyBy('user_id');
        $payloadTeamA = $teamsById->get($teamA->user_id);
        $payloadTeamB = $teamsById->get($teamB->user_id);

        $this->assertSame($frozenRows->get($teamA->user_id)['problems_solved'], $payloadTeamA['problems_solved']);
        $this->assertSame($frozenRows->get($teamB->user_id)['problems_solved'], $payloadTeamB['problems_solved']);

        $cellB = $payloadTeamB['cells'][(string) $this->problemB->id];
        $this->assertFalse($cellB['is_solved']);
        $this->assertSame(3, $cellB['pending']);
        $this->assertCount(2, $cellB['pending_runs'], 'pending_runs deve parar no primeiro AC');
        $this->assertSame([$run1->id, $run2->id], array_column($cellB['pending_runs'], 'id'));
        $this->assertFalse($cellB['pending_runs'][0]['is_accepted']);
        $this->assertTrue($cellB['pending_runs'][1]['is_accepted']);
    }

    public function test_entry_links_appear_only_for_admin_when_frozen(): void
    {
        $staff = $this->createUserWithType('staff', 'Staff');
        $team = $this->createUserWithType('team', 'Competidor');
        $admin = $this->createUserWithType('admin', 'Admin');

        $this->actingAs($team)
            ->get('/scoreboard?contest_id='.$this->contest->id)
            ->assertStatus(200)
            ->assertDontSee('/scoreboard/resolver', false);

        $this->actingAs($staff)
            ->get('/scoreboard?contest_id='.$this->contest->id)
            ->assertStatus(200)
            ->assertDontSee('/scoreboard/resolver', false);

        $this->actingAs($admin)
            ->get('/scoreboard?contest_id='.$this->contest->id)
            ->assertStatus(200)
            ->assertSee('/scoreboard/resolver', false);

        $this->actingAs($admin)
            ->get('/backend/contest/'.$this->contest->id.'/operations')
            ->assertStatus(200)
            ->assertSee('/scoreboard/resolver', false);
    }
}
