<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\Site;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_user_cannot_access_the_staff_screen()
    {
        $team = $this->createTestUser(['user_type' => 'team']);

        $response = $this->actingAs($team)->get('/staff/tasks');

        $response->assertStatus(403);
    }

    public function test_staff_can_view_tasks_for_their_contest()
    {
        $contest = Contest::factory()->create(['is_active' => true, 'start_time' => now()->subHour()]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $staff = $this->createTestUser(['user_type' => 'staff', 'contest_id' => $contest->id]);
        $team = $this->createTestUser(['user_type' => 'team', 'contest_id' => $contest->id, 'site_id' => $site->id]);

        Task::create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team->user_id,
            'task_number' => 1,
            'description' => 'Deliver balloon for problem A',
            'contest_time' => 100,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($staff)->get('/staff/tasks');

        $response->assertStatus(200);
        $response->assertViewIs('staff.tasks');
        $response->assertSeeText('Deliver balloon for problem A');
    }

    public function test_staff_can_mark_a_task_complete()
    {
        $contest = Contest::factory()->create(['is_active' => true, 'start_time' => now()->subHour()]);
        $site = Site::factory()->create(['contest_id' => $contest->id]);
        $staff = $this->createTestUser(['user_type' => 'staff', 'contest_id' => $contest->id]);
        $team = $this->createTestUser(['user_type' => 'team', 'contest_id' => $contest->id, 'site_id' => $site->id]);

        $task = Task::create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'user_id' => $team->user_id,
            'task_number' => 1,
            'description' => 'Print submission',
            'contest_time' => 100,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($staff)->post("/staff/tasks/{$task->id}/complete");

        $response->assertRedirect(route('staff.tasks'));
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'done',
            'staff_id' => $staff->user_id,
        ]);
    }

    public function test_staff_cannot_complete_a_task_from_another_contest()
    {
        $ownContest = Contest::factory()->create(['is_active' => true]);
        $staff = $this->createTestUser(['user_type' => 'staff', 'contest_id' => $ownContest->id]);

        $otherContest = Contest::factory()->create(['is_active' => true, 'start_time' => now()->subHour()]);
        $otherSite = Site::factory()->create(['contest_id' => $otherContest->id]);
        $otherTeam = $this->createTestUser(['user_type' => 'team', 'contest_id' => $otherContest->id, 'site_id' => $otherSite->id]);
        $otherTask = Task::create([
            'contest_id' => $otherContest->id,
            'site_id' => $otherSite->id,
            'user_id' => $otherTeam->user_id,
            'task_number' => 1,
            'description' => 'Not yours',
            'contest_time' => 100,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($staff)->post("/staff/tasks/{$otherTask->id}/complete");

        $response->assertStatus(403);
        $this->assertDatabaseHas('tasks', ['id' => $otherTask->id, 'status' => 'pending']);
    }

    public function test_admin_without_contest_sees_tasks_from_all_contests_and_can_filter()
    {
        $admin = $this->createAdminUser(['contest_id' => null, 'site_id' => null]);

        $contestA = Contest::factory()->create(['name' => 'Prova A', 'is_active' => true, 'start_time' => now()->subHour()]);
        $siteA = Site::factory()->create(['contest_id' => $contestA->id, 'name' => 'Sede A']);
        $teamA = $this->createTestUser(['user_type' => 'team', 'contest_id' => $contestA->id, 'site_id' => $siteA->id, 'fullname' => 'Time A', 'description' => 'Escola Alfa']);

        $contestB = Contest::factory()->create(['name' => 'Prova B', 'is_active' => true, 'start_time' => now()->subHour()]);
        $siteB = Site::factory()->create(['contest_id' => $contestB->id, 'name' => 'Sede B']);
        $teamB = $this->createTestUser(['user_type' => 'team', 'contest_id' => $contestB->id, 'site_id' => $siteB->id, 'fullname' => 'Time B', 'description' => 'Escola Beta']);

        Task::create([
            'contest_id' => $contestA->id,
            'site_id' => $siteA->id,
            'user_id' => $teamA->user_id,
            'task_number' => 1,
            'description' => 'Balao problema A',
            'contest_time' => 10,
            'status' => 'pending',
        ]);

        Task::create([
            'contest_id' => $contestB->id,
            'site_id' => $siteB->id,
            'user_id' => $teamB->user_id,
            'task_number' => 2,
            'description' => 'Impressao codigo B',
            'contest_time' => 20,
            'status' => 'done',
        ]);

        $this->actingAs($admin)->get('/staff/tasks')
            ->assertOk()
            ->assertSeeText('Prova A')
            ->assertSeeText('Escola Alfa')
            ->assertSeeText('Balao problema A')
            ->assertSeeText('Prova B')
            ->assertSeeText('Escola Beta')
            ->assertSeeText('Impressao codigo B');

        $this->actingAs($admin)->get('/staff/tasks?contest_id='.$contestB->id)
            ->assertOk()
            ->assertSeeText('Impressao codigo B')
            ->assertDontSeeText('Balao problema A');

        $this->actingAs($admin)->get('/staff/tasks?status=pending')
            ->assertOk()
            ->assertSeeText('Balao problema A')
            ->assertDontSeeText('Impressao codigo B');
    }
}
