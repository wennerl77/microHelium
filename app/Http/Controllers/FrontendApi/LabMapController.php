<?php

namespace App\Http\Controllers\FrontendApi;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\ExamParticipation;
use App\Models\Lab;
use App\Models\LabAssignment;
use App\Models\Site;
use App\Services\LabMapPdfBuilder;
use App\Services\LabMappingService;
use Helium\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class LabMapController extends Controller
{
    public function __construct(private readonly LabMappingService $mapping) {}

    public function index(Request $request): JsonResponse
    {
        $contests = Contest::query()
            ->competition()
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get(['id', 'name', 'is_active']);

        $requestedContestId = $request->integer('contest_id') ?: null;
        $contest = ($requestedContestId ? $contests->firstWhere('id', $requestedContestId) : null)
            ?? $contests->firstWhere('is_active', true)
            ?? $contests->first();

        $sites = $contest
            ? Site::query()
                ->where('contest_id', $contest->id)
                ->orderBy('id')
                ->get(['id', 'contest_id', 'name', 'is_active'])
            : collect();

        $requestedSiteId = $request->integer('site_id') ?: null;
        $site = ($requestedSiteId ? $sites->firstWhere('id', $requestedSiteId) : null)
            ?? $sites->first();

        if (! $contest || ! $site) {
            return response()->json([
                'data' => [
                    'contests' => $contests->map(fn (Contest $c) => [
                        'id' => $c->id,
                        'name' => $c->name,
                        'is_active' => (bool) $c->is_active,
                    ])->values(),
                    'contest_id' => $contest?->id,
                    'sites' => $sites->map(fn (Site $s) => ['id' => $s->id, 'name' => $s->name])->values(),
                    'site_id' => null,
                    'labs' => [],
                    'unassigned_teams' => [],
                    'staff_users' => [],
                ],
            ]);
        }

        $labs = $this->mapping->ensureSiteLabs($site);
        $labs->load('staff:user_id,fullname,username,email');

        $assignments = LabAssignment::query()
            ->where('site_id', $site->id)
            ->with('user:user_id,fullname,username,description,site_id,contest_id')
            ->orderByRaw('CASE WHEN pc_number IS NULL THEN 1 ELSE 0 END')
            ->orderBy('pc_number')
            ->orderBy('id')
            ->get();

        $teams = User::query()
            ->where('user_type', User::TYPE_TEAM)
            ->where('is_enabled', true)
            ->whereNull('anonymized_at')
            ->where(function ($query) use ($site) {
                $query->where('site_id', $site->id)
                    ->orWhere(function ($sub) use ($site) {
                        $sub->whereNull('site_id')->where('contest_id', $site->contest_id);
                    });
            })
            ->orderBy('fullname')
            ->orderBy('username')
            ->get(['user_id', 'fullname', 'username', 'description', 'site_id', 'contest_id']);

        $allTeamIds = $teams->pluck('user_id')
            ->merge($assignments->pluck('user_id'))
            ->unique()
            ->values()
            ->all();

        $participations = $this->loadParticipations((int) $site->contest_id, $allTeamIds);

        $assignmentsByLab = $assignments->groupBy('lab_id');
        $assignedUserIds = $assignments->pluck('user_id')->flip();

        $labsPayload = $labs->map(function (Lab $lab) use ($assignmentsByLab, $participations): array {
            /** @var Collection<int, LabAssignment> $labAssignments */
            $labAssignments = $assignmentsByLab->get($lab->id, collect());

            return [
                'id' => $lab->id,
                'site_id' => $lab->site_id,
                'lab_number' => $lab->lab_number,
                'name' => $lab->name,
                'pc_count' => $lab->pc_count,
                'grid_columns' => $lab->grid_columns,
                'staff_id' => $lab->staff_id,
                'staff' => $lab->staff ? [
                    'user_id' => $lab->staff->user_id,
                    'fullname' => $lab->staff->fullname,
                    'username' => $lab->staff->username,
                ] : null,
                'assignments' => $labAssignments->map(function (LabAssignment $assignment) use ($participations): array {
                    $team = $assignment->user;
                    $teamPayload = $team
                        ? $this->formatTeam($team, $participations->get($team->user_id))
                        : [
                            'user_id' => $assignment->user_id,
                            'fullname' => "Equipe #{$assignment->user_id}",
                            'username' => '',
                            'description' => null,
                            'school_name' => null,
                            'members' => [],
                        ];

                    return array_merge($teamPayload, [
                        'assignment_id' => $assignment->id,
                        'lab_id' => $assignment->lab_id,
                        'pc_number' => $assignment->pc_number,
                    ]);
                })->values()->all(),
            ];
        })->values()->all();

        $unassignedPayload = $teams
            ->reject(fn (User $team) => $assignedUserIds->has($team->user_id))
            ->map(fn (User $team) => $this->formatTeam($team, $participations->get($team->user_id)))
            ->values()
            ->all();

        $labByStaff = $labs->filter(fn (Lab $lab) => $lab->staff_id !== null)->keyBy('staff_id');

        $staffUsers = User::query()
            ->where('user_type', User::TYPE_STAFF)
            ->where('is_enabled', true)
            ->whereNull('anonymized_at')
            ->where(function ($query) use ($site) {
                $query->whereNull('site_id')->orWhere('site_id', $site->id);
            })
            ->orderBy('fullname')
            ->orderBy('username')
            ->get(['user_id', 'fullname', 'username', 'site_id'])
            ->map(function (User $staff) use ($labByStaff): array {
                /** @var Lab|null $assignedLab */
                $assignedLab = $labByStaff->get($staff->user_id);

                return [
                    'user_id' => $staff->user_id,
                    'fullname' => $staff->fullname,
                    'username' => $staff->username,
                    'assigned_lab_id' => $assignedLab?->id,
                    'assigned_lab_number' => $assignedLab?->lab_number,
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'data' => [
                'contests' => $contests->map(fn (Contest $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'is_active' => (bool) $c->is_active,
                ])->values(),
                'contest_id' => $contest->id,
                'sites' => $sites->map(fn (Site $s) => ['id' => $s->id, 'name' => $s->name])->values(),
                'site_id' => $site->id,
                'labs' => $labsPayload,
                'unassigned_teams' => $unassignedPayload,
                'staff_users' => $staffUsers,
            ],
        ]);
    }

    public function updateLab(Request $request, Lab $lab): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'pc_count' => ['required', 'integer', 'min:1', 'max:200'],
            'grid_columns' => ['required', 'integer', 'min:2', 'max:12'],
            'staff_id' => ['nullable', 'integer', 'exists:users,user_id'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $this->mapping->updateLab($lab, [
                'name' => (string) $validated['name'],
                'pc_count' => (int) $validated['pc_count'],
                'grid_columns' => (int) $validated['grid_columns'],
                'staff_id' => isset($validated['staff_id']) ? (int) $validated['staff_id'] : null,
            ], $actor);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Não foi possível atualizar o laboratório.',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'data' => [
                'lab' => [
                    'id' => $updated->id,
                    'site_id' => $updated->site_id,
                    'lab_number' => $updated->lab_number,
                    'name' => $updated->name,
                    'pc_count' => $updated->pc_count,
                    'grid_columns' => $updated->grid_columns,
                    'staff_id' => $updated->staff_id,
                    'staff' => $updated->staff ? [
                        'user_id' => $updated->staff->user_id,
                        'fullname' => $updated->staff->fullname,
                        'username' => $updated->staff->username,
                    ] : null,
                ],
            ],
        ]);
    }

    public function assign(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'lab_id' => ['required', 'integer', 'exists:labs,id'],
            'user_id' => ['required', 'integer', 'exists:users,user_id'],
            'pc_number' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $site = Site::findOrFail((int) $validated['site_id']);
        $lab = Lab::findOrFail((int) $validated['lab_id']);
        $team = User::findOrFail((int) $validated['user_id']);
        $pcNumber = isset($validated['pc_number']) ? (int) $validated['pc_number'] : null;

        /** @var User $actor */
        $actor = $request->user();

        try {
            $assignment = $this->mapping->assignTeam($site, $team, $lab, $pcNumber, $actor);
        } catch (ConflictHttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['pc_number' => [$e->getMessage()]],
            ], 409);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Não foi possível alocar a equipe.',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'data' => [
                'assignment' => [
                    'id' => $assignment->id,
                    'site_id' => $assignment->site_id,
                    'lab_id' => $assignment->lab_id,
                    'user_id' => $assignment->user_id,
                    'pc_number' => $assignment->pc_number,
                ],
            ],
        ]);
    }

    public function unassign(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'site_id' => ['required', 'integer', 'exists:sites,id'],
        ]);

        $site = Site::findOrFail((int) $validated['site_id']);
        /** @var User $actor */
        $actor = $request->user();

        $this->mapping->unassignTeam($site, $user, $actor);

        return response()->json([
            'data' => [
                'removed' => true,
                'user_id' => $user->user_id,
            ],
        ]);
    }

    public function exportPdf(Request $request, LabMapPdfBuilder $pdfBuilder): Response
    {
        $siteId = $request->integer('site_id') ?: null;
        $site = $siteId ? Site::find($siteId) : null;

        if (! $site) {
            $contest = Contest::query()->competition()->orderByDesc('is_active')->orderByDesc('id')->first();
            $site = $contest ? Site::query()->where('contest_id', $contest->id)->orderBy('id')->first() : null;
        }

        abort_if(! $site, 404, 'Site não encontrado para exportar o mapa.');

        $this->mapping->ensureSiteLabs($site);
        $binary = $pdfBuilder->buildForSite($site);
        $slug = Str::slug($site->name ?: 'site') ?: 'site';
        $filename = "mapeamento-labs-{$slug}.pdf";

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * @param  list<int>  $teamUserIds
     * @return Collection<int, ExamParticipation>
     */
    private function loadParticipations(int $contestId, array $teamUserIds): Collection
    {
        if ($teamUserIds === []) {
            return new Collection;
        }

        return ExamParticipation::query()
            ->where('contest_id', $contestId)
            ->whereIn('user_id', $teamUserIds)
            ->with([
                'schoolTeam:id,school_id,name',
                'schoolTeam.school:id,name',
                'schoolTeam.members:id,school_team_id,name,academic_registry',
            ])
            ->get()
            ->keyBy('user_id');
    }

    /**
     * @return array{user_id: int, fullname: string, username: string, description: ?string, school_name: ?string, members: list<array{name: string, academic_registry: ?string}>}
     */
    private function formatTeam(User $team, ?ExamParticipation $participation): array
    {
        $schoolTeam = $participation?->schoolTeam;
        $members = $schoolTeam
            ? $schoolTeam->members->map(fn ($m) => [
                'name' => $m->name,
                'academic_registry' => $m->academic_registry,
            ])->values()->all()
            : [];

        return [
            'user_id' => (int) $team->user_id,
            'fullname' => (string) $team->fullname,
            'username' => (string) $team->username,
            'description' => $team->description,
            'school_name' => $schoolTeam?->school?->name,
            'members' => $members,
        ];
    }
}
