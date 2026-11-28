@extends('layouts.app')

@section('title', 'Tarefas')

@section('description', 'Organize as entregas, impressões e solicitações dos participantes.')

@section('content')

{{-- Issue #143: balloon colour is per task and dynamic, and a style=""
     attribute cannot carry a CSP nonce. One nonced block with a rule per
     task replaces them, which is what lets style-src drop 'unsafe-inline'.
     The hex is validated here rather than trusted into a stylesheet. --}}
@if($tasks->isNotEmpty())
<style nonce="{{ $cspNonce ?? '' }}">
@foreach($tasks as $task)
@if(preg_match('/^#[0-9a-fA-F]{6}$/', $task->color_hex ?? ''))
.balloon-swatch-{{ $task->id }}{background-color:{{ $task->color_hex }}}
@endif
@endforeach
</style>
@endif
<div class="space-y-6">

    <div class="bg-card rounded-lg border border-border shadow-sm">
        <div class="p-6 border-b border-border">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xl font-semibold text-foreground">Tarefas</h2>
                @if(!empty($staffLab))
                    <span class="px-3 py-1 rounded-lg bg-primary-soft text-primary font-mono text-xs font-semibold">
                        Lab {{ $staffLab->lab_number }} &mdash; {{ $staffLab->name }}
                    </span>
                @endif
            </div>
            <p class="text-sm text-muted-foreground mt-1">{{ $contest?->name ?? 'Todos os contests' }} &mdash; entrega de balões, impressão e outras tarefas de staff</p>
        </div>

        @if(!empty($missingLabAssignment))
            <div role="alert" class="m-6 p-4 rounded-lg border border-warning/40 bg-warning-soft text-warning text-sm">
                Sua conta de staff ainda não está vinculada a nenhum laboratório (Lab 1, 2 ou 3). Solicite ao administrador para vincular você no Mapa de Labs.
            </div>
        @endif

        <form method="GET" action="{{ route('staff.tasks') }}" class="p-6 border-b border-border grid gap-4 md:grid-cols-6 items-end">
            @if($canSwitchContest)
            <div>
                <label for="tasks-contest" class="block text-sm font-medium text-foreground mb-1">Prova / Contest</label>
                <select id="tasks-contest" name="contest_id" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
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
                <label for="tasks-site" class="block text-sm font-medium text-foreground mb-1">Sede</label>
                <select id="tasks-site" name="site_id" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todas</option>
                    @foreach($sites as $siteOption)
                        <option value="{{ $siteOption->id }}" @selected($filters['site_id'] === (string) $siteOption->id)>{{ $siteOption->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            @if(!empty($isAdmin))
            <div>
                <label for="tasks-lab" class="block text-sm font-medium text-foreground mb-1">Lab</label>
                <select id="tasks-lab" name="lab_number" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todos</option>
                    @foreach([1, 2, 3] as $num)
                        <option value="{{ $num }}" @selected(($filters['lab_number'] ?? '') === (string) $num)>Lab {{ $num }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div>
                <label for="tasks-status" class="block text-sm font-medium text-foreground mb-1">Situação</label>
                <select id="tasks-status" name="status" class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <option value="">Todas</option>
                    <option value="pending" @selected($filters['status'] === 'pending')>Pendente</option>
                    <option value="processing" @selected($filters['status'] === 'processing')>Em andamento</option>
                    <option value="done" @selected($filters['status'] === 'done')>Concluída</option>
                </select>
            </div>

            <div class="{{ $canSwitchContest && $canSwitchSite ? 'md:col-span-2' : 'md:col-span-3' }}">
                <label for="tasks-q" class="block text-sm font-medium text-foreground mb-1">Buscar</label>
                <div class="flex gap-2">
                    <input id="tasks-q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="120"
                           placeholder="Equipe, escola, descrição ou prova…"
                           class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                    <button type="submit" class="px-4 py-2 bg-primary text-primary-foreground text-sm font-medium rounded-lg hover:bg-primary-hover transition-colors whitespace-nowrap">
                        Filtrar
                    </button>
                    @if(array_filter($filters))
                        <a href="{{ route('staff.tasks') }}" class="px-3 py-2 bg-muted text-foreground text-sm font-medium rounded-lg hover:bg-accent transition-colors whitespace-nowrap">
                            Limpar
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table id="staff-tasks-table" class="w-full">
                <thead class="bg-muted/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">#</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Prova / Sede</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Lab / PC</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Descricao</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Equipe / Origem</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Concluida por</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-muted-foreground uppercase tracking-wider">Acao</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($tasks as $task)
                    <tr class="hover:bg-muted/50 transition-colors">
                        <td class="px-4 py-3 font-mono text-sm">
                            <span class="font-mono font-semibold text-foreground">#{{ $task->task_number }}</span>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $task->contest->name ?? '-' }}</div>
                            <div class="text-xs text-muted-foreground">{{ $task->site->name ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-sm whitespace-nowrap">
                            @if($task->lab)
                                <span class="px-2 py-1 rounded bg-primary-soft text-primary font-mono text-xs font-semibold">
                                    Lab {{ $task->lab->lab_number }}
                                    @if($task->pc_number !== null)
                                        &middot; PC {{ str_pad((string) $task->pc_number, 2, '0', STR_PAD_LEFT) }}
                                    @else
                                        &middot; Sem PC
                                    @endif
                                </span>
                            @else
                                <span class="text-xs text-muted-foreground">Sem lab</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            @if($task->color_hex)
                                {{-- Issue #87: the colour is what the staff member
                                     actually looks for when picking the balloon up. --}}
                                <span class="inline-block w-3 h-3 rounded-full align-middle mr-2 border border-border balloon-swatch-{{ $task->id }}"
                                      title="{{ $task->color_name }}"
                                      aria-hidden="true"></span>
                            @endif
                            {{ $task->description }}
                            @if($task->file_path)
                                {{-- Issue #94: the file the team wants printed. --}}
                                <a href="{{ route('staff.tasks.file', $task) }}" class="ml-2 text-primary hover:underline text-xs">
                                    Baixar arquivo<span class="sr-only"> da tarefa #{{ $task->task_number }}</span>
                                </a>
                            @endif
                            @if($task->color_name)
                                <span class="sr-only">Cor do balao: {{ $task->color_name }}.</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-foreground">{{ $task->user->fullname ?? $task->user->username ?? '-' }}</div>
                            @if($task->user?->username)
                                <div class="text-xs font-mono text-muted-foreground">{{ $task->user->username }}</div>
                            @endif
                            @if($task->user?->description)
                                <div class="text-xs text-muted-foreground mt-0.5 max-w-xs break-words">{{ $task->user->description }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($task->isDone())
                                <span class="px-2 py-1 text-xs font-medium bg-success-soft text-success rounded">Concluida</span>
                            @elseif($task->status === 'processing')
                                <span class="px-2 py-1 text-xs font-medium bg-warning-soft text-warning rounded">Em andamento</span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium bg-muted text-muted-foreground rounded">Pendente</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-muted-foreground">{{ $task->staff->fullname ?? $task->staff->username ?? '-' }}</td>
                        <td class="px-4 py-3">
                            @unless($task->isDone())
                            <form action="{{ route('staff.tasks.complete', $task) }}" method="POST">
                                @csrf
                                @foreach($filters as $fk => $fv)
                                    @if($fv !== '')<input type="hidden" name="{{ $fk }}" value="{{ $fv }}">@endif
                                @endforeach
                                <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-primary text-primary-foreground rounded hover:bg-primary-hover transition-colors">
                                    Marcar concluida
                                </button>
                            </form>
                            @else
                            <span class="text-muted-foreground text-sm">-</span>
                            @endunless
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-muted-foreground">Nenhuma tarefa cadastrada</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
