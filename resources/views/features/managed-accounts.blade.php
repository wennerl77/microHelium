@extends('layouts.app')
@section('title', 'Contas gerenciadas')
@section('description', 'Cadastre participantes e acompanhe as restrições de privacidade.')
@section('content')
@include('partials.section-tabs', [
    'ariaLabel' => __('Usuários'),
    'tabs' => [
        [
            'label' => __('Usuários'),
            'url' => '/backend/users',
            'active' => false,
            'visible' => Auth::check() && Auth::user()->isAdmin(),
        ],
        [
            'label' => __('Contas gerenciadas'),
            'url' => '/backend/managed-accounts',
            'active' => true,
            'visible' => Auth::check() && Auth::user()->isAdmin(),
        ],
    ],
])
<div data-feature-page="managed-accounts" data-mode="library" data-problem-id="{{ request()->route('problemId') }}">
    <p class="feature-message" role="status">Carregando informações…</p>
</div>
<noscript><div class="surface feature-empty"><h2>Ative o JavaScript para usar esta página</h2><p>Estas ferramentas precisam de JavaScript para consultar e enviar informações.</p><a href="/ajuda" class="button-secondary">Consultar ajuda</a></div></noscript>
@endsection
