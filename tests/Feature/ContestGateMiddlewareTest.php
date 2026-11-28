<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\Problem;
use App\Services\ContestClock;
use App\Support\ContestClockPayload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContestGateMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_is_blocked_with_pato_gate_before_contest_starts(): void
    {
        $contest = Contest::factory()->create([
            'is_active' => true,
            'is_practice' => false,
            'start_time' => now()->addHour(),
            'duration' => 120,
        ]);
        $problem = Problem::factory()->create(['contest_id' => $contest->id]);
        $team = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'team']);

        foreach (['/home', '/exercises', '/scoreboard', '/clarifications', '/submissions', '/ajuda', '/print', '/sos'] as $uri) {
            $response = $this->actingAs($team)->get($uri);
            $response->assertOk()
                ->assertViewIs('contest-gate')
                ->assertSee('<pato-stage></pato-stage>', false)
                ->assertSee('<contest-timer', false)
                ->assertSee('data-reload-on-transition="true"', false)
                ->assertSee(route('logout'), false)
                ->assertDontSee('id="sidebar"', false);
        }

        $this->actingAs($team)->post('/clarifications', ['question' => 'Teste'])->assertForbidden();
        $this->actingAs($team)->post("/submit/{$problem->id}", [])->assertForbidden();
        $this->actingAs($team)->post('/print', [])->assertForbidden();
        $this->actingAs($team)->post('/sos', [])->assertForbidden();
        $this->actingAs($team)->put('/profile', [])->assertForbidden();
    }

    public function test_team_is_blocked_with_pato_gate_after_contest_ends(): void
    {
        $contest = Contest::factory()->create([
            'is_active' => true,
            'is_practice' => false,
            'start_time' => now()->subHours(3),
            'duration' => 60,
        ]);
        $problem = Problem::factory()->create(['contest_id' => $contest->id]);
        $team = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'team']);

        foreach (['/home', '/exercises', '/scoreboard', '/clarifications', '/submissions'] as $uri) {
            $response = $this->actingAs($team)->get($uri);
            $response->assertOk()
                ->assertViewIs('contest-gate')
                ->assertSee('<pato-stage></pato-stage>', false)
                ->assertSeeText('Estamos computando os resultados e logo logo vocês saberão o resultado')
                ->assertSee(route('logout'), false)
                ->assertDontSee('<contest-timer', false)
                ->assertDontSee('id="sidebar"', false);
        }

        $this->actingAs($team)->post('/clarifications', ['question' => 'Teste'])->assertForbidden();
        $this->actingAs($team)->post("/submit/{$problem->id}", [])->assertForbidden();
    }

    public function test_team_can_still_logout_when_blocked(): void
    {
        $contest = Contest::factory()->create([
            'is_active' => true,
            'is_practice' => false,
            'start_time' => now()->addHour(),
            'duration' => 120,
        ]);
        $team = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'team']);

        $this->actingAs($team)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_team_is_allowed_while_contest_is_running(): void
    {
        $contest = Contest::factory()->running(15)->create([
            'is_practice' => false,
        ]);
        $team = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'team']);

        $this->actingAs($team)
            ->get('/home')
            ->assertOk()
            ->assertViewIs('home');
    }

    public function test_team_is_not_blocked_for_practice_contest(): void
    {
        $practice = Contest::factory()->create([
            'is_active' => true,
            'is_practice' => true,
            'start_time' => now()->subHours(5),
            'duration' => 60,
        ]);
        $team = $this->createTestUser(['contest_id' => $practice->id, 'user_type' => 'team']);

        $this->actingAs($team)
            ->get('/home')
            ->assertOk()
            ->assertViewIs('home');
    }

    public function test_staff_and_spectator_users_are_not_blocked_by_gate_middleware(): void
    {
        $contest = Contest::factory()->create([
            'is_active' => true,
            'is_practice' => false,
            'start_time' => now()->addHour(),
            'duration' => 120,
        ]);

        foreach (['admin', 'judge', 'staff', 'site', 'score'] as $role) {
            $user = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => $role]);

            $this->actingAs($user)
                ->get('/home')
                ->assertOk()
                ->assertViewIs('home');
        }

        $admin = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'admin']);
        $judge = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'judge']);

        $this->actingAs($admin)->get('/backend/configurations')->assertOk();
        $this->actingAs($judge)->get('/judge/runs')->assertOk();
    }

    public function test_may_see_problems_and_api_problems_block_non_staff_after_contest_ends(): void
    {
        $contest = Contest::factory()->create([
            'is_active' => true,
            'is_public' => true,
            'is_practice' => false,
            'start_time' => now()->subHours(3),
            'duration' => 60,
        ]);
        $problem = Problem::factory()->create(['contest_id' => $contest->id]);

        $team = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'team']);
        $spectator = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'score']);
        $admin = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'admin']);

        $this->assertFalse($contest->maySeeProblems($team));
        $this->assertFalse($contest->maySeeProblems($spectator));
        $this->assertTrue($contest->maySeeProblems($admin));

        Sanctum::actingAs($team);
        $this->getJson('/api/problems')->assertStatus(403)->assertJsonPath('state', 'ended');
        $this->getJson("/api/problems/{$problem->id}")->assertStatus(403);
        $this->getJson("/api/problems/{$problem->id}/download")->assertStatus(403);
        $this->postJson('/api/runs', [])->assertStatus(403);
        $this->getJson("/api/contests/{$contest->id}/scoreboard")->assertStatus(403);

        Sanctum::actingAs($spectator);
        $this->getJson('/api/problems')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/problems/{$problem->id}")->assertNotFound();
        $this->getJson("/api/problems/{$problem->id}/download")->assertNotFound();

        Sanctum::actingAs($admin);
        $this->getJson('/api/problems')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/problems/{$problem->id}")->assertOk();
    }

    public function test_contest_edit_renders_numeric_freeze_time_and_scoreboard_shows_staff_freeze_notice(): void
    {
        $contest = Contest::factory()->create([
            'is_active' => true,
            'is_public' => true,
            'is_practice' => false,
            'start_time' => now()->subMinutes(55),
            'duration' => 60,
            'freeze_time' => 10,
        ]);

        $admin = $this->createTestUser(['contest_id' => $contest->id, 'user_type' => 'admin']);

        $this->actingAs($admin)
            ->get(route('backend.contest.edit', $contest->id))
            ->assertOk()
            ->assertSee('value="10"', false);

        $this->actingAs($admin)
            ->get(route('scoreboard', ['contest_id' => $contest->id]))
            ->assertOk()
            ->assertSee('Placar congelado para competidores e público');
    }

    public function test_scoreboard_default_freeze_minutes_config_defaults_to_60_and_is_used_as_fallback(): void
    {
        $this->assertSame(60, config('scoreboard.default_freeze_minutes'));

        config(['scoreboard.default_freeze_minutes' => 15]);

        $contestWithNullFreeze = Contest::factory()->make(['freeze_time' => null, 'duration' => 60]);
        $contestWithZeroFreeze = Contest::factory()->make(['freeze_time' => 0, 'duration' => 60]);

        $clock = app(ContestClock::class);
        $this->assertSame(15, $clock->freezeMinutesFor($contestWithNullFreeze, null));
        $this->assertSame(0, $clock->freezeMinutesFor($contestWithZeroFreeze, null));
        $this->assertSame(15, ContestClockPayload::forContest($contestWithNullFreeze)['freeze_time']);
    }
}
