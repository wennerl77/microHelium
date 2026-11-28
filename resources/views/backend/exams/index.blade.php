@extends('layouts.app')

@section('title', 'Provas agendadas')

@section('description', 'Provas criadas a partir dos templates N1, N2, N3 e Aquecimento.')

@section('content')
<div class="bg-card rounded-lg border border-border shadow-sm p-6 space-y-4">
    <div class="flex items-center justify-between gap-4">
        <h2 class="text-xl font-semibold text-foreground">Provas</h2>
        <a href="{{ route('backend.exams.create') }}" class="button-primary">Agendar prova</a>
    </div>

    @if(session('success'))
        <div class="p-3 rounded bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-muted-foreground">
                <th class="py-2">Prova</th>
                <th>Template</th>
                <th>Início</th>
                <th>Duração</th>
                <th>Times</th>
                <th>Submissões</th>
                <th class="text-right">Ações</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($contests as $c)
            @php
                $teamsCount = $c->exam_participations_count ?? $c->users_count ?? 0;
                $runsCount = $c->runs_count ?? 0;
                $confirmMsg = "Cancelar a prova \"{$c->name}\"?\n\n"
                    . "Times vinculados: {$teamsCount}\n"
                    . "Submissões registradas: {$runsCount}\n\n"
                    . ($c->isRunning() ? "ATENÇÃO: A prova está em andamento; os times perderão acesso imediatamente.\n\n" : '')
                    . "As contas serão desativadas e os times ficarão livres para novas provas.";
            @endphp
            <tr>
                <td class="py-2 font-medium">{{ $c->name }}</td>
                <td>{{ $c->examTemplate?->code ?? '—' }}</td>
                <td>{{ $c->start_time?->format('d/m/Y H:i') }}</td>
                <td>{{ $c->duration }} min</td>
                <td>{{ $teamsCount }}</td>
                <td>{{ $runsCount }}</td>
                <td class="py-2 text-right">
                    <div class="inline-flex items-center gap-2">
                        <a href="{{ route('backend.exams.show', $c) }}" class="button-secondary text-xs">Ver</a>
                        <form method="POST" action="{{ route('backend.exams.cancel', $c) }}" class="inline js-confirm-form" data-confirm="{{ $confirmMsg }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 rounded text-xs font-medium bg-destructive-soft text-destructive hover:opacity-90">
                                Cancelar
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="py-6 text-center text-muted-foreground">Nenhuma prova agendada.</td></tr>
            @endforelse
        </tbody>
    </table>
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
