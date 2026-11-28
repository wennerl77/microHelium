<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\Lab;
use App\Models\Site;
use App\Models\Task;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabMapAccessAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_lab_map_and_move_teams(): void
    {
        $contest = Contest::factory()->create(['is_active' => true]);
        $site = Site::factory()->for($contest)->create();
        $labs = Lab::ensureDefaultsForSite($site);

        $admin = $this->createAdminUser();
        $staff = $this->createTestUser(['user_type' => User::TYPE_STAFF, 'site_id' => $site->id]);
        $siteCoord = $this->createTestUser(['user_type' => User::TYPE_SITE, 'site_id' => $site->id, 'contest_id' => $contest->id]);
        $judge = $this->createTestUser(['user_type' => User::TYPE_JUDGE, 'site_id' => $site->id, 'contest_id' => $contest->id]);
        $team = $this->createTestUser(['user_type' => User::TYPE_TEAM, 'site_id' => $site->id, 'contest_id' => $contest->id]);

        $this->get('/backend/lab-map')->assertRedirect('/login');

        foreach ([$staff, $siteCoord, $judge, $team] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/backend/lab-map')->assertStatus(403);
            $this->actingAs($nonAdmin)->getJson('/api/frontend/labs')->assertStatus(403);
            $this->actingAs($nonAdmin)->putJson("/api/frontend/labs/{$labs[0]->id}", [
                'name' => 'Lab Hack',
                'pc_count' => 10,
                'grid_columns' => 5,
                'staff_id' => null,
            ])->assertStatus(403);
            $this->actingAs($nonAdmin)->postJson('/api/frontend/labs/assignments', [
                'site_id' => $site->id,
                'lab_id' => $labs[0]->id,
                'user_id' => $team->user_id,
                'pc_number' => 1,
            ])->assertStatus(403);
            $this->actingAs($nonAdmin)->deleteJson("/api/frontend/labs/assignments/{$team->user_id}", [
                'site_id' => $site->id,
            ])->assertStatus(403);
        }

        $this->actingAs($admin)->get('/backend/lab-map')->assertOk();
        $this->actingAs($admin)->getJson("/api/frontend/labs?contest_id={$contest->id}")
            ->assertOk()
            ->assertJsonPath('data.site_id', $site->id)
            ->assertJsonCount(3, 'data.labs')
            ->assertJsonCount(1, 'data.unassigned_teams');
    }

    public function test_admin_must_assign_a_different_staff_to_each_lab_in_same_site(): void
    {
        $contest = Contest::factory()->create(['is_active' => true]);
        $site = Site::factory()->for($contest)->create();
        $labs = Lab::ensureDefaultsForSite($site);

        $admin = $this->createAdminUser();
        $staff1 = $this->createTestUser(['user_type' => User::TYPE_STAFF]);
        $staff2 = $this->createTestUser(['user_type' => User::TYPE_STAFF]);
        $team = $this->createTestUser(['user_type' => User::TYPE_TEAM, 'site_id' => $site->id, 'contest_id' => $contest->id]);

        $this->actingAs($admin)->putJson("/api/frontend/labs/{$labs[0]->id}", [
            'name' => 'Lab Computação 1',
            'pc_count' => 24,
            'grid_columns' => 6,
            'staff_id' => $staff1->user_id,
        ])->assertOk()
            ->assertJsonPath('data.lab.staff_id', $staff1->user_id);

        // Mesmo staff no Lab 2 do mesmo site deve ser rejeitado.
        $this->actingAs($admin)->putJson("/api/frontend/labs/{$labs[1]->id}", [
            'name' => 'Lab Computação 2',
            'pc_count' => 24,
            'grid_columns' => 6,
            'staff_id' => $staff1->user_id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('staff_id');

        // Conta não-staff também deve ser rejeitada.
        $this->actingAs($admin)->putJson("/api/frontend/labs/{$labs[1]->id}", [
            'name' => 'Lab Computação 2',
            'pc_count' => 24,
            'grid_columns' => 6,
            'staff_id' => $team->user_id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('staff_id');

        // Outro staff distinto funciona.
        $this->actingAs($admin)->putJson("/api/frontend/labs/{$labs[1]->id}", [
            'name' => 'Lab Computação 2',
            'pc_count' => 24,
            'grid_columns' => 6,
            'staff_id' => $staff2->user_id,
        ])->assertOk()
            ->assertJsonPath('data.lab.staff_id', $staff2->user_id);
    }

    public function test_admin_can_assign_move_without_or_with_pc_and_syncs_pending_tasks(): void
    {
        $contest = Contest::factory()->create(['is_active' => true]);
        $site = Site::factory()->for($contest)->create();
        $labs = Lab::ensureDefaultsForSite($site);

        $admin = $this->createAdminUser();
        $teamA = $this->createTestUser(['user_type' => User::TYPE_TEAM, 'site_id' => $site->id, 'contest_id' => $contest->id]);
        $teamB = $this->createTestUser(['user_type' => User::TYPE_TEAM, 'site_id' => $site->id, 'contest_id' => $contest->id]);

        // Aloca Equipe A sem PC no Lab 1 e Equipe B no PC 5 do Lab 1.
        $this->actingAs($admin)->postJson('/api/frontend/labs/assignments', [
            'site_id' => $site->id,
            'lab_id' => $labs[0]->id,
            'user_id' => $teamA->user_id,
            'pc_number' => null,
        ])->assertOk()
            ->assertJsonPath('data.assignment.pc_number', null);

        $this->actingAs($admin)->postJson('/api/frontend/labs/assignments', [
            'site_id' => $site->id,
            'lab_id' => $labs[0]->id,
            'user_id' => $teamB->user_id,
            'pc_number' => 5,
        ])->assertOk()
            ->assertJsonPath('data.assignment.pc_number', 5);

        // Colisão no PC 5 deve falhar com 409.
        $this->actingAs($admin)->postJson('/api/frontend/labs/assignments', [
            'site_id' => $site->id,
            'lab_id' => $labs[0]->id,
            'user_id' => $teamA->user_id,
            'pc_number' => 5,
        ])->assertStatus(409);

        // Cria uma tarefa pendente e uma concluída para Equipe A no Lab 1.
        $pendingTask = Task::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'lab_id' => $labs[0]->id,
            'pc_number' => null,
            'user_id' => $teamA->user_id,
            'status' => 'pending',
        ]);
        $doneTask = Task::factory()->create([
            'contest_id' => $contest->id,
            'site_id' => $site->id,
            'lab_id' => $labs[0]->id,
            'pc_number' => null,
            'user_id' => $teamA->user_id,
            'status' => 'done',
        ]);

        // Admin move Equipe A para o Lab 2 PC 12.
        $this->actingAs($admin)->postJson('/api/frontend/labs/assignments', [
            'site_id' => $site->id,
            'lab_id' => $labs[1]->id,
            'user_id' => $teamA->user_id,
            'pc_number' => 12,
        ])->assertOk()
            ->assertJsonPath('data.assignment.lab_id', $labs[1]->id)
            ->assertJsonPath('data.assignment.pc_number', 12);

        $pendingTask->refresh();
        $doneTask->refresh();
        $this->assertSame($labs[1]->id, $pendingTask->lab_id);
        $this->assertSame(12, $pendingTask->pc_number);
        // Histórico concluído permanece intacto.
        $this->assertSame($labs[0]->id, $doneTask->lab_id);
        $this->assertNull($doneTask->pc_number);

        // Desaloca Equipe A.
        $this->actingAs($admin)->deleteJson("/api/frontend/labs/assignments/{$teamA->user_id}", [
            'site_id' => $site->id,
        ])->assertOk();

        $this->assertDatabaseMissing('lab_assignments', [
            'site_id' => $site->id,
            'user_id' => $teamA->user_id,
        ]);
        $this->assertNull($pendingTask->fresh()->lab_id);
    }

    public function test_only_admin_can_export_lab_map_pdf(): void
    {
        $contest = Contest::factory()->create(['is_active' => true]);
        $site = Site::factory()->for($contest)->create(['name' => 'IFMG - Ouro Branco']);
        $labs = Lab::ensureDefaultsForSite($site);

        $admin = $this->createAdminUser();
        $staff = $this->createTestUser(['user_type' => User::TYPE_STAFF, 'site_id' => $site->id]);
        $team = $this->createTestUser(['user_type' => User::TYPE_TEAM, 'site_id' => $site->id, 'contest_id' => $contest->id]);

        $this->get("/backend/lab-map/export-pdf?site_id={$site->id}")->assertRedirect('/login');

        $this->actingAs($admin)->postJson('/api/frontend/labs/assignments', [
            'site_id' => $site->id,
            'lab_id' => $labs[0]->id,
            'user_id' => $team->user_id,
            'pc_number' => 4,
        ])->assertOk();

        $this->actingAs($staff)->get("/backend/lab-map/export-pdf?site_id={$site->id}")->assertStatus(403);
        $this->actingAs($team)->get("/backend/lab-map/export-pdf?site_id={$site->id}")->assertStatus(403);

        $response = $this->actingAs($admin)->get("/backend/lab-map/export-pdf?site_id={$site->id}");
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', (string) $response->getContent());
    }
}
