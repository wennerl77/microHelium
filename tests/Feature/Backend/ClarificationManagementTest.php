<?php

namespace Tests\Feature\Backend;

use App\Models\Clarification;
use App\Models\Contest;
use App\Models\Problem;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClarificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_origin_and_filter_clarifications_by_contest_status_and_search(): void
    {
        $admin = $this->createAdminUser(['contest_id' => null, 'site_id' => null]);

        $contestA = Contest::factory()->create(['name' => 'Maratona N1', 'is_active' => true]);
        $siteA = Site::factory()->create(['contest_id' => $contestA->id, 'name' => 'Sala 1']);
        $problemA = Problem::factory()->create(['contest_id' => $contestA->id, 'short_name' => 'A', 'name' => 'Soma']);
        $teamA = $this->createTestUser([
            'user_type' => 'team',
            'contest_id' => $contestA->id,
            'site_id' => $siteA->id,
            'fullname' => 'Time N1',
            'description' => 'Escola Estadual 1',
        ]);

        $contestB = Contest::factory()->create(['name' => 'Maratona N2', 'is_active' => true]);
        $siteB = Site::factory()->create(['contest_id' => $contestB->id, 'name' => 'Sala 2']);
        $teamB = $this->createTestUser([
            'user_type' => 'team',
            'contest_id' => $contestB->id,
            'site_id' => $siteB->id,
            'fullname' => 'Time N2',
            'description' => 'Escola Federal 2',
        ]);

        $clarifA = Clarification::create([
            'contest_id' => $contestA->id,
            'site_id' => $siteA->id,
            'user_id' => $teamA->user_id,
            'problem_id' => $problemA->id,
            'clarification_number' => 1,
            'question' => 'Pode haver numeros negativos?',
            'status' => 'pending',
            'contest_time' => 15,
        ]);

        Clarification::create([
            'contest_id' => $contestB->id,
            'site_id' => $siteB->id,
            'user_id' => $teamB->user_id,
            'problem_id' => null,
            'clarification_number' => 1,
            'question' => 'Qual o tempo limite?',
            'answer' => 'Veja o enunciado.',
            'status' => 'answered',
            'contest_time' => 25,
            'answered_time' => 27,
        ]);

        $this->actingAs($admin)->get(route('backend.clarifications'))
            ->assertOk()
            ->assertSeeText('Maratona N1')
            ->assertSeeText('Sala 1')
            ->assertSeeText('Escola Estadual 1')
            ->assertSeeText('A - Soma')
            ->assertSeeText('Pode haver numeros negativos?')
            ->assertSeeText('Maratona N2')
            ->assertSeeText('Qual o tempo limite?');

        $this->actingAs($admin)->get(route('backend.clarifications', ['contest_id' => $contestA->id]))
            ->assertOk()
            ->assertSeeText('Pode haver numeros negativos?')
            ->assertDontSeeText('Qual o tempo limite?');

        $this->actingAs($admin)->get(route('backend.clarifications', ['status' => 'answered']))
            ->assertOk()
            ->assertSeeText('Qual o tempo limite?')
            ->assertDontSeeText('Pode haver numeros negativos?');

        $this->actingAs($admin)->post(route('backend.clarifications.answer', $clarifA->id), [
            'answer' => 'Sim, leia a entrada.',
            'contest_id' => (string) $contestA->id,
        ])->assertRedirect(route('backend.clarifications', ['contest_id' => (string) $contestA->id]));

        $this->assertDatabaseHas('clarifications', [
            'id' => $clarifA->id,
            'status' => 'answered',
            'answer' => 'Sim, leia a entrada.',
        ]);
    }
}
