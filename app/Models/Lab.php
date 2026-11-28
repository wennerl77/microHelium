<?php

namespace App\Models;

use Helium\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Lab extends Model
{
    public const ALLOWED_NUMBERS = [1, 2, 3];

    public const DEFAULT_PC_COUNT = 20;

    public const DEFAULT_GRID_COLUMNS = 5;

    protected $fillable = [
        'site_id',
        'lab_number',
        'name',
        'pc_count',
        'grid_columns',
        'staff_id',
    ];

    protected $casts = [
        'site_id' => 'integer',
        'lab_number' => 'integer',
        'pc_count' => 'integer',
        'grid_columns' => 'integer',
        'staff_id' => 'integer',
    ];

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return BelongsTo<User, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id', 'user_id');
    }

    /** @return HasMany<LabAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(LabAssignment::class);
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Garante que os Labs 1, 2 e 3 existam para o site informado e, caso um
     * lab recém-criado ou ainda sem responsável tenha uma conta de staff
     * padrão configurada no .env/config, pré-vincula automaticamente.
     *
     * @return Collection<int, self>
     */
    public static function ensureDefaultsForSite(Site $site): Collection
    {
        return DB::transaction(function () use ($site): Collection {
            /** @var array<int|string, array{username?: ?string}> $configuredStaff */
            $configuredStaff = config('auth.staff_labs', []);

            $labs = new Collection;

            foreach (self::ALLOWED_NUMBERS as $labNumber) {
                $lab = self::query()
                    ->where('site_id', $site->id)
                    ->where('lab_number', $labNumber)
                    ->first();

                if (! $lab) {
                    $defaultStaffId = self::resolveDefaultStaffId($site, $labNumber, $configuredStaff);

                    $lab = self::create([
                        'site_id' => $site->id,
                        'lab_number' => $labNumber,
                        'name' => "Lab {$labNumber}",
                        'pc_count' => self::DEFAULT_PC_COUNT,
                        'grid_columns' => self::DEFAULT_GRID_COLUMNS,
                        'staff_id' => $defaultStaffId,
                    ]);
                } elseif ($lab->staff_id === null) {
                    $defaultStaffId = self::resolveDefaultStaffId($site, $labNumber, $configuredStaff);
                    if ($defaultStaffId !== null) {
                        $lab->update(['staff_id' => $defaultStaffId]);
                    }
                }

                $labs->push($lab);
            }

            return $labs->sortBy('lab_number')->values();
        });
    }

    /**
     * @param  array<int|string, array{username?: ?string}>  $configuredStaff
     */
    private static function resolveDefaultStaffId(Site $site, int $labNumber, array $configuredStaff): ?int
    {
        $entry = $configuredStaff[$labNumber] ?? $configuredStaff[(string) $labNumber] ?? null;
        $username = is_array($entry) ? trim((string) ($entry['username'] ?? '')) : '';

        if ($username === '') {
            return null;
        }

        $candidate = User::query()
            ->where('username', $username)
            ->where('user_type', User::TYPE_STAFF)
            ->where('is_enabled', true)
            ->whereNull('anonymized_at')
            ->where(function ($query) use ($site) {
                $query->whereNull('site_id')->orWhere('site_id', $site->id);
            })
            ->first();

        if (! $candidate) {
            return null;
        }

        $alreadyAssigned = self::query()
            ->where('site_id', $site->id)
            ->where('staff_id', $candidate->user_id)
            ->exists();

        return $alreadyAssigned ? null : (int) $candidate->user_id;
    }

    /**
     * Retorna todos os laboratórios sob responsabilidade do usuário staff
     * (em sites/competições não removidos).
     *
     * @return Collection<int, self>
     */
    public static function allForStaff(User $user): Collection
    {
        if (! $user->isStaff()) {
            return new Collection;
        }

        return self::query()
            ->where('staff_id', $user->user_id)
            ->when($user->site_id !== null, fn ($query) => $query->where('site_id', $user->site_id))
            ->whereHas('site', fn ($siteQuery) => $siteQuery
                ->whereHas('contest', fn ($contestQuery) => $contestQuery->where('is_practice', false)))
            ->with(['site:id,name,contest_id', 'site.contest:id,name,is_active'])
            ->orderBy('lab_number')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Resolve o laboratório principal/ativo sob responsabilidade de um usuário staff.
     */
    public static function resolveForStaff(User $user): ?self
    {
        $labs = self::allForStaff($user);

        if ($labs->isEmpty()) {
            return null;
        }

        return $labs->first(fn (self $lab) => (bool) ($lab->site?->is_active && $lab->site?->contest?->is_active))
            ?? $labs->first();
    }
}
