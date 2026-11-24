@props([
    'statement' => null,
    'fallback' => null,
])

@php
    $sanitizer = app(\App\Services\Statements\StatementSanitizer::class);
    $rawHtml = $statement?->html ?? '';
    $rawCss = $statement?->css ?? '';
    $sanitizedHtml = $rawHtml !== '' ? $sanitizer->sanitizeHtml($rawHtml) : '';
    $sanitizedCss = $rawCss !== '' ? str_ireplace('</style', '', $sanitizer->sanitizeCss($rawCss)) : '';
@endphp

@if($sanitizedHtml !== '')
    @if($sanitizedCss !== '')
        <style nonce="{{ $cspNonce ?? '' }}">{!! $sanitizedCss !!}</style>
    @endif
    <div {{ $attributes->merge(['class' => 'problem-statement-html']) }}>{!! $sanitizedHtml !!}</div>
@elseif(filled($fallback))
    <div {{ $attributes->merge(['class' => 'problem-statement-html whitespace-pre-wrap break-words']) }}>{{ $fallback }}</div>
@endif
