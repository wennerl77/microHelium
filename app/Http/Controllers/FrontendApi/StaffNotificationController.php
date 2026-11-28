<?php

namespace App\Http\Controllers\FrontendApi;

use App\Http\Controllers\Controller;
use App\Models\ExamParticipation;
use App\Models\Lab;
use App\Models\Task;
use Helium\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $staffLabs = $isAdmin ? collect() : Lab::allForStaff($user);
        $staffLab = $isAdmin ? null : Lab::resolveForStaff($user);

        if (! $isAdmin && $staffLabs->isEmpty()) {
            return response()->json([
                'data' => [
                    'is_admin' => false,
                    'has_assigned_lab' => false,
                    'lab' => null,
                    'pending_count' => 0,
                    'latest_task_id' => 0,
                    'tasks' => [],
                ],
            ]);
        }

        $query = Task::query()
            ->whereIn('status', ['pending', 'processing'])
            ->with([
                'contest:id,name',
                'site:id,name',
                'lab:id,lab_number,name',
                'problem:id,short_name,name,color_name,color_hex',
                'user:user_id,fullname,username',
            ])
            ->orderByDesc('id');

        if ($staffLabs->isNotEmpty()) {
            $query->whereIn('lab_id', $staffLabs->pluck('id')->all());
        } else {
            $requestedLabId = $request->integer('lab_id') ?: null;
            if ($requestedLabId) {
                $query->where('lab_id', $requestedLabId);
            }
        }

        if ($user->contest_id) {
            $query->where('contest_id', $user->contest_id);
        }

        $tasks = $query->limit(50)->get();

        $contestTeamPairs = $tasks
            ->map(fn (Task $t) => ['contest_id' => $t->contest_id, 'user_id' => $t->user_id])
            ->unique(fn ($p) => $p['contest_id'].':'.$p['user_id']);

        $membersByKey = [];
        if ($contestTeamPairs->isNotEmpty()) {
            $participations = ExamParticipation::query()
                ->whereIn('contest_id', $contestTeamPairs->pluck('contest_id')->unique()->all())
                ->whereIn('user_id', $contestTeamPairs->pluck('user_id')->unique()->all())
                ->with(['schoolTeam.members:id,school_team_id,name'])
                ->get();

            foreach ($participations as $participation) {
                $key = $participation->contest_id.':'.$participation->user_id;
                $membersByKey[$key] = $participation->schoolTeam
                    ? $participation->schoolTeam->members->pluck('name')->values()->all()
                    : [];
            }
        }

        $items = $tasks->map(function (Task $task) use ($membersByKey): array {
            $hex = is_string($task->color_hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $task->color_hex)
                ? $task->color_hex
                : null;

            return [
                'id' => $task->id,
                'task_number' => $task->task_number,
                'contest_id' => $task->contest_id,
                'contest_name' => $task->contest?->name,
                'site_name' => $task->site?->name,
                'lab_id' => $task->lab_id,
                'lab_number' => $task->lab?->lab_number,
                'lab_name' => $task->lab?->name,
                'pc_number' => $task->pc_number,
                'is_balloon' => (bool) $task->is_system,
                'description' => $task->description,
                'problem_short_name' => $task->problem?->short_name,
                'problem_name' => $task->problem?->name,
                'color_name' => $task->color_name,
                'color_hex' => $hex,
                'team_id' => $task->user_id,
                'team_name' => $task->user?->fullname ?? $task->user?->username ?? '-',
                'team_username' => $task->user?->username,
                'members' => $membersByKey[$task->contest_id.':'.$task->user_id] ?? [],
                'contest_time' => $task->contest_time,
                'status' => $task->status,
                'created_at' => $task->created_at?->toIso8601String(),
            ];
        })->values()->all();

        $latestTaskId = $tasks->max('id') ?? 0;

        return response()->json([
            'data' => [
                'is_admin' => $isAdmin,
                'has_assigned_lab' => $isAdmin || $staffLab !== null,
                'lab' => $staffLab ? [
                    'id' => $staffLab->id,
                    'lab_number' => $staffLab->lab_number,
                    'name' => $staffLab->name,
                    'site_id' => $staffLab->site_id,
                    'site_name' => $staffLab->site?->name,
                ] : null,
                'pending_count' => $tasks->count(),
                'latest_task_id' => (int) $latestTaskId,
                'tasks' => $items,
            ],
        ]);
    }

    public function complete(Request $request, Task $task): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->contest_id !== null) {
            $this->authorizeScopedAccess(
                $user->contest_id,
                $task->contest_id,
                'Você não pode concluir tarefas de outro contest.'
            );
        }

        if ($user->site_id && ! $user->isAdmin() && $task->site_id !== $user->site_id) {
            abort(403, 'Você não pode concluir tarefas de outra sede.');
        }

        if (! $user->isAdmin()) {
            $staffLabs = Lab::allForStaff($user);
            if ($staffLabs->isEmpty() || ! $staffLabs->contains('id', $task->lab_id)) {
                abort(403, 'Você não pode concluir tarefas de outro laboratório.');
            }
        }

        $task->update([
            'status' => 'done',
            'completed_time' => $task->contest?->getContestTime() ?? 0,
            'staff_id' => $user->user_id,
            'staff_site_id' => $user->site_id ?? $task->site_id,
        ]);

        return response()->json([
            'data' => [
                'id' => $task->id,
                'status' => $task->status,
            ],
        ]);
    }
}
