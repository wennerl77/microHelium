<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\ContestTimeAdjustment;
use App\Models\Site;
use App\Services\ContestClock;
use App\Services\ContestFinalizer;
use App\Services\ContestLifecycle;
use Helium\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Issue #223 -- o relogio da interface precisa perguntar ao servidor.
 *
 * Ele calculava "acabou" e "congelado" com o relogio LOCAL, e escondia o
 * aviso de congelamento depois do fim -- enquanto o servidor mantinha o
 * placar congelado (#189). Os dois discordavam na hora exata em que a
 * discordancia custa caro: a cerimonia.
 *
 * O trabalho de interface fica com quem cuida do frontend. O que estes
 * testes fixam e o CONTRATO do lado do servidor, para que a interface possa
 * parar de adivinhar.
 */
class CurrentContestStateTest extends TestCase
{
    private function current(?User $user = null): ?array
    {
        $user ??= User::factory()->create(['user_type' => User::TYPE_ADMIN]);

        return $this->actingAs($user)->getJson('/api/contest/current')->assertStatus(200)->json();
    }

    /**
     * O contest de TREINO (#43) nunca e "o evento".
     *
     * Sem o scope competition(), o primeiro is_active da tabela podia ser o
     * de treino, e o relogio da prova mostraria o relogio do treino. E o
     * mesmo defeito que o #225 acabou de consertar nos atalhos legados.
     */
    public function test_the_practice_contest_is_never_the_event(): void
    {
        Contest::factory()->running(30)->create(['is_public' => true, 'is_practice' => true, 'name' => 'Treino Livre']);
        Contest::factory()->running(30)->create(['is_public' => true, 'is_practice' => false, 'name' => 'Maratona']);

        $this->assertSame('Maratona', $this->current()['name']);
    }

    /**
     * Acabar e congelar sao coisas diferentes desde o #189: a prova termina
     * e o placar continua congelado ate alguem revelar. O relogio precisa
     * dos dois para nao esconder o aviso cedo demais.
     */
    public function test_a_finished_contest_still_reports_its_freeze(): void
    {
        $contest = Contest::factory()->finished()->create(['is_public' => true]);
        $team = User::factory()->create(['user_type' => User::TYPE_TEAM, 'contest_id' => $contest->id]);

        $body = $this->current($team);

        $this->assertTrue($body['is_ended']);
        $this->assertFalse($body['is_running']);
        $this->assertTrue($body['is_frozen'], 'acabar nao descongela');
        $this->assertFalse($body['is_unfrozen']);
    }

    /**
     * `is_frozen: false` sozinho nao distingue "nunca congelou" de "foi
     * revelado" -- e a cerimonia e exatamente a segunda.
     */
    public function test_revealing_is_distinguishable_from_never_having_frozen(): void
    {
        $contest = Contest::factory()->finished()->create(['is_public' => true]);
        $team = User::factory()->create(['user_type' => User::TYPE_TEAM, 'contest_id' => $contest->id]);

        $semCongelamento = $this->current($team);
        $this->assertTrue($semCongelamento['is_frozen']);

        $contest->update(['unfrozen_at' => now()]);

        $revelado = $this->current($team);
        $this->assertFalse($revelado['is_frozen']);
        $this->assertTrue($revelado['is_unfrozen']);
        $this->assertNotNull($revelado['unfrozen_at']);

        $nuncaCongelou = Contest::factory()->running(10)->create(['is_public' => true]);
        $contest->update(['is_active' => false]);
        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN]);

        $body = $this->current($admin);
        $this->assertFalse($body['is_frozen']);
        $this->assertFalse($body['is_unfrozen'], 'nunca congelou nao e o mesmo que revelado');
    }

    public function test_the_finalized_state_is_visible(): void
    {
        $contest = Contest::factory()->finished()->create(['is_public' => true, 'unfrozen_at' => now()]);
        $team = User::factory()->create(['user_type' => User::TYPE_TEAM, 'contest_id' => $contest->id]);

        $this->assertFalse($this->current($team)['is_finalized']);

        app(ContestFinalizer::class)->finalize($contest, null);

        $body = $this->current($team);
        $this->assertTrue($body['is_finalized']);
        $this->assertNotNull($body['finalized_at']);
    }

    /**
     * O fim vem do servidor porque o cliente nao tem como calcula-lo: desde
     * o #198 ele inclui os intervalos removidos, e desde o #225 pode ter
     * sido encurtado por um encerramento antecipado. start_time + duration
     * nao basta mais.
     */
    public function test_the_end_time_reflects_an_early_end(): void
    {
        $contest = Contest::factory()->running(100)->create(['is_public' => true, 'is_public' => true]);
        $antes = $this->current()['end_time'];

        app(ContestLifecycle::class)->endEarly($contest->fresh(), null);

        $depois = $this->current()['end_time'];

        $this->assertNotSame($antes, $depois, 'encerrar mais cedo tem que mover o fim');
        $this->assertFalse($this->current()['is_running']);
    }

    /**
     * E reflete os intervalos REMOVIDOS (#198).
     *
     * Este caso existe separado do anterior porque encerrar mais cedo muda a
     * propria `duration` -- entao `start_time + duration` da a mesma
     * resposta e o teste nao distinguia as duas formulas. Uma mutacao
     * mostrou isso. Com tempo removido, a conta ingenua erra por exatamente
     * o tanto que foi descontado, e a interface mostraria a prova acabando
     * cedo demais.
     */
    public function test_the_end_time_includes_removed_intervals(): void
    {
        $contest = Contest::factory()->running(100)->create(['is_public' => true, 'is_public' => true]);
        $ingenuo = $contest->start_time->copy()->addMinutes($contest->duration);

        ContestTimeAdjustment::create([
            'contest_id' => $contest->id,
            'site_id' => null,
            'starts_at' => $contest->start_time->copy()->addMinutes(20),
            'ends_at' => $contest->start_time->copy()->addMinutes(60),
            'reason' => 'queda de energia',
        ]);
        app(ContestClock::class)->forget();

        $informado = Carbon::parse($this->current()['end_time']);

        $this->assertSame(
            40 * 60,
            (int) $ingenuo->diffInSeconds($informado),
            'o fim tem que andar os quarenta minutos removidos'
        );
    }

    /**
     * O relogio do servidor, para a interface medir a propria defasagem em
     * vez de confiar no relogio da maquina de quem olha.
     */
    public function test_the_server_clock_travels_with_the_state(): void
    {
        Contest::factory()->running(10)->create(['is_public' => true, 'is_public' => true]);

        $this->assertNotNull($this->current()['server_time']);
    }

    /**
     * Sem competicao ativa a resposta e um OBJETO VAZIO, e nao `null`.
     *
     * A rota escreve `response()->json(null)`, e o Laravel serializa isso
     * como `{}`. A diferenca importa para quem consome: `{}` e TRUTHY, entao
     * um `if (data)` renderiza um relogio para um contest que nao existe. O
     * componente atual escapa porque testa `data?.start_time`, e nao a
     * existencia do objeto.
     *
     * Fixado como esta, e nao "consertado" para `null`: o consumidor de hoje
     * ja lida certo com o formato atual, e trocar a forma do fio por
     * elegancia quebraria quem o le. O que vale e a armadilha estar escrita,
     * para quem for reescrever o relogio no #223 nao supor que a verdade
     * seja a outra.
     */
    public function test_with_no_active_competition_the_body_is_an_empty_object(): void
    {
        Contest::factory()->running(10)->create(['is_public' => true, 'is_active' => false]);
        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN]);

        $content = trim($this->actingAs($admin)->getJson('/api/contest/current')->assertStatus(200)->getContent());

        $this->assertSame('{}', $content);
        $this->assertNotSame('null', $content, 'se isto mudar, o aviso acima precisa mudar junto');
    }

    public function test_current_fallback_prefers_running_over_recently_ended(): void
    {
        Contest::factory()->create([
            'name' => 'Encerrada Recente',
            'is_public' => true,
            'is_active' => true,
            'start_time' => now()->subMinutes(70),
            'duration' => 60,
        ]);
        Contest::factory()->create([
            'name' => 'Em Andamento',
            'is_public' => true,
            'is_active' => true,
            'start_time' => now()->subMinutes(10),
            'duration' => 120,
        ]);

        $this->assertSame('Em Andamento', $this->current()['name']);
    }

    public function test_clocks_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/contest/clocks')->assertStatus(401);
    }

    public function test_clocks_endpoint_enforces_profile_isolation_and_order(): void
    {
        $endedRecent = Contest::factory()->create([
            'name' => 'Encerrada Recente',
            'is_public' => true,
            'is_active' => true,
            'start_time' => now()->subMinutes(70),
            'duration' => 60,
        ]);
        Contest::factory()->create([
            'name' => 'Encerrada Antiga',
            'is_public' => true,
            'is_active' => true,
            'start_time' => now()->subMinutes(120),
            'duration' => 60,
        ]);
        Contest::factory()->create([
            'name' => 'Finalizada',
            'is_public' => true,
            'is_active' => true,
            'start_time' => now()->subMinutes(10),
            'duration' => 120,
            'finalized_at' => now(),
        ]);
        $privateA = Contest::factory()->create([
            'name' => 'Privada A',
            'is_public' => false,
            'is_active' => true,
            'start_time' => now()->subMinutes(20),
            'duration' => 60,
        ]);
        $privateB = Contest::factory()->create([
            'name' => 'Privada B',
            'is_public' => false,
            'is_active' => true,
            'start_time' => now()->addMinutes(30),
            'duration' => 60,
        ]);
        $siteB = Site::create(['contest_id' => $privateB->id, 'name' => 'Sede B', 'is_active' => true]);

        // Admin vê todas as 3 válidas na ordem: em andamento, próxima, encerrada recente
        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN]);
        $adminClocks = $this->actingAs($admin)->getJson('/api/contest/clocks')->assertStatus(200)->json();
        $this->assertSame(['Privada A', 'Privada B', 'Encerrada Recente'], array_column($adminClocks, 'name'));

        // Time da Privada A vê SOMENTE a Privada A (nem pública nem Privada B)
        $teamA = User::factory()->create(['user_type' => User::TYPE_TEAM, 'contest_id' => $privateA->id]);
        $teamClocks = $this->actingAs($teamA)->getJson('/api/contest/clocks')->assertStatus(200)->json();
        $this->assertSame(['Privada A'], array_column($teamClocks, 'name'));

        // Site da Privada B vê pública (Encerrada Recente) + Privada B
        $siteUser = User::factory()->create(['user_type' => User::TYPE_SITE, 'site_id' => $siteB->id]);
        $siteClocks = $this->actingAs($siteUser)->getJson('/api/contest/clocks')->assertStatus(200)->json();
        $this->assertSame(['Privada B', 'Encerrada Recente'], array_column($siteClocks, 'name'));

        // Staff sem contest vê apenas públicas
        $staff = User::factory()->create(['user_type' => User::TYPE_STAFF]);
        $staffClocks = $this->actingAs($staff)->getJson('/api/contest/clocks')->assertStatus(200)->json();
        $this->assertSame([$endedRecent->id], array_column($staffClocks, 'id'));
    }

    public function test_clocks_endpoint_avoids_n_plus_one_queries(): void
    {
        Contest::factory()->count(4)->running(10)->create(['is_public' => true]);
        $admin = User::factory()->create(['user_type' => User::TYPE_ADMIN]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($admin)->getJson('/api/contest/clocks')->assertStatus(200)->assertJsonCount(4);

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(4, count($queries), 'Não deve haver N+1 por contest');
    }
}
