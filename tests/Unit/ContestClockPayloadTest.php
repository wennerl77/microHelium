<?php

namespace Tests\Unit;

use App\Models\Contest;
use App\Models\ContestTimeAdjustment;
use App\Models\Site;
use App\Services\ContestClock;
use App\Support\ContestClockPayload;
use Helium\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContestClockPayloadTest extends TestCase
{
    public function test_orders_running_then_upcoming_then_recently_ended_and_excludes_old_or_finalized(): void
    {
        $now = now();

        // Encerrado há 40 min -> fora
        Contest::factory()->create([
            'name' => 'Encerrada Antiga',
            'is_public' => true,
            'is_active' => true,
            'start_time' => $now->copy()->subMinutes(100),
            'duration' => 60,
        ]);

        // Finalizada -> fora
        Contest::factory()->create([
            'name' => 'Finalizada',
            'is_public' => true,
            'is_active' => true,
            'start_time' => $now->copy()->subMinutes(10),
            'duration' => 60,
            'finalized_at' => $now->copy()->subMinute(),
        ]);

        // Treino -> fora
        Contest::factory()->create([
            'name' => 'Treino Livre',
            'is_public' => true,
            'is_active' => true,
            'is_practice' => true,
            'start_time' => $now->copy()->subMinutes(10),
            'duration' => 60,
        ]);

        // Encerrada há 10 min -> bucket 3
        $recentEnded = Contest::factory()->create([
            'name' => 'Encerrada Recente',
            'is_public' => true,
            'is_active' => true,
            'start_time' => $now->copy()->subMinutes(70),
            'duration' => 60,
        ]);

        // Próxima em 2h -> bucket 2 (depois)
        $upcomingLater = Contest::factory()->create([
            'name' => 'Proxima Tarde',
            'is_public' => true,
            'is_active' => true,
            'start_time' => $now->copy()->addHours(2),
            'duration' => 60,
        ]);

        // Próxima em 30m -> bucket 2 (antes)
        $upcomingSoon = Contest::factory()->create([
            'name' => 'Proxima Cedo',
            'is_public' => true,
            'is_active' => true,
            'start_time' => $now->copy()->addMinutes(30),
            'duration' => 60,
        ]);

        // Em andamento, termina em 90m -> bucket 1 (depois)
        $runningLater = Contest::factory()->create([
            'name' => 'Rodando Longa',
            'is_public' => true,
            'is_active' => true,
            'start_time' => $now->copy()->subMinutes(30),
            'duration' => 120,
        ]);

        // Em andamento, termina em 20m -> bucket 1 (antes)
        $runningSoon = Contest::factory()->create([
            'name' => 'Rodando Curta',
            'is_public' => true,
            'is_active' => true,
            'start_time' => $now->copy()->subMinutes(40),
            'duration' => 60,
        ]);

        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN]);

        $ordered = ContestClockPayload::orderedActiveFor($admin, $now);

        $this->assertSame([
            $runningSoon->id,
            $runningLater->id,
            $upcomingSoon->id,
            $upcomingLater->id,
            $recentEnded->id,
        ], $ordered->pluck('id')->all());
    }

    public function test_profile_isolation_for_anonymous_team_staff_site_judge_and_admin(): void
    {
        $public = Contest::factory()->running(10)->create(['is_public' => true, 'name' => 'Publica']);
        $privateA = Contest::factory()->running(10)->create(['is_public' => false, 'name' => 'Privada A']);
        $privateB = Contest::factory()->running(10)->create(['is_public' => false, 'name' => 'Privada B']);
        $siteB = Site::create(['contest_id' => $privateB->id, 'name' => 'Sede B', 'is_active' => true]);

        // Anônimo: só pública
        $this->assertSame(
            [$public->id],
            ContestClockPayload::orderedActiveFor(null)->pluck('id')->all()
        );

        // Time da Privada A: só Privada A (nunca pública nem Privada B)
        $teamA = User::factory()->create(['user_type' => User::TYPE_TEAM, 'contest_id' => $privateA->id]);
        $this->assertSame(
            [$privateA->id],
            ContestClockPayload::orderedActiveFor($teamA)->pluck('id')->all()
        );

        // Staff da Privada A: pública + Privada A
        $staffA = User::factory()->create(['user_type' => User::TYPE_STAFF, 'contest_id' => $privateA->id]);
        $this->assertEqualsCanonicalizing(
            [$public->id, $privateA->id],
            ContestClockPayload::orderedActiveFor($staffA)->pluck('id')->all()
        );

        // Site da Privada B (via site_id): pública + Privada B
        $siteUserB = User::factory()->create(['user_type' => User::TYPE_SITE, 'site_id' => $siteB->id]);
        $this->assertEqualsCanonicalizing(
            [$public->id, $privateB->id],
            ContestClockPayload::orderedActiveFor($siteUserB)->pluck('id')->all()
        );

        // Juiz e Admin: todas
        $judge = User::factory()->create(['user_type' => User::TYPE_JUDGE]);
        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN]);
        $this->assertCount(3, ContestClockPayload::orderedActiveFor($judge));
        $this->assertCount(3, ContestClockPayload::orderedActiveFor($admin));
    }

    public function test_preload_avoids_n_plus_one_queries_for_multiple_contests(): void
    {
        $now = now();
        $contests = Contest::factory()->count(5)->create([
            'is_public' => true,
            'is_active' => true,
            'start_time' => $now->copy()->subMinutes(10),
            'duration' => 120,
        ]);

        foreach ($contests as $contest) {
            Site::create(['contest_id' => $contest->id, 'name' => 'Sede', 'is_active' => true]);
            ContestTimeAdjustment::create([
                'contest_id' => $contest->id,
                'site_id' => null,
                'starts_at' => $now->copy()->subMinutes(5),
                'ends_at' => $now->copy()->subMinutes(2),
                'reason' => 'pausa',
            ]);
        }

        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN]);
        $clock = new ContestClock;

        DB::flushQueryLog();
        DB::enableQueryLog();

        $list = ContestClockPayload::orderedActiveFor($admin, $now, $clock);
        $payloads = $list->map(fn (Contest $c) => ContestClockPayload::forContest($c, $now, $clock));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(5, $payloads);
        // 1 query contests + 1 query sites + 1 query adjustments = 3 queries (sem N+1)
        $this->assertLessThanOrEqual(3, count($queries), 'Não deve disparar consultas por contest');
    }
}
