@php
    $resolvedProblemId = (int) ($problemId ?? 0);
    $isFirstSolver = (bool) ($firstSolver ?? false);
    $shortLabel = (string) ($problemShort ?? '');
    $nameLabel = (string) ($problemName ?? '');
    $resolvedTime = $solvedTime ?? null;
    $resolvedAttempts = $attempts ?? null;
    $colorLabel = filled($colorName ?? null) ? (string) $colorName : __('padrão');
    $requestedSize = $size ?? 'md';
    $sizeClass = in_array($requestedSize, ['xs', 'sm', 'md'], true) ? $requestedSize : 'md';
    $isDecorativeOnly = (bool) ($decorativeOnly ?? false);

    $balloonLabel = '';
    if (! $isDecorativeOnly) {
        if ($isFirstSolver) {
            $balloonLabel = __(':short (:problem): Primeiro a resolver aos :time min, tentativa :attempt, balão :color', [
                'short' => $shortLabel,
                'problem' => $nameLabel,
                'time' => $resolvedTime ?? 0,
                'attempt' => $resolvedAttempts ?? 1,
                'color' => $colorLabel,
            ]);
        } elseif ($resolvedTime !== null || $resolvedAttempts !== null) {
            $balloonLabel = __(':short (:problem): Aceito aos :time min, tentativa :attempt, balão :color', [
                'short' => $shortLabel,
                'problem' => $nameLabel,
                'time' => $resolvedTime ?? 0,
                'attempt' => $resolvedAttempts ?? 1,
                'color' => $colorLabel,
            ]);
        } else {
            $balloonLabel = __(':short (:problem), balão :color', [
                'short' => $shortLabel,
                'problem' => $nameLabel,
                'color' => $colorLabel,
            ]);
        }
    }
@endphp
<span class="sb-balloon">
    <svg
        aria-hidden="true"
        focusable="false"
        viewBox="0 0 28 36"
        class="sb-balloon-svg sb-balloon-svg--{{ $sizeClass }} balloon-problem-{{ $resolvedProblemId }}{{ $isFirstSolver ? ' sb-balloon-svg--fts' : '' }}"
    >
        <path class="sb-balloon-string" d="M14 26.6C12.4 29.4 15.6 32.2 14 35.2" fill="none" stroke-width="1.5" stroke-linecap="round" />
        <polygon class="sb-balloon-knot" points="14,23.6 11.7,26.6 16.3,26.6" />
        <path class="sb-balloon-body" d="M14 1.5C19.8 1.5 24 5.2 24 10.5C24 16.4 18.8 21.4 14 23.8C9.2 21.4 4 16.4 4 10.5C4 5.2 8.2 1.5 14 1.5Z" />
        <path class="sb-balloon-highlight" d="M9.4 5.8C7.9 7.6 7.4 9.9 7.9 12.2" fill="none" stroke-linecap="round" />
        @if($isFirstSolver)
            <circle cx="21.5" cy="6.5" r="5" fill="#091B4A" stroke="#FFFFFF" stroke-width="1.2" />
            <polygon points="21.5,3.2 22.5,5.2 24.7,5.5 23.1,7.1 23.5,9.3 21.5,8.2 19.5,9.3 19.9,7.1 18.3,5.5 20.5,5.2" fill="#FFD900" />
        @endif
    </svg>
    @if(! $isDecorativeOnly)
        <span class="sr-only">{{ $balloonLabel }}</span>
    @endif
</span>
