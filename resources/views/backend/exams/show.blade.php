@extends('layouts.app')

@section('title', $contest->name)

@section('description', 'Detalhes da prova agendada e gerenciamento de times participantes.')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="p-3 rounded bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-card rounded-lg border border-border shadow-sm p-6 flex items-start justify-between gap-4 flex-wrap">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-primary text-primary-foreground">
                    {{ $contest->examTemplate?->code ?? 'PROVA' }}
                </span>
                <h2 class="text-xl font-semibold text-foreground">{{ $contest->name }}</h2>
                @if($contest->isRunning())
                    <span class="text-xs font-medium px-2 py-0.5 rounded bg-amber-500/15 text-amber-600 dark:text-amber-300">Em andamento</span>
                @endif
            </div>
            <p class="text-sm text-muted-foreground">
                Template: <strong>{{ $contest->examTemplate?->name ?? '—' }}</strong> ·
                Início: <strong>{{ $contest->start_time?->format('d/m/Y H:i') ?? '—' }}</strong> ·
                Duração: <strong>{{ $contest->duration }} min</strong> ·
                Congelamento: <strong>{{ (int) ($contest->getRawOriginal('freeze_time') ?? 0) }} min</strong> ·
                Times: <strong>{{ $contest->examParticipations->count() }}</strong> ·
                Submissões: <strong>{{ $totalRuns }}</strong>
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('backend.exams') }}" class="button-secondary text-xs">Voltar</a>
            @php
                $cancelMsg = "Cancelar a prova \"{$contest->name}\"?\n\n"
                    . "Times vinculados: {$contest->examParticipations->count()}\n"
                    . "Submissões registradas: {$totalRuns}\n\n"
                    . ($contest->isRunning() ? "ATENÇÃO: A prova está em andamento; os times perderão acesso imediatamente.\n\n" : '')
                    . "As contas serão desativadas e os times ficarão livres.";
            @endphp
            <form method="POST" action="{{ route('backend.exams.cancel', $contest) }}" class="js-confirm-form" data-confirm="{{ $cancelMsg }}">
                @csrf
                <button type="submit" class="px-3 py-2 rounded text-xs font-medium bg-destructive-soft text-destructive hover:opacity-90">
                    Cancelar prova
                </button>
            </form>
        </div>
    </div>

    <div class="bg-card rounded-lg border border-border shadow-sm p-6 space-y-4">
        <h3 class="text-lg font-semibold text-foreground">Times participantes</h3>

        @if($contest->examParticipations->isEmpty())
            <div class="p-4 rounded-lg bg-amber-500/10 border border-amber-500/30 text-amber-700 dark:text-amber-300 text-sm">
                Esta prova está sem times vinculados.
            </div>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-muted-foreground">
                        <th class="py-2">Time</th>
                        <th>Escola</th>
                        <th>Login</th>
                        <th>Conta ativa</th>
                        <th>Submissões</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach($contest->examParticipations as $participation)
                    @php
                        $team = $participation->schoolTeam;
                        $user = $participation->user;
                        $runsCount = (int) ($runsByUser[$participation->user_id] ?? 0);
                        $removeMsg = "Remover o time \"{$team->name}\" da prova?"
                            . ($runsCount > 0 ? "\n\nEste time já possui {$runsCount} submissão(ões) registrada(s)." : '')
                            . "\n\nA conta será desativada e o time ficará livre para outra prova.";
                    @endphp
                    <tr>
                        <td class="py-2 font-medium">{{ $team->name }}</td>
                        <td>{{ $team->school?->name ?? '—' }}</td>
                        <td class="font-mono text-xs">{{ $user?->username ?? '—' }}</td>
                        <td>
                            @if($user?->is_enabled)
                                <span class="text-emerald-600 dark:text-emerald-400 font-medium">Sim</span>
                            @else
                                <span class="text-muted-foreground">Não</span>
                            @endif
                        </td>
                        <td>{{ $runsCount }}</td>
                        <td class="py-2 text-right">
                            <form method="POST" action="{{ route('backend.exams.teams.remove', [$contest, $team]) }}" class="inline js-confirm-form" data-confirm="{{ $removeMsg }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded text-xs font-medium bg-destructive-soft text-destructive hover:opacity-90">
                                    Remover da prova
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

<script @cspNonce>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-confirm-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const msg = form.getAttribute('data-confirm') || 'Confirmar ação?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
</script>
@endsection
