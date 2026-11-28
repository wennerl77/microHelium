@extends('layouts.app')

@section('title', __('Placar'))

@section('description', __('Acompanhe a classificação e os problemas resolvidos pelos times.'))

@section('content')
@php
    $entriesCollection = collect($entries ?? []);
    $totalTeams = $entriesCollection->count();
    $currentUserId = $currentUserId ?? auth()->id();
    $currentUserInScoreboard = $currentUserInScoreboard ?? (
        $currentUserId !== null
        && $entriesCollection->contains(fn ($entry) => (int) ($entry['user_id'] ?? ($entry['user']->user_id ?? 0)) === (int) $currentUserId)
    );

    if (! isset($summary) || ! is_array($summary)) {
        $resolvedStatus = 'none';
        if ($contest && $contest->is_active) {
            if ($frozen ?? false) {
                $resolvedStatus = 'frozen';
            } elseif ($contest->isFinalized()) {
                $resolvedStatus = 'ended';
            } elseif (! $contest->hasStarted()) {
                $resolvedStatus = 'upcoming';
            } else {
                $resolvedStatus = 'live';
            }
        }

        $summary = [
            'contest_status' => $resolvedStatus,
            'total_teams' => $totalTeams,
            'total_problems' => $problems->count(),
            'total_balloons' => (int) $entriesCollection->sum(fn ($entry) => (int) ($entry['problems_solved'] ?? 0)),
        ];
    }

    $summary = array_merge([
        'contest_status' => 'none',
        'total_teams' => $totalTeams,
        'total_problems' => $problems->count(),
        'total_balloons' => (int) $entriesCollection->sum(fn ($entry) => (int) ($entry['problems_solved'] ?? 0)),
    ], $summary);

    $computedProblemStats = [];
    foreach ($problems as $problem) {
        $providedStat = isset($problemStats) ? ($problemStats[$problem->id] ?? null) : null;
        if (is_array($providedStat)) {
            $solvedCount = (int) ($providedStat['solved_count'] ?? 0);
            $attemptedCount = (int) ($providedStat['attempted_count'] ?? 0);
            $solveRate = (float) ($providedStat['solve_rate'] ?? ($attemptedCount > 0 ? round(($solvedCount / $attemptedCount) * 100, 1) : 0.0));
        } else {
            $solvedCount = 0;
            $attemptedCount = 0;
            foreach ($entriesCollection as $entry) {
                $ps = $entry['problems']->get($problem->id);
                if (! $ps) {
                    continue;
                }
                if ($ps['is_solved'] ?? false) {
                    $solvedCount++;
                    $attemptedCount++;
                } elseif (($ps['attempts'] ?? 0) > 0 || ($ps['pending'] ?? 0) > 0) {
                    $attemptedCount++;
                }
            }
            $solveRate = $attemptedCount > 0 ? round(($solvedCount / $attemptedCount) * 100, 1) : 0.0;
        }

        $computedProblemStats[$problem->id] = [
            'solved_count' => $solvedCount,
            'attempted_count' => $attemptedCount,
            'solve_rate' => max(0.0, min(100.0, $solveRate)),
        ];
    }

    $statusLabels = [
        'live' => __('Ao vivo'),
        'frozen' => __('Placar congelado'),
        'upcoming' => __('Em breve'),
        'ended' => __('Competição encerrada'),
        'none' => __('Sem competição ativa'),
    ];
    $contestStatus = $summary['contest_status'];
    $statusText = $statusLabels[$contestStatus] ?? $statusLabels['none'];

    $podiumEntries = $entriesCollection
        ->filter(fn ($entry) => (int) ($entry['problems_solved'] ?? 0) > 0)
        ->take(3)
        ->values();
@endphp

{{-- CSP: bloco único com nonce para cores dinâmicas dos balões e barras de taxa por problema. --}}
@if($problems->isNotEmpty())
<style nonce="{{ $cspNonce ?? '' }}">
@foreach($problems as $problem)
@php
    $colorInfo = isset($balloonColors) && is_array($balloonColors) ? ($balloonColors[$problem->id] ?? null) : null;
    $rawHex = is_array($colorInfo) ? ($colorInfo['hex'] ?? '') : ($problem->color_hex ?? '');
    $rawStroke = is_array($colorInfo) ? ($colorInfo['stroke'] ?? '') : '';
    $fill = preg_match('/^#[0-9a-fA-F]{6}\z/', (string) $rawHex) === 1 ? $rawHex : 'var(--color-primary)';
    $stroke = preg_match('/^#[0-9a-fA-F]{6}\z/', (string) $rawStroke) === 1
        ? $rawStroke
        : ($fill !== 'var(--color-primary)' ? "color-mix(in srgb,{$fill} 72%,#091B4A)" : 'var(--color-navy)');
    $solveRate = $computedProblemStats[$problem->id]['solve_rate'] ?? 0.0;
@endphp
.balloon-problem-{{ $problem->id }}{--balloon-fill:{{ $fill }};--balloon-stroke:{{ $stroke }};}
.sb-rate-fill-{{ $problem->id }}{width:{{ number_format($solveRate, 1, '.', '') }}%;}
@endforeach
</style>
@endif

<div
    id="scoreboard-root"
    data-scoreboard-root
    data-view="table"
    data-density="comfortable"
    data-current-user-id="{{ $currentUserId ?? '' }}"
>
    <button type="button" id="sb-projector-exit" class="sb-projector-exit" data-sb-projector-exit hidden>
        {{ __('Sair do telão') }} <span class="sb-kbd" aria-hidden="true" translate="no">Esc</span>
    </button>

    <section class="sb-arena arena-grid" aria-labelledby="sb-arena-title">
        <div class="sb-arena-top">
            <div class="sb-arena-identity">
                <span class="sb-status-pill sb-status--{{ $contestStatus }}">
                    <span class="sb-status-dot" aria-hidden="true"></span>
                    {{ $statusText }}
                </span>
                <h2 id="sb-arena-title" class="sb-arena-title">{{ $contest ? $contest->name : __('Arena Turing') }}</h2>
            </div>

            <div class="sb-clock">
                @php
                    $isStaffViewer = auth()->user() && \App\Models\Run::viewerSeesWithheldVerdicts(auth()->user());
                @endphp
                <contest-timer
                    data-contest='@json($contestClock ?? null)'
                    data-controlled="true"
                    @if(! $isStaffViewer) data-reload-on-freeze="true" @endif
                ></contest-timer>
            </div>
        </div>

        <div class="sb-arena-bottom">
            <dl class="sb-metrics">
                <div class="sb-metric">
                    <dt>{{ __('Times') }}</dt>
                    <dd>{{ $summary['total_teams'] }}</dd>
                </div>
                <div class="sb-metric">
                    <dt>{{ __('Problemas') }}</dt>
                    <dd>{{ $summary['total_problems'] }}</dd>
                </div>
                <div class="sb-metric">
                    <dt>{{ __('Balões') }}</dt>
                    <dd>{{ $summary['total_balloons'] }}</dd>
                </div>
            </dl>

            <div class="sb-arena-actions">
                @include('partials.contest-selector', [
                    'contests' => $contests ?? collect(),
                    'contest' => $contest,
                    'action' => route('scoreboard'),
                    'selectId' => 'sb-contest-select',
                    'labelClass' => 'text-slate-300',
                    'selectClass' => 'bg-[#050e28] text-white border-[#5d7491]',
                    'buttonClass' => 'sb-btn-arena-ghost',
                ])
                <a href="{{ $contest ? route('scoreboard.export', ['contest_id' => $contest->id]) : route('scoreboard.export') }}" class="button-arena sb-action-export">{{ __('Exportar CSV') }}</a>
                @if($contest && $contest->isFrozen() && auth()->user() && auth()->user()->isAdmin())
                    <a href="{{ route('scoreboard.resolver', ['contest_id' => $contest->id]) }}" class="sb-btn-arena-ghost">{{ __('Modo Revelação') }}</a>
                @endif
                @if($currentUserInScoreboard)
                    <button type="button" id="sb-jump-me" class="sb-btn-arena-ghost" data-sb-jump-me>{{ __('Meu time') }}</button>
                @endif
                <button
                    type="button"
                    id="sb-projector-toggle"
                    class="sb-btn-arena-ghost"
                    data-sb-projector
                    aria-pressed="false"
                    data-label-on="{{ __('Sair do telão') }}"
                    data-label-off="{{ __('Modo telão') }}"
                >{{ __('Modo telão') }}</button>
                <button
                    type="button"
                    id="sb-autorefresh-toggle"
                    class="sb-btn-arena-ghost"
                    data-sb-autorefresh="30"
                    aria-pressed="false"
                    data-label-off="{{ __('Auto-atualizar (30s)') }}"
                    data-label-on="{{ __('Atualizando em :seconds s') }}"
                >{{ __('Auto-atualizar (30s)') }}</button>
            </div>
        </div>
    </section>

    @if($frozen ?? false)
    <div class="sb-frozen-banner" role="status">
        <svg aria-hidden="true" focusable="false" class="sb-frozen-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 2v20"/><path d="m17 5-5 5-5-5"/><path d="m17 19-5-5-5 5"/><path d="M2 12h20"/><path d="m5 7 5 5-5 5"/><path d="m19 7-5 5 5 5"/>
        </svg>
        <div class="sb-frozen-copy">
            <p class="sb-frozen-title">{{ __('Placar congelado') }}</p>
            <p class="sb-frozen-desc">{!! __('As submissões feitas a partir do congelamento aparecem como pendentes (<span class="font-mono">?</span>) e não alteram a classificação. A competição continua.') !!}</p>
        </div>
    </div>
    @elseif($contest && $contest->isFrozen())
    <div class="sb-frozen-banner" role="status">
        <svg aria-hidden="true" focusable="false" class="sb-frozen-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 2v20"/><path d="m17 5-5 5-5-5"/><path d="m17 19-5-5-5 5"/><path d="M2 12h20"/><path d="m5 7 5 5-5 5"/><path d="m19 7-5 5 5 5"/>
        </svg>
        <div class="sb-frozen-copy">
            <p class="sb-frozen-title">{{ __('Placar congelado para competidores e público') }}</p>
            <p class="sb-frozen-desc">{{ __('Você está vendo os resultados em tempo real por ser staff. Para projeção no telão, use o Modo Revelação ou uma conta de placar.') }}</p>
        </div>
    </div>
    @endif

    @if($podiumEntries->isNotEmpty())
    <section class="sb-podium-section" aria-labelledby="sb-podium-title">
        <div class="sb-podium-head">
            <h2 id="sb-podium-title" class="sb-section-title">{{ __('Pódio da Competição') }}</h2>
        </div>
        <div class="sb-podium {{ $podiumEntries->count() < 3 ? 'sb-podium--compact' : '' }}">
            @foreach($podiumEntries as $podiumIndex => $podiumEntry)
                @php
                    $slotRank = max(1, min(3, (int) ($podiumEntry['rank'] ?? ($podiumIndex + 1))));
                    $podiumUserId = $podiumEntry['user_id'] ?? ($podiumEntry['user']->user_id ?? null);
                    $isMe = $currentUserId !== null && (int) $podiumUserId === (int) $currentUserId;
                    $teamLabel = $podiumEntry['user']->fullname ?? $podiumEntry['user']->username ?? __('Usuario #:id', ['id' => $podiumUserId]);
                    $siteName = (string) (array_key_exists('site_name', $podiumEntry) ? $podiumEntry['site_name'] : ($podiumEntry['user']->site->name ?? ''));
                    $podiumSolvedProblems = $problems->filter(function ($problem) use ($podiumEntry) {
                        $ps = $podiumEntry['problems']->get($problem->id);
                        return $ps && ($ps['is_solved'] ?? false);
                    });
                @endphp
                <article class="sb-podium-slot sb-podium-{{ $slotRank }} {{ $isMe ? 'sb-podium--me' : '' }}">
                    <div class="sb-podium-top">
                        <span class="sb-podium-rank">
                            @if($slotRank === 1)
                            <svg aria-hidden="true" focusable="false" class="sb-podium-trophy" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                            @endif
                            <span>#{{ $podiumEntry['rank'] }}</span>
                        </span>
                        <span class="sb-podium-stats">
                            {{ __(':count resolvidos', ['count' => $podiumEntry['problems_solved']]) }}
                            <span aria-hidden="true">&middot;</span>
                            {{ $podiumEntry['total_time'] }} <span translate="no">min</span>
                        </span>
                    </div>

                    <div class="sb-podium-team">
                        <h3 class="sb-podium-name">
                            {{ $teamLabel }}
                            @if($isMe)
                                <span class="sb-me-badge">{{ __('Seu time') }}</span>
                            @endif
                        </h3>
                        @if($siteName !== '')
                            <p class="sb-podium-site">{{ $siteName }}</p>
                        @endif
                    </div>

                    @if($podiumSolvedProblems->isNotEmpty())
                        <ul class="sb-podium-balloons" aria-label="{{ __('Balões conquistados') }}">
                            @foreach($podiumSolvedProblems as $problem)
                                @php
                                    $ps = $podiumEntry['problems']->get($problem->id);
                                    $problemColorName = $balloonColors[$problem->id]['name'] ?? $problem->color_name;
                                @endphp
                                <li class="sb-podium-balloon-item">
                                    @include('partials.scoreboard-balloon', [
                                        'problemId' => $problem->id,
                                        'firstSolver' => (bool) ($ps['is_first_solver'] ?? false),
                                        'problemShort' => $problem->short_name,
                                        'problemName' => $problem->name,
                                        'solvedTime' => $ps['solved_time'] ?? null,
                                        'attempts' => $ps['attempts'] ?? null,
                                        'colorName' => $problemColorName,
                                        'size' => 'sm',
                                        'decorativeOnly' => false,
                                    ])
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
    @endif

    <section class="sb-board surface" aria-labelledby="sb-board-title">
        <div class="sb-board-head">
            <h2 id="sb-board-title" class="sb-section-title">{{ __('Placar da Competição') }}</h2>

            @if($totalTeams > 0)
            <div class="sb-board-controls">
                <div class="sb-segmented" role="group" aria-labelledby="sb-density-label">
                    <span id="sb-density-label" class="sr-only">{{ __('Densidade da tabela') }}</span>
                    <button type="button" class="sb-seg-btn" data-sb-density-btn="comfortable" aria-pressed="true">{{ __('Confortável') }}</button>
                    <button type="button" class="sb-seg-btn" data-sb-density-btn="compact" aria-pressed="false">{{ __('Compacto') }}</button>
                </div>
                <div class="sb-segmented" role="group" aria-labelledby="sb-view-label">
                    <span id="sb-view-label" class="sr-only">{{ __('Modo de visualização') }}</span>
                    <button type="button" class="sb-seg-btn" data-sb-view-btn="table" aria-pressed="true">{{ __('Tabela') }}</button>
                    <button type="button" class="sb-seg-btn" data-sb-view-btn="cards" aria-pressed="false">{{ __('Cartões') }}</button>
                </div>
            </div>
            @endif
        </div>

        @if($totalTeams > 0)
        <div class="sb-toolbar" data-scoreboard-filter="scoreboard-table">
            <div class="sb-search-wrap">
                <label for="sb-search" class="sr-only">{{ __('Buscar time ou sede') }}</label>
                <input
                    id="sb-search"
                    type="search"
                    class="sb-search-input"
                    placeholder="{{ __('Buscar time ou sede…') }}"
                    autocomplete="off"
                >
                <button type="button" class="sb-search-clear" data-filter-clear>{{ __('Limpar') }}</button>
            </div>
            <div class="sb-chips" role="group" aria-labelledby="sb-filter-chips-label">
                <span id="sb-filter-chips-label" class="sr-only">{{ __('Filtros rápidos') }}</span>
                <button type="button" class="sb-chip" data-sb-chip="all" aria-pressed="true">{{ __('Todos') }}</button>
                <button type="button" class="sb-chip" data-sb-chip="top10" aria-pressed="false">{{ __('Top 10') }}</button>
                <button type="button" class="sb-chip" data-sb-chip="solved" aria-pressed="false">{{ __('Com acertos') }}</button>
                <button type="button" class="sb-chip" data-sb-chip="pending" aria-pressed="false">{{ __('Com pendentes') }}</button>
            </div>
            <p
                id="sb-filter-status"
                class="sb-filter-status"
                role="status"
                data-status-template="{{ __(':visible de :total times') }}"
            >{{ __(':visible de :total times', ['visible' => $totalTeams, 'total' => $totalTeams]) }}</p>
        </div>
        @endif

        @if($totalTeams === 0)
            <div class="sb-empty">
                <img src="/img/pato.svg" alt="" aria-hidden="true" class="sb-empty-mascot" width="96" height="96">
                <h3 class="sb-empty-title">{{ __('Nenhum time participando ainda') }}</h3>
                <p class="sb-empty-desc">{{ __('Os times inscritos e seus resultados aparecerão aqui assim que a competição começar.') }}</p>
            </div>
        @else
            <div
                id="scoreboard-table-region"
                class="sb-table-scroll overflow-x-auto"
                tabindex="0"
                role="region"
                aria-label="{{ __('Grade detalhada de problemas') }}"
                data-sb-table-view
            >
                <table id="scoreboard-table" class="sb-table w-full">
                    <thead>
                        <tr>
                            <th scope="col" class="sb-col-rank">#</th>
                            <th scope="col" class="sb-col-team">{{ __('Time') }}</th>
                            <th scope="col" class="sb-col-solved">{{ __('Resolvidos') }}</th>
                            <th scope="col" class="sb-col-time">{{ __('Tempo Total') }}</th>
                            @foreach($problems as $problem)
                                <th scope="col" class="sb-col-problem" title="{{ $problem->name }}">
                                    <span class="sb-prob-head">
                                        <span class="sb-prob-dot balloon-problem-{{ $problem->id }}" aria-hidden="true"></span>
                                        <span aria-hidden="true">{{ $problem->short_name }}</span>
                                        <span class="sr-only">{{ $problem->short_name }} &mdash; {{ $problem->name }}</span>
                                    </span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($entriesCollection as $index => $entry)
                            @php
                                $entryUserId = $entry['user_id'] ?? ($entry['user']->user_id ?? null);
                                $isMe = $currentUserId !== null && (int) $entryUserId === (int) $currentUserId;
                                $rank = (int) ($entry['rank'] ?? ($index + 1));
                                $teamName = $entry['user']->fullname ?? $entry['user']->username ?? __('Usuario #:id', ['id' => $entryUserId]);
                                $siteName = (string) (array_key_exists('site_name', $entry) ? $entry['site_name'] : ($entry['user']->site->name ?? ''));
                                $hasPending = collect($entry['problems'] ?? [])->contains(fn ($p) => (int) ($p['pending'] ?? 0) > 0);
                                $searchHaystack = mb_strtolower(trim($teamName.' '.$siteName));
                                $topClass = ($rank >= 1 && $rank <= 3) ? "sb-row--top{$rank}" : '';
                            @endphp
                            <tr
                                class="sb-row {{ $topClass }} {{ $isMe ? 'sb-row--me' : '' }}"
                                data-sb-row
                                data-user-id="{{ $entryUserId ?? '' }}"
                                data-rank="{{ $rank }}"
                                data-solved="{{ (int) ($entry['problems_solved'] ?? 0) }}"
                                data-has-pending="{{ $hasPending ? '1' : '0' }}"
                                data-team-search="{{ $searchHaystack }}"
                            >
                                <td class="sb-cell-rank">
                                    <span class="sb-rank-pill">{{ $rank }}</span>
                                </td>
                                <th scope="row" class="sb-cell-team">
                                    <div class="sb-team-wrap">
                                        <span class="sb-team-name">{{ $teamName }}</span>
                                        @if($isMe)
                                            <span class="sb-me-badge">{{ __('Seu time') }}</span>
                                        @endif
                                        @if($siteName !== '')
                                            <span class="sb-team-site">{{ $siteName }}</span>
                                        @endif
                                    </div>
                                </th>
                                <td class="sb-cell-solved">
                                    <span class="sb-solved-pill">{{ $entry['problems_solved'] }}</span>
                                </td>
                                <td class="sb-cell-time-total">
                                    <span>{{ $entry['total_time'] }}</span> <span class="sb-unit" translate="no">min</span>
                                </td>
                                @foreach($problems as $problem)
                                    @php
                                        $ps = $entry['problems']->get($problem->id);
                                        $isSolved = $ps && ($ps['is_solved'] ?? false);
                                        $isFirstSolver = $isSolved && ($ps['is_first_solver'] ?? false);
                                        $pendingCount = (int) ($ps['pending'] ?? 0);
                                        $attemptsCount = (int) ($ps['attempts'] ?? 0);
                                        $solvedTime = (int) ($ps['solved_time'] ?? 0);
                                        $wrongBeforeAc = max(0, $attemptsCount - 1);
                                        $problemColorName = $balloonColors[$problem->id]['name'] ?? $problem->color_name;
                                    @endphp
                                    <td class="sb-cell-prob">
                                        @if($isFirstSolver)
                                            <div class="sb-cell sb-cell--fts">
                                                @include('partials.scoreboard-balloon', [
                                                    'problemId' => $problem->id,
                                                    'firstSolver' => true,
                                                    'problemShort' => $problem->short_name,
                                                    'problemName' => $problem->name,
                                                    'solvedTime' => $solvedTime,
                                                    'attempts' => $attemptsCount,
                                                    'colorName' => $problemColorName,
                                                    'size' => 'sm',
                                                    'decorativeOnly' => false,
                                                ])
                                                <span class="sb-cell-meta" aria-hidden="true">
                                                    <span class="sb-cell-mark">+{{ $wrongBeforeAc > 0 ? $wrongBeforeAc : '' }}</span>
                                                    <span class="sb-cell-time">{{ $solvedTime }}'</span>
                                                </span>
                                            </div>
                                        @elseif($isSolved)
                                            <div class="sb-cell sb-cell--ac">
                                                @include('partials.scoreboard-balloon', [
                                                    'problemId' => $problem->id,
                                                    'firstSolver' => false,
                                                    'problemShort' => $problem->short_name,
                                                    'problemName' => $problem->name,
                                                    'solvedTime' => $solvedTime,
                                                    'attempts' => $attemptsCount,
                                                    'colorName' => $problemColorName,
                                                    'size' => 'sm',
                                                    'decorativeOnly' => false,
                                                ])
                                                <span class="sb-cell-meta" aria-hidden="true">
                                                    <span class="sb-cell-mark">+{{ $wrongBeforeAc > 0 ? $wrongBeforeAc : '' }}</span>
                                                    <span class="sb-cell-time">{{ $solvedTime }}'</span>
                                                </span>
                                            </div>
                                        @elseif($pendingCount > 0)
                                            <div class="sb-cell sb-cell--pending">
                                                <span aria-hidden="true" class="sb-cell-pending-text">?{{ $attemptsCount + $pendingCount }}</span>
                                                <span class="sr-only">{{ __(':short (:problem): :count submissão(ões) pendente(s) no congelamento', ['short' => $problem->short_name, 'problem' => $problem->name, 'count' => $attemptsCount + $pendingCount]) }}</span>
                                            </div>
                                        @elseif($attemptsCount > 0)
                                            <div class="sb-cell sb-cell--wa">
                                                <span aria-hidden="true" class="sb-cell-wa-text">&minus;{{ $attemptsCount }}</span>
                                                <span class="sr-only">{{ __(':short (:problem): :count tentativa(s) incorreta(s)', ['short' => $problem->short_name, 'problem' => $problem->name, 'count' => $attemptsCount]) }}</span>
                                            </div>
                                        @else
                                            <div class="sb-cell sb-cell--empty">
                                                <span aria-hidden="true" class="sb-cell-dot">&middot;</span>
                                                <span class="sr-only">{{ __(':short (:problem): Não tentado', ['short' => $problem->short_name, 'problem' => $problem->name]) }}</span>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr id="scoreboard-table-empty" hidden>
                            <td colspan="{{ 4 + $problems->count() }}" class="sb-filter-empty text-center text-muted-foreground">
                                <span class="sb-filter-empty-msg">{{ __('Nenhum resultado para estes filtros. Tente outro termo ou limpe a busca.') }}</span>
                            </td>
                        </tr>
                    </tbody>
                    @if($problems->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td class="sb-cell-rank" aria-hidden="true" translate="no">&Sigma;</td>
                            <th scope="row" class="sb-cell-team">{{ __('Acertos por problema') }}</th>
                            <td class="sb-cell-solved">{{ $summary['total_balloons'] }}</td>
                            <td class="sb-cell-time-total" aria-hidden="true">&mdash;</td>
                            @foreach($problems as $problem)
                                @php
                                    $stat = $computedProblemStats[$problem->id] ?? ['solved_count' => 0, 'attempted_count' => 0, 'solve_rate' => 0.0];
                                @endphp
                                <td class="sb-cell-stat">
                                    <div class="sb-stat-wrap">
                                        <span class="sb-stat-counts" aria-hidden="true">{{ $stat['solved_count'] }} / {{ $stat['attempted_count'] }}</span>
                                        <div class="sb-rate-track" aria-hidden="true">
                                            <div class="sb-rate-fill sb-rate-fill-{{ $problem->id }}"></div>
                                        </div>
                                        <span class="sr-only">{{ __(':short (:problem): :solved de :attempted times acertaram (:rate%)', ['short' => $problem->short_name, 'problem' => $problem->name, 'solved' => $stat['solved_count'], 'attempted' => $stat['attempted_count'], 'rate' => number_format($stat['solve_rate'], 1, '.', '')]) }}</span>
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>

            <div id="scoreboard-cards" class="sb-cards-grid" data-sb-cards-view hidden>
                @foreach($entriesCollection as $index => $entry)
                    @php
                        $entryUserId = $entry['user_id'] ?? ($entry['user']->user_id ?? null);
                        $isMe = $currentUserId !== null && (int) $entryUserId === (int) $currentUserId;
                        $rank = (int) ($entry['rank'] ?? ($index + 1));
                        $teamName = $entry['user']->fullname ?? $entry['user']->username ?? __('Usuario #:id', ['id' => $entryUserId]);
                        $siteName = (string) (array_key_exists('site_name', $entry) ? $entry['site_name'] : ($entry['user']->site->name ?? ''));
                        $hasPending = collect($entry['problems'] ?? [])->contains(fn ($p) => (int) ($p['pending'] ?? 0) > 0);
                        $searchHaystack = mb_strtolower(trim($teamName.' '.$siteName));
                        $topCardClass = ($rank >= 1 && $rank <= 3) ? "sb-card--top{$rank}" : '';
                    @endphp
                    <article
                        class="sb-card {{ $topCardClass }} {{ $isMe ? 'sb-card--me' : '' }}"
                        data-sb-card
                        data-user-id="{{ $entryUserId ?? '' }}"
                        data-rank="{{ $rank }}"
                        data-solved="{{ (int) ($entry['problems_solved'] ?? 0) }}"
                        data-has-pending="{{ $hasPending ? '1' : '0' }}"
                        data-team-search="{{ $searchHaystack }}"
                    >
                        <header class="sb-card-head">
                            <div class="sb-card-identity">
                                <span class="sb-rank-pill">{{ $rank }}</span>
                                <div>
                                    <h3 class="sb-card-name">
                                        {{ $teamName }}
                                        @if($isMe)
                                            <span class="sb-me-badge">{{ __('Seu time') }}</span>
                                        @endif
                                    </h3>
                                    @if($siteName !== '')
                                        <p class="sb-card-site">{{ $siteName }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="sb-card-totals">
                                <span class="sb-solved-pill">{{ $entry['problems_solved'] }}</span>
                                <span class="sb-card-penalty">{{ $entry['total_time'] }} <span translate="no">min</span></span>
                            </div>
                        </header>

                        @if($problems->isNotEmpty())
                            <ul class="sb-card-problems" aria-label="{{ __('Desempenho por problema') }}">
                                @foreach($problems as $problem)
                                    @php
                                        $ps = $entry['problems']->get($problem->id);
                                        $isSolved = $ps && ($ps['is_solved'] ?? false);
                                        $isFirstSolver = $isSolved && ($ps['is_first_solver'] ?? false);
                                        $pendingCount = (int) ($ps['pending'] ?? 0);
                                        $attemptsCount = (int) ($ps['attempts'] ?? 0);
                                        $solvedTime = (int) ($ps['solved_time'] ?? 0);
                                        $wrongBeforeAc = max(0, $attemptsCount - 1);
                                        $probStateClass = $isFirstSolver
                                            ? 'sb-card-prob--fts'
                                            : ($isSolved
                                                ? 'sb-card-prob--ac'
                                                : ($pendingCount > 0
                                                    ? 'sb-card-prob--pending'
                                                    : ($attemptsCount > 0 ? 'sb-card-prob--wa' : 'sb-card-prob--empty')));
                                    @endphp
                                    <li class="sb-card-prob {{ $probStateClass }}">
                                        <span class="sb-card-prob-short" aria-hidden="true">{{ $problem->short_name }}</span>
                                        @if($isFirstSolver || $isSolved)
                                            @include('partials.scoreboard-balloon', [
                                                'problemId' => $problem->id,
                                                'firstSolver' => $isFirstSolver,
                                                'problemShort' => $problem->short_name,
                                                'problemName' => $problem->name,
                                                'solvedTime' => $solvedTime,
                                                'attempts' => $attemptsCount,
                                                'colorName' => $balloonColors[$problem->id]['name'] ?? $problem->color_name,
                                                'size' => 'xs',
                                                'decorativeOnly' => false,
                                            ])
                                            <span class="sb-card-prob-meta" aria-hidden="true">{{ $wrongBeforeAc > 0 ? "+{$wrongBeforeAc} · " : '' }}{{ $solvedTime }}'</span>
                                        @elseif($pendingCount > 0)
                                            <span aria-hidden="true">?{{ $attemptsCount + $pendingCount }}</span>
                                            <span class="sr-only">{{ __(':short (:problem): :count submissão(ões) pendente(s) no congelamento', ['short' => $problem->short_name, 'problem' => $problem->name, 'count' => $attemptsCount + $pendingCount]) }}</span>
                                        @elseif($attemptsCount > 0)
                                            <span aria-hidden="true">&minus;{{ $attemptsCount }}</span>
                                            <span class="sr-only">{{ __(':short (:problem): :count tentativa(s) incorreta(s)', ['short' => $problem->short_name, 'problem' => $problem->name, 'count' => $attemptsCount]) }}</span>
                                        @else
                                            <span aria-hidden="true">&middot;</span>
                                            <span class="sr-only">{{ __(':short (:problem): Não tentado', ['short' => $problem->short_name, 'problem' => $problem->name]) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
                <p id="scoreboard-cards-empty" class="sb-filter-empty text-center text-muted-foreground" hidden>
                    {{ __('Nenhum resultado para estes filtros. Tente outro termo ou limpe a busca.') }}
                </p>
            </div>
        @endif
    </section>

    <section class="sb-legend-section surface" aria-labelledby="sb-legend-title">
        <div class="sb-legend-head">
            <h2 id="sb-legend-title" class="sb-section-title">
                {{ $problems->isNotEmpty() ? __('Legenda e guia de balões') : __('Legenda') }}
            </h2>
        </div>
        <div class="sb-legend-body">
            <div class="sb-legend">
                @if($problems->isNotEmpty())
                    <h3 class="sb-footer-title">{{ __('Legenda') }}</h3>
                @endif
                @php
                    $legendProblem = $problems->first();
                @endphp
                <ul class="sb-legend-items">
                    <li class="sb-legend-item">
                        <span class="sb-legend-badge sb-legend-badge--fts" aria-hidden="true">
                            @if($legendProblem)
                                @include('partials.scoreboard-balloon', [
                                    'problemId' => $legendProblem->id,
                                    'firstSolver' => true,
                                    'problemShort' => $legendProblem->short_name,
                                    'problemName' => $legendProblem->name,
                                    'solvedTime' => null,
                                    'attempts' => null,
                                    'colorName' => $balloonColors[$legendProblem->id]['name'] ?? $legendProblem->color_name,
                                    'size' => 'xs',
                                    'decorativeOnly' => true,
                                ])
                            @else
                                <svg aria-hidden="true" focusable="false" width="14" height="14" viewBox="0 0 24 24" fill="#FFD900">
                                    <polygon points="12,2 15.1,8.3 22,9.3 17,14.2 18.2,21 12,17.8 5.8,21 7,14.2 2,9.3 8.9,8.3" />
                                </svg>
                            @endif
                        </span>
                        <span>{{ __('Primeiro a resolver') }}</span>
                    </li>
                    <li class="sb-legend-item">
                        <span class="sb-legend-badge sb-legend-badge--ac" aria-hidden="true">+</span>
                        <span>{{ __('Problema aceito') }}</span>
                    </li>
                    <li class="sb-legend-item">
                        <span class="sb-legend-badge sb-legend-badge--pending" aria-hidden="true">?</span>
                        <span>{{ __('Submissão pendente (congelamento)') }}</span>
                    </li>
                    <li class="sb-legend-item">
                        <span class="sb-legend-badge sb-legend-badge--wa" aria-hidden="true">&minus;1</span>
                        <span>{{ __('Tentativas incorretas') }}</span>
                    </li>
                    <li class="sb-legend-item">
                        <span class="sb-legend-badge sb-legend-badge--empty" aria-hidden="true">&middot;</span>
                        <span>{{ __('Não tentado') }}</span>
                    </li>
                </ul>
                <div class="sb-legend-terms">
                    <p><strong>{{ __('Resolvidos:') }}</strong> {{ __('Número de problemas aceitos') }}</p>
                    <p><strong>{{ __('Tempo Total:') }}</strong> {{ __('Soma do tempo dos acertos com acréscimo por tentativas incorretas (critério de desempate)') }}</p>
                </div>
            </div>

            @if($problems->isNotEmpty())
            <div class="sb-balloon-guide">
                <h3 class="sb-footer-title">{{ __('Guia de balões da prova') }}</h3>
                <ul class="sb-balloon-list">
                    @foreach($problems as $problem)
                        @php
                            $problemColorName = $balloonColors[$problem->id]['name'] ?? $problem->color_name;
                            $guideColor = filled($problemColorName) ? $problemColorName : __('padrão');
                        @endphp
                        <li class="sb-balloon-guide-item">
                            @include('partials.scoreboard-balloon', [
                                'problemId' => $problem->id,
                                'firstSolver' => false,
                                'problemShort' => $problem->short_name,
                                'problemName' => $problem->name,
                                'solvedTime' => null,
                                'attempts' => null,
                                'colorName' => $problemColorName,
                                'size' => 'sm',
                                'decorativeOnly' => true,
                            ])
                            <span class="sb-balloon-guide-text">
                                <strong>{{ $problem->short_name }}</strong>
                                <span>{{ $problem->name }}</span>
                                <span class="sb-balloon-guide-color">({{ $guideColor }})</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
    </section>
</div>
@endsection
