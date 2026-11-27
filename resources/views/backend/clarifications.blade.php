@extends('layouts.app')

@section('title', 'Gerenciar clarificações')

@section('description', 'Responda às dúvidas dos times com clareza e agilidade.')

@section('content')
<div class="space-y-6">
    <div class="bg-card rounded-lg border border-border shadow-sm">
        <div class="p-6 border-b border-border">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold text-foreground">Perguntas dos participantes</h2>
                    <p class="text-sm text-muted-foreground mt-1">
                        {{ $contest?->name ?? 'Todos os contests' }} &mdash; responda às dúvidas dos participantes
                    </p>
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('backend.clarifications') }}" class="p-6 border-b border-border grid gap-4 md:grid-cols-5 items-end">
            <div>
                <label for="clarif-contest" class="block text-sm font-medium text-foreground mb-1">Prova / Contest</label>
                <select id="clarif-contest" name="contest_id" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todos</option>
                    @foreach($contests as $option)
                        <option value="{{ $option->id }}" @selected($filters['contest_id'] === (string) $option->id)>
                            {{ $option->name }}{{ $option->is_active ? ' (Ativo)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="clarif-site" class="block text-sm font-medium text-foreground mb-1">Sede</label>
                <select id="clarif-site" name="site_id" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todas</option>
                    @foreach($sites as $siteOption)
                        <option value="{{ $siteOption->id }}" @selected($filters['site_id'] === (string) $siteOption->id)>{{ $siteOption->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="clarif-status" class="block text-sm font-medium text-foreground mb-1">Situação</label>
                <select id="clarif-status" name="status" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todas</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Pendentes</option>
                    <option value="answered" @selected($filters['status'] === 'answered')>Respondidas</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="clarif-q" class="block text-sm font-medium text-foreground mb-1">Buscar</label>
                <div class="flex gap-2">
                    <input id="clarif-q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="120"
                           placeholder="Equipe, escola, pergunta, problema ou prova…"
                           class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <button type="submit" class="px-4 py-2 bg-primary text-primary-foreground text-sm font-medium rounded-lg hover:bg-primary-hover transition-colors whitespace-nowrap">
                        Filtrar
                    </button>
                    @if(array_filter($filters))
                        <a href="{{ route('backend.clarifications') }}" class="px-3 py-2 bg-muted text-foreground text-sm font-medium rounded-lg hover:bg-accent transition-colors whitespace-nowrap">
                            Limpar
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if(session('success'))
            <div class="mx-6 mt-6 p-4 rounded-lg bg-success-soft text-success text-sm" role="status">{{ session('success') }}</div>
        @endif

        <div id="admin-clarifications" class="p-6 space-y-4">
            @forelse ($clarifications as $clarification)
            <div data-status="{{ $clarification->answered ? 'answered' : 'pending' }}" class="border border-border rounded-lg p-5 {{ !$clarification->answered ? 'bg-warning-soft border-warning/25 ' : 'bg-card' }}">
                <div class="flex flex-col lg:flex-row gap-4">
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="font-semibold text-foreground">{{ $clarification->team_name ?? 'Time #' . $clarification->user_id }}</span>
                            @if($clarification->user?->username)
                                <span class="text-xs font-mono text-muted-foreground">{{ $clarification->user->username }}</span>
                            @endif
                            @if($clarification->contest)
                                <span class="px-2 py-1 text-xs font-medium bg-muted text-foreground rounded">{{ $clarification->contest->name }}</span>
                            @endif
                            @if($clarification->site)
                                <span class="px-2 py-1 text-xs font-medium bg-muted text-muted-foreground rounded">{{ $clarification->site->name }}</span>
                            @endif
                            @if($clarification->problem_label)
                                <span class="px-2 py-1 text-xs font-medium bg-primary-soft text-primary rounded">{{ $clarification->problem_label }}</span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium bg-muted text-muted-foreground rounded">Geral</span>
                            @endif
                            <span class="text-sm text-muted-foreground ml-auto">{{ $clarification->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        @if($clarification->user?->description)
                            <p class="text-xs text-muted-foreground mb-3">{{ $clarification->user->description }}</p>
                        @else
                            <div class="mb-3"></div>
                        @endif

                        <div class="bg-muted/50 rounded-lg p-4 mb-4">
                            <p class="text-sm font-medium text-muted-foreground mb-1">Pergunta:</p>
                            <p class="text-foreground">{{ $clarification->question }}</p>
                        </div>

                        @if($clarification->answered)
                            <div class="bg-success-soft rounded-lg p-4 border border-success/25">
                                <p class="text-sm font-medium text-success mb-1">Resposta:</p>
                                <p class="text-success">{{ $clarification->answer }}</p>
                            </div>
                        @else
                            <form action="/backend/clarifications/{{ $clarification->id }}/answer" method="POST">
                                @csrf
                                @foreach($filters as $fk => $fv)
                                    @if($fv !== '')<input type="hidden" name="{{ $fk }}" value="{{ $fv }}">@endif
                                @endforeach
                                <div class="mb-3">
                                    <label for="answer-{{ $clarification->id }}" class="block text-sm font-medium mb-2">Sua resposta</label>
                                    <textarea id="answer-{{ $clarification->id }}" name="answer" rows="3" required
                                        class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground placeholder-muted-foreground focus:ring-2 focus:ring-primary focus:border-transparent resize-none"
                                        placeholder="Digite sua resposta…"></textarea>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-success text-success-foreground rounded-lg hover:bg-success-hover transition-colors">
                                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Responder
                                    </button>
                                    <button type="button" data-canned-answer="Sem comentários."
                                        class="px-4 py-2 bg-muted text-foreground rounded-lg hover:bg-accent transition-colors">
                                        Sem comentários
                                    </button>
                                    <button type="button" data-canned-answer="Leia o enunciado com atenção."
                                        class="px-4 py-2 bg-muted text-foreground rounded-lg hover:bg-accent transition-colors">
                                        Leia o enunciado
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>

                    <div class="flex lg:flex-col items-center justify-center lg:w-32">
                        @if($clarification->answered)
                            <span class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium bg-success-soft text-success rounded-lg">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                Respondida
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium bg-warning-soft text-warning rounded-lg">
                                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Pendente
                            </span>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="text-center py-12">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-muted-foreground/50 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <p class="text-muted-foreground">Nenhuma clarificacao recebida</p>
            </div>
            @endforelse
            <p data-filter-empty hidden class="text-center text-muted-foreground py-8">Nenhuma pergunta nesta situação. Selecione Todas para rever a lista.</p>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-card rounded-lg border border-border shadow-sm p-6 text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 bg-info-soft rounded-lg mb-3">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-info" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
            </div>
            <p class="text-sm text-muted-foreground">Total de Perguntas</p>
            <p class="text-3xl font-bold text-foreground mt-1">{{ $clarifications->count() }}</p>
        </div>
        <div class="bg-card rounded-lg border border-border shadow-sm p-6 text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 bg-warning-soft rounded-lg mb-3">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-warning" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <p class="text-sm text-muted-foreground">Pendentes</p>
            <p class="text-3xl font-bold text-warning mt-1">{{ $clarifications->where('answered', false)->count() }}</p>
        </div>
        <div class="bg-card rounded-lg border border-border shadow-sm p-6 text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 bg-success-soft rounded-lg mb-3">
                <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-success" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <p class="text-sm text-muted-foreground">Respondidas</p>
            <p class="text-3xl font-bold text-success mt-1">{{ $clarifications->where('answered', true)->count() }}</p>
        </div>
    </div>
</div>
@endsection
