@extends('layouts.app')

@section('title', __('Modo Revelação'))

@section('description', __('Revelação gradual e animada do placar congelado estilo SBC/BOCA.'))

@section('content')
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
@endphp
.balloon-problem-{{ $problem->id }}{--balloon-fill:{{ $fill }};--balloon-stroke:{{ $stroke }};}
@endforeach
</style>
@endif

<div id="scoreboard-root" class="sb-resolver-root" data-resolver-root>
    <section class="sb-arena arena-grid" aria-labelledby="resolver-title">
        <div class="sb-arena-top">
            <div class="sb-arena-identity">
                <span class="sb-status-pill sb-status--frozen">
                    <span class="sb-status-dot" aria-hidden="true"></span>
                    {{ __('Modo Revelação (SBC/BOCA)') }}
                </span>
                <h2 id="resolver-title" class="sb-arena-title">
                    {{ $contest ? $contest->name : __('Nenhuma competição selecionada') }}
                </h2>
            </div>

            @if($contest)
            <div class="sb-resolver-counters">
                <span class="sb-resolver-counter-label">{{ __('Submissões pendentes:') }}</span>
                <strong class="sb-resolver-counter-value" data-resolver-pending-count>0</strong>
            </div>
            @endif
        </div>

        <div class="sb-arena-bottom">
            <div class="sb-arena-actions">
                @include('partials.contest-selector', [
                    'contests' => $contests ?? collect(),
                    'contest' => $contest,
                    'action' => route('scoreboard.resolver'),
                    'selectId' => 'resolver-contest-select',
                    'labelClass' => 'text-slate-300',
                    'selectClass' => 'bg-[#050e28] text-white border-[#5d7491]',
                    'buttonClass' => 'sb-btn-arena-ghost',
                ])
                <a href="{{ $contest ? route('scoreboard', ['contest_id' => $contest->id]) : route('scoreboard') }}" class="sb-btn-arena-ghost">
                    {{ __('Voltar ao placar') }}
                </a>
                <button
                    type="button"
                    class="sb-btn-arena-ghost"
                    data-resolver-projector
                    aria-pressed="false"
                    data-label-on="{{ __('Sair do telão') }}"
                    data-label-off="{{ __('Modo telão') }}"
                >{{ __('Modo telão') }}</button>
            </div>
        </div>
    </section>

    @if(! $contest || ! $resolverData)
        <section class="sb-board surface">
            <div class="sb-empty">
                <h3 class="sb-empty-title">{{ __('Nenhuma competição disponível') }}</h3>
                <p class="sb-empty-desc">{{ __('Crie ou selecione uma competição para iniciar o Modo Revelação.') }}</p>
            </div>
        </section>
    @else
        <section class="sb-board surface" aria-label="{{ __('Controles e tabela da revelação') }}">
            <div class="sb-resolver-bar">
                <p class="sb-resolver-status" role="status" aria-live="polite" data-resolver-status>
                    {{ __('Pronto para iniciar a revelação.') }}
                </p>

                <div class="sb-resolver-actions">
                    <button type="button" class="button-primary" data-resolver-next>
                        {{ __('Próxima revelação') }}
                        <span class="sb-kbd" aria-hidden="true" translate="no">Espaço / →</span>
                    </button>

                    <button type="button" class="button-secondary" data-resolver-reset>
                        {{ __('Reiniciar simulação') }}
                    </button>

                    <button
                        type="button"
                        class="button-secondary"
                        data-resolver-maximize
                        aria-pressed="false"
                        data-label-on="{{ __('Restaurar placar') }}"
                        data-label-off="{{ __('Maximizar placar') }}"
                    >{{ __('Maximizar placar') }}</button>

                    @if($contest->isFrozen())
                        <form
                            method="POST"
                            action="{{ route('backend.contest.unfreeze', $contest) }}"
                            data-resolver-unfreeze-form
                            data-confirm="{{ __('Publicar o placar oficial de :name? Os resultados ocultos ficarão públicos e não poderão ser ocultados novamente.', ['name' => $contest->name]) }}"
                        >
                            @csrf
                            <button
                                type="submit"
                                class="button-danger"
                                @disabled($contest->isRunning())
                                @if($contest->isRunning()) title="{{ __('Aguarde o término da competição para publicar o placar.') }}" @endif
                            >
                                {{ __('Publicar placar oficial') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="sb-table-scroll overflow-x-auto" tabindex="0" role="region" aria-label="{{ __('Placar em revelação') }}">
                <table id="resolver-table" class="sb-table w-full">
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
                    <tbody id="resolver-tbody"></tbody>
                </table>
            </div>
        </section>

        <script type="application/json" id="resolver-initial-data">@json($resolverData)</script>
    @endif
</div>
@endsection
