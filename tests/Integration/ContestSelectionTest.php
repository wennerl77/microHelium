<?php

namespace Tests\Integration;

use App\Models\Contest;
use App\Models\Problem;
use App\Models\Site;
use App\Support\ContestResolver;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContestSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolver_returns_all_visible_contests_and_selects_requested_one(): void
    {
        $first = Contest::factory()->create(['name' => 'Contest Alpha', 'is_active' => true, 'is_public' => true]);
        $second = Contest::factory()->create(['name' => 'Contest Beta', 'is_active' => true, 'is_public' => true]);
        $private = Contest::factory()->create(['name' => 'Contest Private', 'is_active' => true, 'is_public' => false]);

        $guestResult = ContestResolver::resolve(null, $second->id);
        $this->assertSame($second->id, $guestResult['contest']?->id);
        $this->assertFalse($guestResult['contests']->contains('id', $private->id));

        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN, 'contest_id' => null]);
        $adminResult = ContestResolver::resolve($admin, $private->id);
        $this->assertSame($private->id, $adminResult['contest']?->id);
        $this->assertCount(3, $adminResult['contests']);

        $team = User::factory()->create(['user_type' => User::TYPE_TEAM, 'contest_id' => $first->id]);
        $teamResult = ContestResolver::resolve($team, $second->id);
        $this->assertSame($first->id, $teamResult['contest']?->id);
        $this->assertCount(1, $teamResult['contests']);
    }

    public function test_scoreboard_exercises_clarifications_and_home_switch_contest_by_query_param(): void
    {
        $first = Contest::factory()->create(['name' => 'Maratona Um', 'is_active' => true, 'is_public' => true]);
        $second = Contest::factory()->create(['name' => 'Maratona Dois', 'is_active' => true, 'is_public' => true]);

        Site::factory()->create(['contest_id' => $first->id]);
        Site::factory()->create(['contest_id' => $second->id]);

        Problem::factory()->create(['contest_id' => $first->id, 'short_name' => 'A', 'name' => 'Problema Alfa']);
        Problem::factory()->create(['contest_id' => $second->id, 'short_name' => 'B', 'name' => 'Problema Beta']);

        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN, 'contest_id' => null]);

        $this->actingAs($admin)
            ->get('/scoreboard?contest_id='.$second->id)
            ->assertOk()
            ->assertSee('Maratona Dois')
            ->assertSee('Problema Beta');

        $this->actingAs($admin)
            ->get('/exercises?contest_id='.$second->id)
            ->assertOk()
            ->assertSee('Maratona Dois')
            ->assertSee('Problema Beta');

        $this->actingAs($admin)
            ->get('/clarifications?contest_id='.$second->id)
            ->assertOk()
            ->assertSee('Problema Beta');

        $this->actingAs($admin)
            ->get('/home?contest_id='.$second->id)
            ->assertOk()
            ->assertSee('contest_id='.$second->id);

        $this->actingAs($admin)
            ->getJson('/api/frontend/judging-health?contest_id='.$second->id)
            ->assertOk()
            ->assertJsonPath('data.contest_id', $second->id);

        $this->actingAs($admin)
            ->getJson('/api/frontend/judgehosts/calibration?contest_id='.$second->id)
            ->assertOk()
            ->assertJsonPath('data.contest_id', $second->id);
    }
}
