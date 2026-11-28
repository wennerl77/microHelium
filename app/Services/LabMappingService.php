<?php

namespace App\Services;

use App\Models\ContestLog;
use App\Models\Lab;
use App\Models\LabAssignment;
use App\Models\Site;
use App\Models\Task;
use Helium\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class LabMappingService
{
    /**
     * Garante que os 3 labs padrão (1, 2 e 3) existam para o site.
     *
     * @return Collection<int, Lab>
     */
    public function ensureSiteLabs(Site $site): Collection
    {
        return Lab::ensureDefaultsForSite($site);
    }

    /**
     * Atualiza configuração de um lab (nome, grade de PCs e staff exclusivo no site).
     *
     * @param  array{name: string, pc_count: int, grid_columns: int, staff_id: ?int}  $data
     */
    public function updateLab(Lab $lab, array $data, User $actor): Lab
    {
        return DB::transaction(function () use ($lab, $data, $actor): Lab {
            $lockedLab = Lab::query()->whereKey($lab->id)->lockForUpdate()->firstOrFail();

            $pcCount = (int) $data['pc_count'];
            $gridColumns = (int) $data['grid_columns'];
            $staffId = isset($data['staff_id']) ? (int) $data['staff_id'] : null;

            $maxAssignedPc = (int) (LabAssignment::query()
                ->where('lab_id', $lockedLab->id)
                ->whereNotNull('pc_number')
                ->max('pc_number') ?? 0);

            if ($maxAssignedPc > $pcCount) {
                throw ValidationException::withMessages([
                    'pc_count' => "Há uma equipe alocada no PC {$maxAssignedPc}. Mova ou remova essa equipe antes de reduzir a quantidade de PCs.",
                ]);
            }

            if ($staffId !== null) {
                $staff = User::query()
                    ->where('user_id', $staffId)
                    ->whereNull('anonymized_at')
                    ->first();

                if (! $staff || ! $staff->isStaff() || ! $staff->is_enabled) {
                    throw ValidationException::withMessages([
                        'staff_id' => 'Selecione uma conta de staff ativa para gerenciar este laboratório.',
                    ]);
                }

                if ($staff->site_id !== null && (int) $staff->site_id !== (int) $lockedLab->site_id) {
                    throw ValidationException::withMessages([
                        'staff_id' => 'Este staff pertence a outro site e não pode ser vinculado a este laboratório.',
                    ]);
                }

                $otherLab = Lab::query()
                    ->where('site_id', $lockedLab->site_id)
                    ->where('id', '!=', $lockedLab->id)
                    ->where('staff_id', $staffId)
                    ->first();

                if ($otherLab) {
                    throw ValidationException::withMessages([
                        'staff_id' => "Este staff já é responsável pelo Lab {$otherLab->lab_number}. Cada laboratório deve ter um staff diferente.",
                    ]);
                }
            }

            $lockedLab->update([
                'name' => trim($data['name']),
                'pc_count' => $pcCount,
                'grid_columns' => $gridColumns,
                'staff_id' => $staffId,
            ]);

            if ($lockedLab->site?->contest_id) {
                ContestLog::log(
                    (int) $lockedLab->site->contest_id,
                    'info',
                    "Lab {$lockedLab->lab_number} atualizado por {$actor->username}",
                    siteId: $lockedLab->site_id,
                    userId: $actor->user_id,
                    context: [
                        'lab_id' => $lockedLab->id,
                        'lab_number' => $lockedLab->lab_number,
                        'staff_id' => $staffId,
                        'pc_count' => $pcCount,
                    ]
                );
            }

            return $lockedLab->fresh(['staff:user_id,fullname,username']);
        });
    }

    /**
     * Aloca ou move uma equipe para um laboratório (e opcionalmente um PC numerado).
     * Apenas administradores devem invocar este método.
     */
    public function assignTeam(Site $site, User $team, Lab $lab, ?int $pcNumber, User $actor): LabAssignment
    {
        if ((int) $lab->site_id !== (int) $site->id) {
            throw ValidationException::withMessages([
                'lab_id' => 'O laboratório selecionado não pertence a este site.',
            ]);
        }

        if (! $team->isParticipant()) {
            throw ValidationException::withMessages([
                'user_id' => 'Apenas contas de equipe/aluno podem ser alocadas em laboratórios.',
            ]);
        }

        $belongsToSite = (int) $team->site_id === (int) $site->id
            || ($team->site_id === null && (int) $team->contest_id === (int) $site->contest_id);

        if (! $belongsToSite) {
            throw ValidationException::withMessages([
                'user_id' => 'A equipe selecionada não pertence a este site/competição.',
            ]);
        }

        return DB::transaction(function () use ($site, $team, $lab, $pcNumber, $actor): LabAssignment {
            $lockedLab = Lab::query()->whereKey($lab->id)->lockForUpdate()->firstOrFail();

            if ($pcNumber !== null && ($pcNumber < 1 || $pcNumber > $lockedLab->pc_count)) {
                throw ValidationException::withMessages([
                    'pc_number' => "O número do PC deve estar entre 1 e {$lockedLab->pc_count} para o Lab {$lockedLab->lab_number}.",
                ]);
            }

            if ($pcNumber !== null) {
                $occupied = LabAssignment::query()
                    ->where('lab_id', $lockedLab->id)
                    ->where('pc_number', $pcNumber)
                    ->where('user_id', '!=', $team->user_id)
                    ->lockForUpdate()
                    ->with('user:user_id,fullname,username')
                    ->first();

                if ($occupied) {
                    $occupant = $occupied->user?->fullname ?: $occupied->user?->username ?: 'outra equipe';
                    throw new ConflictHttpException("O PC {$pcNumber} do Lab {$lockedLab->lab_number} já está ocupado por {$occupant}.");
                }
            }

            $assignment = LabAssignment::updateOrCreate(
                [
                    'site_id' => $site->id,
                    'user_id' => $team->user_id,
                ],
                [
                    'lab_id' => $lockedLab->id,
                    'pc_number' => $pcNumber,
                    'assigned_by' => $actor->user_id,
                ]
            );

            // Mantém balões/tarefas ainda não concluídos apontando para o novo Lab/PC da equipe.
            Task::query()
                ->where('site_id', $site->id)
                ->where('user_id', $team->user_id)
                ->whereIn('status', ['pending', 'processing'])
                ->update([
                    'lab_id' => $lockedLab->id,
                    'pc_number' => $pcNumber,
                ]);

            if ($site->contest_id) {
                $pcLabel = $pcNumber !== null ? "PC {$pcNumber}" : 'sem PC definido';
                ContestLog::log(
                    (int) $site->contest_id,
                    'info',
                    "Equipe {$team->username} alocada no Lab {$lockedLab->lab_number} ({$pcLabel})",
                    siteId: $site->id,
                    userId: $actor->user_id,
                    context: [
                        'team_id' => $team->user_id,
                        'lab_id' => $lockedLab->id,
                        'lab_number' => $lockedLab->lab_number,
                        'pc_number' => $pcNumber,
                    ]
                );
            }

            return $assignment->fresh(['lab', 'user']);
        });
    }

    /**
     * Remove a alocação de uma equipe no site informado.
     */
    public function unassignTeam(Site $site, User $team, User $actor): void
    {
        DB::transaction(function () use ($site, $team, $actor): void {
            $deleted = LabAssignment::query()
                ->where('site_id', $site->id)
                ->where('user_id', $team->user_id)
                ->delete();

            Task::query()
                ->where('site_id', $site->id)
                ->where('user_id', $team->user_id)
                ->whereIn('status', ['pending', 'processing'])
                ->update([
                    'lab_id' => null,
                    'pc_number' => null,
                ]);

            if ($deleted > 0 && $site->contest_id) {
                ContestLog::log(
                    (int) $site->contest_id,
                    'info',
                    "Equipe {$team->username} removida do mapeamento de labs",
                    siteId: $site->id,
                    userId: $actor->user_id,
                    context: ['team_id' => $team->user_id]
                );
            }
        });
    }
}
