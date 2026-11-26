@extends('layouts.app')
@section('title', 'Organização do banco')
@section('description', 'Defina responsáveis pelos problemas e organize as etiquetas de busca.')
@section('content')
@include('partials.section-tabs', [
    'ariaLabel' => __('Banco de Problemas'),
    'tabs' => [
        [
            'label' => __('Catálogo'),
            'url' => '/backend/problem-bank',
            'active' => false,
            'visible' => Auth::check() && Auth::user()->isAdmin(),
        ],
        [
            'label' => __('Organização'),
            'url' => '/backend/bank-governance',
            'active' => true,
            'visible' => Auth::check() && Auth::user()->isAdmin(),
        ],
    ],
])
<div data-feature-page="bank-governance" data-mode="library" data-problem-id="{{ request()->route('problemId') }}">
    <p class="feature-message" role="status">Carregando informações…</p>
</div>
<noscript><div class="surface feature-empty"><h2>Ative o JavaScript para usar esta página</h2><p>Estas ferramentas precisam de JavaScript para consultar e enviar informações.</p><a href="/ajuda" class="button-secondary">Consultar ajuda</a></div></noscript>
@endsection
