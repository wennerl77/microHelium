@extends('layouts.app')
@section('title', __('Mapa de Labs'))
@section('description', __('Mapeie as equipes e PCs nos laboratórios 1, 2 e 3 e defina o staff responsável por cada sala.'))
@section('content')

<div data-feature-page="lab-map">
    <p class="feature-message" role="status">{{ __('Carregando mapa dos laboratórios…') }}</p>
</div>
<noscript><div class="surface feature-empty"><h2>{{ __('Ative o JavaScript para usar esta página') }}</h2><p>{{ __('O mapa de laboratórios precisa de JavaScript para consultar e alocar equipes.') }}</p><a href="/ajuda" class="button-secondary">{{ __('Consultar ajuda') }}</a></div></noscript>
@endsection
