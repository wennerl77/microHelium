@extends('layouts.app')

@section('title', 'Agendar prova')

@section('description', 'Escolha o template, o horário de início, as escolas e os times participantes.')

@section('content')
<div class="space-y-6">
    <form id="templateSelectForm" method="GET" action="{{ route('backend.exams.create') }}" class="bg-card rounded-lg border border-border shadow-sm p-4 flex flex-wrap items-end gap-3">
        <label class="text-sm font-medium flex-1 min-w-[280px]">
            Template de prova
            <select id="templateSelect" name="template_id" class="mt-1 block w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm">
                <option value="">Selecione um template…</option>
                @foreach($templates as $t)
                    <option value="{{ $t->id }}" @selected($template?->id === $t->id)>{{ $t->code }} — {{ $t->name }} ({{ $t->duration }} min)</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="button-primary">Continuar</button>
    </form>

    @if($template)
    <div class="bg-card rounded-lg border border-border shadow-sm p-6 space-y-6">
        <div class="p-4 rounded-lg bg-muted/60 border border-border/60 flex items-center justify-between gap-4 flex-wrap">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-primary text-primary-foreground">{{ $template->code }}</span>
                    <h3 class="text-lg font-bold text-foreground">{{ $template->name }}</h3>
                </div>
                <p class="text-xs text-muted-foreground mt-1">
                    Duração: <strong>{{ $template->duration }} min</strong> ·
                    Penalidade: <strong>{{ $template->penalty }} min</strong> ·
                    Congela <strong>{{ $template->freeze_minutes }} min</strong> antes do fim ·
                    Questões: <strong>{{ $template->problems->count() }}</strong>
                </p>
            </div>
            <a href="{{ route('backend.exams.create') }}" class="button-secondary text-xs">Trocar template</a>
        </div>

        <form method="POST" action="{{ route('backend.exams.store') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="template_id" value="{{ $template->id }}">

            @if($errors->any())
                <div class="p-3 rounded bg-destructive-soft text-destructive text-sm font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label class="block text-sm font-medium text-foreground mb-1">Data e Horário de Início</label>
                <div class="flex flex-wrap sm:flex-nowrap gap-3 max-w-md">
                    <div class="w-full sm:w-1/2">
                        <label for="start_date_display" class="block text-xs text-muted-foreground mb-1">Data de início</label>
                        @include('partials.date-input', [
                            'name' => 'start_date',
                            'id' => 'start_date',
                            'displayId' => 'start_date_display',
                            'value' => old('start_date', now()->format('Y-m-d')),
                            'required' => true,
                        ])
                    </div>
                    <div class="w-full sm:w-1/2">
                        <label for="start_time_hour" class="block text-xs text-muted-foreground mb-1">Horário de início</label>
                        @include('partials.time-input', [
                            'name' => 'start_time',
                            'id' => 'start_time',
                            'hourId' => 'start_time_hour',
                            'value' => old('start_time'),
                            'required' => true,
                        ])
                    </div>
                </div>
                <p class="text-xs text-muted-foreground mt-1.5">
                    Horário do servidor: <strong>{{ now()->format('H:i') }}</strong> ({{ config('app.timezone') }}). Os computadores das bancadas sincronizam com o início definido aqui.
                </p>
            </div>

            <div class="max-w-md">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="duration" class="block text-sm font-medium text-foreground mb-1">Duração (minutos)</label>
                        <input
                            id="duration"
                            type="number"
                            name="duration"
                            min="1"
                            max="10080"
                            required
                            value="{{ old('duration', $template->duration) }}"
                            class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm tabular-nums focus:ring-2 focus:ring-primary focus:border-transparent"
                        >
                    </div>
                    <div>
                        <label for="freeze_minutes" class="block text-sm font-medium text-foreground mb-1">Congelar placar (min antes do fim)</label>
                        <input
                            id="freeze_minutes"
                            type="number"
                            name="freeze_minutes"
                            min="0"
                            max="10080"
                            required
                            value="{{ old('freeze_minutes', $template->freeze_minutes) }}"
                            class="w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm tabular-nums focus:ring-2 focus:ring-primary focus:border-transparent"
                        >
                    </div>
                </div>
                <p class="text-xs text-muted-foreground mt-1.5">
                    Valores pré-preenchidos a partir do template ({{ $template->duration }} min de duração, {{ $template->freeze_minutes }} min de congelamento). Altere para personalizar apenas esta prova; use <strong>0</strong> no congelamento para não congelar o placar.
                </p>
            </div>

            <fieldset class="space-y-3">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <legend class="text-sm font-medium text-foreground">Escolas participantes</legend>
                    @if($schools->isNotEmpty())
                    <div class="flex items-center gap-3 text-xs">
                        <button type="button" id="selectAllSchools" class="text-primary hover:underline">Selecionar todas</button>
                        <span class="text-muted-foreground">·</span>
                        <button type="button" id="deselectAllSchools" class="text-muted-foreground hover:underline">Desmarcar todas</button>
                    </div>
                    @endif
                </div>

                <div class="grid gap-2 sm:grid-cols-2">
                    @forelse($schools as $school)
                    @php
                        $counts = $preview[$school->id] ?? ['total' => 0, 'fresh' => 0];
                        $teamCount = $counts['total'];
                        $freshCount = $counts['fresh'];
                    @endphp
                    <label class="flex items-start gap-3 p-3 rounded-lg border border-border bg-background/50 hover:bg-muted/40 transition-colors cursor-pointer {{ $teamCount === 0 ? 'opacity-60' : '' }}">
                        <input type="checkbox" name="school_ids[]" value="{{ $school->id }}" class="school-checkbox mt-0.5 rounded border-border" @checked(in_array($school->id, old('school_ids', [])))>
                        <div class="text-sm">
                            <span class="font-medium text-foreground">{{ $school->name }}</span>
                            @if($school->city)
                                <span class="text-xs text-muted-foreground">({{ $school->city }})</span>
                            @endif
                            <div class="text-xs text-muted-foreground mt-0.5">
                                {{ $teamCount }} time(s) elegíveis {{ $template->code }}
                                @if($teamCount > 0)
                                    · {{ $freshCount }} nunca fizeram
                                @endif
                            </div>
                        </div>
                    </label>
                    @empty
                    <div class="col-span-full py-4 text-center text-sm text-muted-foreground">
                        Nenhuma escola cadastrada. <a class="text-primary hover:underline font-medium" href="{{ route('backend.schools') }}">Cadastrar escolas</a>
                    </div>
                    @endforelse
                </div>
            </fieldset>

            @if($candidates->isNotEmpty())
            <fieldset id="teamsSection" class="space-y-3 pt-2 border-t border-border">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <legend class="text-sm font-medium text-foreground">Times participantes ({{ $template->code }})</legend>
                    <div class="flex items-center gap-3 text-xs">
                        <button type="button" id="selectVisibleTeams" class="text-primary hover:underline">Selecionar visíveis</button>
                        <span class="text-muted-foreground">·</span>
                        <button type="button" id="clearVisibleTeams" class="text-muted-foreground hover:underline">Limpar</button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex rounded-lg border border-border overflow-hidden text-xs">
                        <button type="button" data-filter="all" class="team-filter-btn px-3 py-1.5 bg-primary text-primary-foreground font-medium">Todos</button>
                        <button type="button" data-filter="fresh" class="team-filter-btn px-3 py-1.5 bg-background text-foreground hover:bg-muted">Nunca fizeram prova</button>
                        <button type="button" data-filter="retake" class="team-filter-btn px-3 py-1.5 bg-background text-foreground hover:bg-muted">Já fizeram (refazer)</button>
                    </div>

                    <input type="search" id="teamSearch" placeholder="Buscar por nome do time…" class="px-3 py-1.5 bg-background border border-border rounded-lg text-foreground text-xs w-full sm:w-64">
                </div>

                <p id="noSchoolSelectedHint" class="text-xs text-muted-foreground py-2">
                    Selecione ao menos uma escola acima para listar e escolher os times.
                </p>

                <div id="teamsList" class="grid gap-2 sm:grid-cols-2">
                    @php
                        $oldTeamIds = old('team_ids');
                        $templatePhase = $template->effectivePhase();
                    @endphp
                    @foreach($candidates as $team)
                    @php
                        $phaseParticipations = $team->participations->where('phase', $templatePhase);
                        $lastParticipation = $phaseParticipations->sortByDesc('created_at')->first();
                        $hasHistory = $lastParticipation !== null;
                        $isChecked = is_array($oldTeamIds)
                            ? in_array($team->id, $oldTeamIds)
                            : ! $hasHistory;
                    @endphp
                    <label
                        class="team-item flex items-start gap-3 p-3 rounded-lg border border-border bg-background/50 hover:bg-muted/40 transition-colors cursor-pointer"
                        data-school-id="{{ $team->school_id }}"
                        data-team-name="{{ mb_strtolower($team->name) }}"
                        data-has-history="{{ $hasHistory ? '1' : '0' }}"
                    >
                        <input
                            type="checkbox"
                            name="team_ids[]"
                            value="{{ $team->id }}"
                            class="team-checkbox mt-0.5 rounded border-border"
                            data-default-checked="{{ ! $hasHistory ? '1' : '0' }}"
                            @checked($isChecked)
                        >
                        <div class="text-sm min-w-0 flex-1">
                            <div class="font-medium text-foreground truncate">
                                {{ $team->name }}
                                @if($template->isLevelAgnostic())
                                    <span class="ml-1 text-[11px] font-semibold px-1.5 py-0.5 rounded bg-muted text-muted-foreground">N{{ $team->level }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-muted-foreground">{{ $team->school->name }}</div>
                            @if($hasHistory)
                                <div class="mt-1 inline-block text-[11px] px-2 py-0.5 rounded bg-amber-500/15 text-amber-700 dark:text-amber-300">
                                    já fez: {{ $lastParticipation->contest?->name ?? 'Prova anterior' }} em {{ $lastParticipation->created_at?->format('d/m/Y') }}
                                </div>
                            @endif
                        </div>
                    </label>
                    @endforeach
                </div>
            </fieldset>
            @endif

            <div class="pt-2 flex items-center gap-3">
                <button class="button-primary" type="submit">Agendar Prova</button>
                <a href="{{ route('backend.exams') }}" class="button-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    @endif
</div>

<script @cspNonce>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('templateSelect');
    const form = document.getElementById('templateSelectForm');
    if (select && form) {
        select.addEventListener('change', function () {
            if (select.value) {
                form.submit();
            }
        });
    }

    const selectAllBtn = document.getElementById('selectAllSchools');
    const deselectAllBtn = document.getElementById('deselectAllSchools');
    const schoolCheckboxes = document.querySelectorAll('.school-checkbox');
    const teamItems = document.querySelectorAll('.team-item');
    const filterBtns = document.querySelectorAll('.team-filter-btn');
    const searchInput = document.getElementById('teamSearch');
    const selectVisibleBtn = document.getElementById('selectVisibleTeams');
    const clearVisibleBtn = document.getElementById('clearVisibleTeams');
    const noSchoolHint = document.getElementById('noSchoolSelectedHint');

    let activeFilter = 'all';

    function selectedSchoolIds() {
        const ids = new Set();
        schoolCheckboxes.forEach(function (cb) {
            if (cb.checked) {
                ids.add(cb.value);
            }
        });
        return ids;
    }

    function refreshTeams(schoolChanged) {
        const schools = selectedSchoolIds();
        if (noSchoolHint) {
            noSchoolHint.style.display = schools.size === 0 ? '' : 'none';
        }

        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();

        teamItems.forEach(function (item) {
            const schoolId = item.getAttribute('data-school-id');
            const teamName = item.getAttribute('data-team-name') || '';
            const hasHistory = item.getAttribute('data-has-history') === '1';
            const cb = item.querySelector('.team-checkbox');

            const inSelectedSchool = schools.has(schoolId);

            if (!inSelectedSchool) {
                item.style.display = 'none';
                if (cb) {
                    cb.checked = false;
                }
                return;
            }

            if (schoolChanged && cb && !cb.checked && cb.getAttribute('data-default-checked') === '1') {
                cb.checked = true;
            }

            const matchesFilter =
                activeFilter === 'all' ||
                (activeFilter === 'fresh' && !hasHistory) ||
                (activeFilter === 'retake' && hasHistory);

            const matchesSearch = !query || teamName.includes(query);

            item.style.display = (matchesFilter && matchesSearch) ? '' : 'none';
        });
    }

    schoolCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', function () {
            refreshTeams(cb.checked);
        });
    });

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            schoolCheckboxes.forEach(function (cb) { cb.checked = true; });
            refreshTeams(true);
        });
    }
    if (deselectAllBtn) {
        deselectAllBtn.addEventListener('click', function () {
            schoolCheckboxes.forEach(function (cb) { cb.checked = false; });
            refreshTeams(false);
        });
    }

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeFilter = btn.getAttribute('data-filter') || 'all';
            filterBtns.forEach(function (b) {
                const active = b === btn;
                b.classList.toggle('bg-primary', active);
                b.classList.toggle('text-primary-foreground', active);
                b.classList.toggle('bg-background', !active);
                b.classList.toggle('text-foreground', !active);
            });
            refreshTeams(false);
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            refreshTeams(false);
        });
    }

    if (selectVisibleBtn) {
        selectVisibleBtn.addEventListener('click', function () {
            teamItems.forEach(function (item) {
                if (item.style.display !== 'none') {
                    const cb = item.querySelector('.team-checkbox');
                    if (cb) { cb.checked = true; }
                }
            });
        });
    }

    if (clearVisibleBtn) {
        clearVisibleBtn.addEventListener('click', function () {
            teamItems.forEach(function (item) {
                if (item.style.display !== 'none') {
                    const cb = item.querySelector('.team-checkbox');
                    if (cb) { cb.checked = false; }
                }
            });
        });
    }

    refreshTeams(false);
});
</script>
@endsection
