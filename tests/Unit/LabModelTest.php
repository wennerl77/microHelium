<?php

namespace Tests\Unit;

use App\Models\Contest;
use App\Models\Lab;
use App\Models\LabAssignment;
use App\Models\Site;
use App\Models\Task;
use Helium\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_ensure_defaults_for_site_creates_labs_one_through_three_idempotently(): void
    {
        $contest = Contest::factory()->create();
        $site = Site::factory()->for($contest)->create();

        $first = Lab::ensureDefaultsForSite($site);
        $second = Lab::ensureDefaultsForSite($site);

        $this->assertCount(3, $first);
        $this->assertSame([1, 2, 3], $first->pluck('lab_number')->all());
        $this->assertSame($first->pluck('id')->all(), $second->pluck('id')->all());
        $this->assertSame(3, $site->labs()->count());
    }

    public function test_same_staff_cannot_be_assigned_to_two_labs_in_the_same_site_at_db_level(): void
    {
        $contest = Contest::factory()->create();
        $site = Site::factory()->for($contest)->create();
        $staff = User::factory()->create(['user_type' => User::TYPE_STAFF]);

        $labs = Lab::ensureDefaultsForSite($site);
        $labs[0]->update(['staff_id' => $staff->user_id]);

        $this->expectException(QueryException::class);
        $labs[1]->update(['staff_id' => $staff->user_id]);
    }

    public function test_lab_and_lab_assignment_relations_resolve(): void
    {
        $contest = Contest::factory()->create();
        $site = Site::factory()->for($contest)->create();
        $staff = User::factory()->create(['user_type' => User::TYPE_STAFF]);
        $team = User::factory()->create(['user_type' => User::TYPE_TEAM, 'contest_id' => $contest->id, 'site_id' => $site->id]);
        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN]);

        $lab = Lab::ensureDefaultsForSite($site)->first();
        $lab->update(['staff_id' => $staff->user_id]);

        $assignment = LabAssignment::create([
            'site_id' => $site->id,
            'lab_id' => $lab->id,
            'user_id' => $team->user_id,
            'pc_number' => 7,
            'assigned_by' => $admin->user_id,
        ]);

        $task = Task::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'lab_id' => $lab->id,
            'pc_number' => 7,
            'user_id' => $team->user_id,
        ]);

        $this->assertSame($site->id, $lab->site->id);
        $this->assertSame($staff->user_id, $lab->staff->user_id);
        $this->assertCount(1, $lab->assignments);
        $this->assertCount(1, $lab->tasks);
        $this->assertSame($team->user_id, $assignment->user->user_id);
        $this->assertSame($admin->user_id, $assignment->assignedBy->user_id);
        $this->assertSame($lab->id, $task->lab->id);
        $this->assertCount(1, $staff->managedLabs);
        $this->assertCount(1, $team->labAssignments);
    }
}
