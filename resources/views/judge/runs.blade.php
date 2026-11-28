@extends('layouts.app')

@section('title', 'Julgar Submissões')

@section('description', 'Revise os envios pendentes e consulte os julgamentos recentes.')

@section('content')
<div class="feature-actions mb-5">
    <a href="/judge/health" class="button-secondary">Saúde do julgamento</a>
    {{-- Issue #245: o texto "se discordar, use o rejulgamento", logo abaixo,
         apontava para uma coisa que nao tinha onde ser feita. --}}
    <a href="{{ route('judge.rejudgings') }}" class="button-secondary">Rejulgamento em lote</a>
</div>
<div class="space-y-6">

    <div class="bg-card rounded-lg border border-border shadow-sm">
        <div class="p-6 border-b border-border">
{{-- Issue #193: segurar o julgamento de um problema com defeito, sem tirar
     o enunciado das equipes. Pausar guarda so o veredito: o envio continua
     entrando e fica aguardando, e a equipe ve "em avaliacao", que e verdade. --}}
@if($problems->isNotEmpty())
<div class="surface p-6 mb-6">
    <h2 class="text-xl font-semibold text-foreground mb-1">Julgamento por problema</h2>
    <p class="text-sm text-muted-foreground mb-4">Pause quando o problema estiver errado: as equipes continuam submetendo e nenhum veredito sai — ninguém paga penalidade por defeito da banca.</p>
    <div class="flex flex-wrap gap-2">
        @foreach($problems as $problem)
            <div class="flex items-center gap-2 px-3 py-2 border border-border rounded-lg {{ $problem->isJudgingPaused() ? 'bg-warning-soft' : '' }}">
                <span class="font-medium text-foreground">{{ $problem->short_name }}</span>
                @if($problem->waiting_runs_count > 0)
                    <span class="text-xs text-muted-foreground">{{ $problem->waiting_runs_count }} aguardando</span>
                @endif
                @if($problem->isJudgingPaused())
                    <form action="{{ route('judge.problems.resume', $problem) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-xs text-primary hover:underline">Retomar</button>
                    </form>
                @else
                    <form action="{{ route('judge.problems.pause', $problem) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="text-xs text-muted-foreground hover:text-warning hover:underline">Pausar</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endif

            <h2 class="text-xl font-semibold text-foreground">Pendentes de Julgamento</h2>
            <p class="text-sm text-muted-foreground">{{ $contest?->name ?? 'Todos os contests' }}</p>
        </div>

        <form method="GET" action="{{ route('judge.runs') }}" class="p-6 border-b border-border grid gap-4 md:grid-cols-4 items-end">
            @if($canSwitchContest)
            <div>
                <label for="judge-contest" class="block text-sm font-medium text-foreground mb-1">Prova / Contest</label>
                <select id="judge-contest" name="contest_id" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todos</option>
                    @foreach($contests as $option)
                        <option value="{{ $option->id }}" @selected($filters['contest_id'] === (string) $option->id)>
                            {{ $option->name }}{{ $option->is_active ? ' (Ativo)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif

            @if($canSwitchSite)
            <div>
                <label for="judge-site" class="block text-sm font-medium text-foreground mb-1">Sede</label>
                <select id="judge-site" name="site_id" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todas</option>
                    @foreach($sites as $siteOption)
                        <option value="{{ $siteOption->id }}" @selected($filters['site_id'] === (string) $siteOption->id)>{{ $siteOption->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div class="{{ $canSwitchContest && $canSwitchSite ? 'md:col-span-2' : ($canSwitchContest || $canSwitchSite ? 'md:col-span-3' : 'md:col-span-4') }}">
                <label for="judge-q" class="block text-sm font-medium text-foreground mb-1">Buscar</label>
                <div class="flex gap-2">
                    <input id="judge-q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="120"
                           placeholder="Run #, equipe, escola, problema ou prova…"
                           class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <button type="submit" class="px-4 py-2 bg-primary text-primary-foreground text-sm font-medium rounded-lg hover:bg-primary-hover transition-colors whitespace-nowrap">
                        Filtrar
                    </button>
                    @if(array_filter($filters))
                        <a href="{{ route('judge.runs') }}" class="px-3 py-2 bg-muted text-foreground text-sm font-medium rounded-lg hover:bg-accent transition-colors whitespace-nowrap">
                            Limpar
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table id="judge-runs-table" class="w-full">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Run</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Prova / Sede</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Equipe / Origem</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Problema</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Linguagem</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Julgar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($pendingRuns as $run)
                    <tr class="hover:bg-muted/50 transition-colors {{ $run->isOverdue() ? 'bg-destructive-soft/40' : '' }}">
                        <td class="px-4 py-3 font-mono text-sm">
                            #{{ $run->run_number }}
                            @if($run->isOverdue())
                                <span class="ml-1 px-1.5 py-0.5 text-xs font-medium bg-destructive-soft text-destructive rounded" title="Aguardando julgamento ha mais tempo que o limite do site">Atrasado</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $run->contest->name ?? '-' }}</div>
                            <div class="text-xs text-muted-foreground">{{ $run->site->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $run->user->fullname ?? $run->user->username }}</div>
                            @if($run->user?->username)
                                <div class="text-xs font-mono text-muted-foreground">{{ $run->user->username }}</div>
                            @endif
                            @if($run->user?->description)
                                <div class="text-xs text-muted-foreground mt-0.5 max-w-xs break-words">{{ $run->user->description }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $run->problem->short_name }} - {{ $run->problem->name }}</td>
                        <td class="px-4 py-3 text-sm">{{ $run->language->name }}</td>
                        <td class="px-4 py-3">
                            @php($runAnswers = $answersByContest->get($run->contest_id) ?? $answers)
                            <form action="{{ route('judge.runs.judge', $run) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                <select aria-label="Veredito da submissão {{ $run->run_number }}" name="answer_id" required class="text-sm px-2 py-1.5 bg-background border border-border rounded-lg">
                                    <option value="">Veredito...</option>
                                    @foreach($runAnswers as $answer)
                                        <option value="{{ $answer->id }}">{{ $answer->name }}</option>
                                    @endforeach
                                </select>
                                {{-- Issue #201: os requisitos de CCS exigem autenticacao
                                     separada A CADA veredito manual. Nao e o invasor
                                     remoto que isto detem: e a estacao da banca aberta
                                     numa sala com gente passando. --}}
                                <input type="password" name="password" required autocomplete="current-password"
                                       aria-label="Sua senha, para confirmar o veredito da submissão {{ $run->run_number }}"
                                       placeholder="Sua senha"
                                       class="text-sm px-2 py-1.5 w-32 bg-background border border-border rounded-lg">
                                <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-primary text-primary-foreground rounded hover:bg-primary-hover transition-colors">
                                    Confirmar
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-muted-foreground">Nenhuma submissao pendente</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Issue #138: only rendered when this contest turned the gate on.
         A judged run that has not been verified is invisible to its team,
         so it belongs in a queue of outstanding work, not in the archive. --}}
    @if($hasVerificationRequired && $awaitingVerification->isNotEmpty() || $contest?->verification_required)
    <div class="bg-card rounded-lg border border-warning/40 shadow-sm">
        <div class="p-6 border-b border-border">
            <h2 class="text-xl font-semibold text-foreground">Aguardando verificação</h2>
            <p class="text-sm text-muted-foreground">
                Este concurso exige verificação antes da publicação. Enquanto uma run estiver nesta lista,
                a equipe não vê o veredito e ele não conta no placar. Quem verifica não altera o veredito &mdash;
                se discordar, use o <a class="feature-link" href="{{ route('judge.rejudgings') }}">rejulgamento em lote</a>.
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Run</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Prova / Sede</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Equipe / Origem</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Problema</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Veredito</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Ação</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($awaitingVerification as $run)
                    <tr class="hover:bg-muted/50 transition-colors">
                        <td class="px-4 py-3 font-mono text-sm">#{{ $run->run_number }}</td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $run->contest->name ?? '-' }}</div>
                            <div class="text-xs text-muted-foreground">{{ $run->site->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $run->user->fullname ?? $run->user->username }}</div>
                            @if($run->user?->username)
                                <div class="text-xs font-mono text-muted-foreground">{{ $run->user->username }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $run->problem->short_name }} - {{ $run->problem->name }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs font-medium rounded {{ $run->answer?->is_accepted ? 'bg-success-soft text-success ' : 'bg-destructive-soft text-destructive ' }}">
                                {{ $run->answer->short_name ?? '-' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('judge.runs.verify', $run) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <label class="sr-only" for="verify-comment-{{ $run->id }}">Observação da verificação da run {{ $run->run_number }}</label>
                                <input id="verify-comment-{{ $run->id }}" type="text" name="verify_comment" maxlength="2000"
                                       placeholder="Observação (opcional)"
                                       class="text-sm px-2 py-1.5 bg-background border border-border rounded-lg">
                                <button type="submit" class="px-3 py-1.5 text-sm font-medium rounded-lg bg-primary text-primary-foreground hover:bg-primary-hover transition-colors">
                                    Liberar veredito
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-muted-foreground">Nenhuma run aguardando verificação</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="bg-card rounded-lg border border-border shadow-sm">
        <div class="p-6 border-b border-border">
            <h2 class="text-xl font-semibold text-foreground">Julgadas Recentemente</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Run</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Prova / Sede</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Equipe / Origem</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Problema</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Veredito</th>
                        @if($hasVerificationRequired)
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Verificação</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($judgedRuns as $run)
                    <tr class="hover:bg-muted/50 transition-colors">
                        <td class="px-4 py-3 font-mono text-sm">#{{ $run->run_number }}</td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $run->contest->name ?? '-' }}</div>
                            <div class="text-xs text-muted-foreground">{{ $run->site->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $run->user->fullname ?? $run->user->username }}</div>
                            @if($run->user?->username)
                                <div class="text-xs font-mono text-muted-foreground">{{ $run->user->username }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">{{ $run->problem->short_name }} - {{ $run->problem->name }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs font-medium rounded {{ $run->answer?->is_accepted ? 'bg-success-soft text-success ' : 'bg-destructive-soft text-destructive ' }}">
                                {{ $run->answer->short_name ?? '-' }}
                            </span>
                        </td>
                        @if($hasVerificationRequired)
                        <td class="px-4 py-3 text-sm">
                            @if($run->contest?->verification_required)
                                @if($run->isVerified())
                                    <form method="POST" action="{{ route('judge.runs.unverify', $run) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <span class="px-2 py-1 text-xs font-medium rounded bg-success-soft text-success">
                                            Liberado por {{ $run->verifier->fullname ?? $run->verifier->username ?? '—' }}
                                        </span>
                                        <button type="submit" class="px-2 py-1 text-xs font-medium rounded-lg border border-border hover:bg-muted transition-colors">
                                            Revogar
                                        </button>
                                    </form>
                                    @if($run->verify_comment)
                                        <p class="mt-1 text-xs text-muted-foreground">{{ $run->verify_comment }}</p>
                                    @endif
                                @else
                                    <span class="px-2 py-1 text-xs font-medium rounded bg-warning-soft text-warning">Oculto para a equipe</span>
                                @endif
                            @else
                                <span class="text-muted-foreground text-xs">-</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $hasVerificationRequired ? 6 : 5 }}" class="px-4 py-12 text-center text-muted-foreground">Nenhuma submissao julgada ainda</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
