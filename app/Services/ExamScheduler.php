<?php

namespace App\Services;

use App\Http\Controllers\Backend\ContestWizardController;
use App\Models\Contest;
use App\Models\ContestLog;
use App\Models\ExamParticipation;
use App\Models\ExamTemplate;
use App\Models\Language;
use App\Models\SchoolTeam;
use Carbon\CarbonInterface;
use Helium\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Agenda uma prova a partir de um template: cria um Contest real, copia as
 * questões do template e cria as contas de acesso seguras para os times elegíveis.
 *
 * Cada time recebe:
 *  - Nome de exibição (fullname): Nome original do time (ex: "Bugados")
 *  - Líder da equipe: Participante 1 cadastrado
 *  - Login de acesso aleatório (username): Formato imprevisível team-<abc>
 *  - Senha aleatória direta: 8 caracteres alfanuméricos legíveis já habilitada
 */
class ExamScheduler
{
    public function __construct(
        private readonly ManagedAccountProvisioner $provisioner,
        private readonly TeamBatchProvisioner $teamBatchProvisioner
    ) {}

    /**
     * Times candidatos do nível do template nas escolas informadas,
     * incluindo histórico de participações em provas anteriores.
     *
     * @param  array<int, int>  $schoolIds
     * @return Collection<int, SchoolTeam>
     */
    public function candidateTeams(ExamTemplate $template, array $schoolIds)
    {
        return SchoolTeam::query()
            ->with(['school', 'members', 'participations.contest'])
            ->whereIn('school_id', $schoolIds)
            ->when($template->level !== null, fn ($q) => $q->where('level', $template->level))
            ->orderBy('school_id')
            ->orderBy('level')
            ->orderBy('name')
            ->get();
    }

    /**
     * Teams that would enter an exam of $template for these schools (nunca participaram na fase).
     *
     * @param  array<int, int>  $schoolIds
     * @return Collection<int, SchoolTeam>
     */
    public function eligibleTeams(ExamTemplate $template, array $schoolIds, ?int $phase = null)
    {
        $effectivePhase = $phase ?? $template->effectivePhase();

        return SchoolTeam::query()
            ->with(['school', 'members'])
            ->whereIn('school_id', $schoolIds)
            ->when($template->level !== null, fn ($q) => $q->where('level', $template->level))
            ->whereDoesntHave('participations', fn ($q) => $q->where('phase', $effectivePhase))
            ->orderBy('school_id')
            ->orderBy('level')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<int, int>  $schoolIds
     * @param  array<int, int>|null  $teamIds  Seleção explícita de times; quando null, usa os times elegíveis (legado).
     * @param  int|null  $duration  Duração da prova em minutos; quando null, usa a duração do template.
     * @param  int|null  $freezeMinutes  Minutos de congelamento antes do fim; quando null, usa o valor do template (limitado à duração).
     * @return array{contest: Contest, credentials: array<int, array{team: string, school: string, leader: string, username: string, password: string, members: string}>, links: array<int, array{team: string, school: string, leader: string, username: string, password: string, members: string}>}
     *
     * @throws \InvalidArgumentException when the template has no problems, team_ids/duration/freeze is invalid, or no team is eligible
     */
    public function schedule(
        ExamTemplate $template,
        CarbonInterface $start,
        array $schoolIds,
        ?int $adminId,
        ?int $phase = null,
        ?string $name = null,
        ?array $teamIds = null,
        ?int $duration = null,
        ?int $freezeMinutes = null,
    ): array {
        $effectivePhase = $phase ?? $template->effectivePhase();
        $effectiveDuration = $duration ?? (int) $template->duration;
        $effectiveFreeze = $freezeMinutes ?? min((int) $template->freeze_minutes, $effectiveDuration);

        if ($effectiveDuration < 1) {
            throw new \InvalidArgumentException('A duração da prova deve ser de pelo menos 1 minuto.');
        }
        if ($effectiveFreeze < 0) {
            throw new \InvalidArgumentException('O tempo de congelamento não pode ser negativo.');
        }
        if ($effectiveFreeze > $effectiveDuration) {
            throw new \InvalidArgumentException('O tempo de congelamento não pode ser maior que a duração da prova.');
        }

        $bankIds = $template->problems()->pluck('problem_bank.id')->all();
        if (! $bankIds) {
            throw new \InvalidArgumentException("O template {$template->code} não tem questões.");
        }

        return DB::transaction(function () use ($template, $start, $schoolIds, $adminId, $effectivePhase, $name, $teamIds, $bankIds, $effectiveDuration, $effectiveFreeze) {
            if ($teamIds !== null) {
                $uniqueTeamIds = array_values(array_unique(array_map('intval', $teamIds)));
                if ($uniqueTeamIds === []) {
                    throw new \InvalidArgumentException('Selecione ao menos um time para agendar a prova.');
                }

                $teams = SchoolTeam::query()
                    ->with(['school', 'members'])
                    ->whereIn('id', $uniqueTeamIds)
                    ->orderBy('school_id')
                    ->orderBy('level')
                    ->orderBy('name')
                    ->get();

                if ($teams->count() !== count($uniqueTeamIds)) {
                    throw new \InvalidArgumentException('Um ou mais times selecionados não existem.');
                }

                $allowedSchoolIds = array_map('intval', $schoolIds);
                foreach ($teams as $team) {
                    if (! in_array((int) $team->school_id, $allowedSchoolIds, true)) {
                        throw new \InvalidArgumentException("O time {$team->name} não pertence às escolas selecionadas.");
                    }
                    if ($template->level !== null && (int) $team->level !== (int) $template->level) {
                        throw new \InvalidArgumentException("O time {$team->name} não pertence ao nível {$template->code}.");
                    }
                }
            } else {
                $teams = $this->eligibleTeams($template, $schoolIds, $effectivePhase);
                if ($teams->isEmpty()) {
                    throw new \InvalidArgumentException("Nenhum time {$template->code} elegível nas escolas selecionadas.");
                }
            }

            $contest = Contest::create([
                'name' => $this->uniqueName($name ?: $template->name.' — '.$start->format('d/m/Y H:i')),
                'description' => null,
                'start_time' => $start,
                'duration' => $effectiveDuration,
                'freeze_time' => $effectiveFreeze,
                'penalty' => $template->penalty,
                'max_file_size' => 100,
                'is_active' => true,
                'is_public' => false,
                'exam_template_id' => $template->id,
            ]);

            $activeLanguages = Language::DEFAULT_CONTEST_LANGUAGES;
            ContestWizardController::provisionContestScaffolding($contest->id, $activeLanguages);
            ContestWizardController::addProblemsFromBank($contest->id, $bankIds, true);

            $siteId = (int) DB::table('sites')->where('contest_id', $contest->id)->value('id');

            $credentials = [];
            foreach ($teams as $team) {
                $credentials[] = $this->provisionTeam($contest, $team, $siteId, $adminId, $effectivePhase);
            }

            ContestLog::log($contest->id, 'info', "Prova agendada a partir do template {$template->code} com {$teams->count()} times.", $siteId, $adminId);

            return [
                'contest' => $contest,
                'credentials' => $credentials,
                'links' => $credentials, // retrocompatibilidade
            ];
        });
    }

    /**
     * Cancela uma prova inteira: desativa contas dos times, apaga as participações
     * (liberando os times para refazerem ou serem removidos), desativa e faz soft delete
     * no contest (preservando runs e logs para auditoria).
     */
    public function cancel(Contest $contest, ?int $adminId = null): void
    {
        if ($contest->exam_template_id === null) {
            throw new \InvalidArgumentException('Este contest não é uma prova agendada.');
        }

        DB::transaction(function () use ($contest, $adminId): void {
            $participations = ExamParticipation::where('contest_id', $contest->id)->get();
            $userIds = $participations->pluck('user_id')->all();

            if ($userIds !== []) {
                User::whereIn('user_id', $userIds)->update(['is_enabled' => false]);
            }

            User::where('contest_id', $contest->id)
                ->where('user_type', User::TYPE_TEAM)
                ->update(['is_enabled' => false]);

            $count = ExamParticipation::where('contest_id', $contest->id)->delete();

            $contest->update(['is_active' => false]);

            ContestLog::log(
                $contest->id,
                'warning',
                "Prova cancelada. {$count} participação(ões) removida(s) e contas desativadas.",
                null,
                $adminId
            );

            if (! $contest->trashed()) {
                $contest->delete();
            }
        });
    }

    /**
     * Remove um time específico de uma prova: desativa sua conta, apaga a participação
     * e grava um log de auditoria. Não cancela a prova mesmo se for o último time.
     */
    public function removeTeam(Contest $contest, SchoolTeam $team, ?int $adminId = null): void
    {
        if ($contest->exam_template_id === null) {
            throw new \InvalidArgumentException('Este contest não é uma prova agendada.');
        }

        DB::transaction(function () use ($contest, $team, $adminId): void {
            $participation = ExamParticipation::where('contest_id', $contest->id)
                ->where('school_team_id', $team->id)
                ->firstOrFail();

            User::where('user_id', $participation->user_id)->update(['is_enabled' => false]);

            $participation->delete();

            ContestLog::log(
                $contest->id,
                'warning',
                "Time {$team->name} removido da prova e conta desativada.",
                null,
                $adminId,
                context: ['school_team_id' => $team->id, 'user_id' => $participation->user_id]
            );
        });
    }

    /**
     * @return array{team: string, school: string, leader: string, username: string, password: string, members: string}
     */
    private function provisionTeam(Contest $contest, SchoolTeam $team, int $siteId, ?int $adminId, int $phase): array
    {
        $username = $this->generateRandomTeamUsername('team');
        $plainPassword = $this->teamBatchProvisioner->generateRandomPassword(8);

        $leader = $team->members->first();
        $leaderName = $leader ? $leader->name : 'Não informado';
        $otherMembers = $team->members->slice(1)->pluck('name')->implode(', ');
        $teamDescription = $team->school->name." | Líder: {$leaderName}".(filled($otherMembers) ? " | Integrantes: {$otherMembers}" : '');

        $user = User::create([
            'fullname' => $team->name,
            'username' => $username,
            'password' => Hash::make($plainPassword),
            'user_type' => User::TYPE_TEAM,
            'contest_id' => $contest->id,
            'site_id' => $siteId,
            'description' => $teamDescription,
            'is_enabled' => true,
            'profile_visibility' => 'private',
            'managed_by' => $adminId,
            'managed_at' => now(),
        ]);

        ExamParticipation::create([
            'school_team_id' => $team->id,
            'contest_id' => $contest->id,
            'user_id' => $user->user_id,
            'phase' => $phase,
        ]);

        return [
            'team' => $team->name,
            'school' => $team->school->name,
            'leader' => $leaderName,
            'username' => $username,
            'password' => $plainPassword,
            'members' => $team->members->pluck('name')->implode(', '),
        ];
    }

    /**
     * Gera um username aleatório único no formato team-<abc> (ex: team-k7p2).
     */
    public function generateRandomTeamUsername(string $prefix = 'team'): string
    {
        do {
            $suffix = $this->teamBatchProvisioner->generateRandomSuffix(4);
            $username = "{$prefix}-{$suffix}";
        } while (User::where('username', $username)->exists());

        return $username;
    }

    private function uniqueName(string $base): string
    {
        $name = $base;
        for ($i = 2; Contest::withTrashed()->where('name', $name)->exists(); $i++) {
            $name = "{$base} ({$i})";
        }

        return $name;
    }
}
