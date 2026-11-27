@extends('layouts.app')

@section('title', 'S.O.S.')

@section('description', 'Chamados das equipes da sua sede.')

@section('content')
<div class="space-y-6">

    <div class="bg-card rounded-lg border border-border shadow-sm">
        <div class="p-6 border-b border-border">
            <div class="flex items-center gap-3">
                <h2 class="text-xl font-semibold text-foreground">S.O.S.</h2>
                @if($openCount > 0)
                    <span class="px-2 py-1 text-xs font-semibold rounded bg-destructive-soft text-destructive">
                        {{ $openCount }} {{ $openCount === 1 ? 'chamado aberto' : 'chamados abertos' }}
                    </span>
                @endif
            </div>
            <p class="text-sm text-muted-foreground mt-1">
                {{ $contest?->name ?? 'Todos os contests' }} &mdash; equipes pedindo alguém na mesa
                (máquina, energia, saúde). Dúvida sobre enunciado não aparece aqui: aquilo é clarificação e vai para a banca.
            </p>
        </div>

        <form method="GET" action="{{ route('staff.sos') }}" class="p-6 border-b border-border grid gap-4 md:grid-cols-5 items-end">
            @if($canSwitchContest)
            <div>
                <label for="sos-contest" class="block text-sm font-medium text-foreground mb-1">Prova / Contest</label>
                <select id="sos-contest" name="contest_id" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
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
                <label for="sos-site" class="block text-sm font-medium text-foreground mb-1">Sede</label>
                <select id="sos-site" name="site_id" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todas</option>
                    @foreach($sites as $siteOption)
                        <option value="{{ $siteOption->id }}" @selected($filters['site_id'] === (string) $siteOption->id)>{{ $siteOption->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div>
                <label for="sos-status" class="block text-sm font-medium text-foreground mb-1">Situação</label>
                <select id="sos-status" name="status" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todos</option>
                    <option value="unresolved" @selected($filters['status'] === 'unresolved')>Pendentes (Aberto / Em atendimento)</option>
                    <option value="open" @selected($filters['status'] === 'open')>Abertos</option>
                    <option value="acknowledged" @selected($filters['status'] === 'acknowledged')>Em atendimento</option>
                    <option value="resolved" @selected($filters['status'] === 'resolved')>Resolvidos</option>
                </select>
            </div>

            <div class="{{ $canSwitchContest && $canSwitchSite ? 'md:col-span-2' : 'md:col-span-3' }}">
                <label for="sos-q" class="block text-sm font-medium text-foreground mb-1">Buscar</label>
                <div class="flex gap-2">
                    <input id="sos-q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="120"
                           placeholder="Equipe, escola, login, observação ou prova…"
                           class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <button type="submit" class="px-4 py-2 bg-primary text-primary-foreground text-sm font-medium rounded-lg hover:bg-primary-hover transition-colors whitespace-nowrap">
                        Filtrar
                    </button>
                    @if(array_filter($filters))
                        <a href="{{ route('staff.sos') }}" class="px-3 py-2 bg-muted text-foreground text-sm font-medium rounded-lg hover:bg-accent transition-colors whitespace-nowrap">
                            Limpar
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if(session('success'))
            <div class="mx-6 mt-6 p-4 rounded-lg bg-success-soft text-success text-sm" role="status">{{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="mx-6 mt-6 p-4 rounded-lg bg-destructive-soft text-destructive text-sm" role="alert">{{ session('error') }}</div>
        @endif

        <div class="overflow-x-auto">
            <table id="staff-sos-table" class="w-full">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider"># / Hora</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Prova / Sede</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Equipe / Origem</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Observacao</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Atendido por</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Acao</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($calls as $call)
                    <tr class="hover:bg-muted/50 transition-colors">
                        <td class="px-4 py-3 text-sm whitespace-nowrap">
                            <div class="font-mono font-semibold text-foreground">#{{ $call->id }}</div>
                            <div class="text-xs text-muted-foreground">{{ $call->created_at?->format('d/m H:i') }}</div>
                            @if($call->contest_time !== null)
                                <div class="text-xs font-mono text-muted-foreground">{{ $call->contest_time }} min</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $call->contest->name ?? '-' }}</div>
                            <div class="text-xs text-muted-foreground">{{ $call->site->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $call->user->fullname ?? $call->user->username ?? '-' }}</div>
                            @if($call->user?->username)
                                <div class="text-xs font-mono text-muted-foreground">{{ $call->user->username }}</div>
                            @endif
                            @if($call->user?->description)
                                <div class="text-xs text-muted-foreground mt-0.5 max-w-xs break-words">{{ $call->user->description }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm max-w-xs break-words">
                            {{-- Team-authored free text. Blade escapes it; it
                                 is never rendered raw and never reaches the
                                 audit log (issue #139). --}}
                            {{ $call->note ?: '-' }}
                        </td>
                        <td class="px-4 py-3">
                            @if($call->isResolved())
                                <span class="px-2 py-1 text-xs font-medium bg-success-soft text-success rounded">Resolvido</span>
                            @elseif($call->isAcknowledged())
                                <span class="px-2 py-1 text-xs font-medium bg-warning-soft text-warning rounded">Em atendimento</span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium bg-destructive-soft text-destructive rounded">Aberto</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">
                            {{ $call->resolvedBy->fullname ?? $call->resolvedBy->username
                                ?? $call->acknowledgedBy->fullname ?? $call->acknowledgedBy->username ?? '-' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                @if($call->isOpen())
                                <form action="{{ route('staff.sos.acknowledge', $call) }}" method="POST">
                                    @csrf
                                    @foreach($filters as $fk => $fv)
                                        @if($fv !== '')<input type="hidden" name="{{ $fk }}" value="{{ $fv }}">@endif
                                    @endforeach
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-muted text-foreground rounded hover:bg-accent transition-colors">
                                        Estou indo<span class="sr-only"> atender o chamado #{{ $call->id }}</span>
                                    </button>
                                </form>
                                @endif
                                @unless($call->isResolved())
                                <form action="{{ route('staff.sos.resolve', $call) }}" method="POST">
                                    @csrf
                                    @foreach($filters as $fk => $fv)
                                        @if($fv !== '')<input type="hidden" name="{{ $fk }}" value="{{ $fv }}">@endif
                                    @endforeach
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-primary text-primary-foreground rounded hover:bg-primary-hover transition-colors">
                                        Resolvido<span class="sr-only"> — encerrar o chamado #{{ $call->id }}</span>
                                    </button>
                                </form>
                                @else
                                <span class="text-muted-foreground text-sm">-</span>
                                @endunless
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center text-muted-foreground">Nenhum chamado por enquanto</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
