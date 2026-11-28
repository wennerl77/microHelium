@php
    $inputId = $id ?? $name;
    $hourId = $hourId ?? ($inputId . '_hour');
    $minuteId = $minuteId ?? ($inputId . '_minute');
    $rawValue = (string) ($value ?? '');
    $hourVal = '';
    $minuteVal = '';
    if (preg_match('/^(\d{2}):(\d{2})/', $rawValue, $m)) {
        $hourVal = $m[1];
        $minuteVal = $m[2];
    }
    $timeVal = ($hourVal !== '' && $minuteVal !== '') ? "{$hourVal}:{$minuteVal}" : '';
    $selectClasses = $selectClass ?? 'w-full px-2.5 py-2 bg-background border border-border rounded-lg text-foreground text-sm tabular-nums focus:ring-2 focus:ring-primary focus:border-transparent';
@endphp
<div data-br-time class="flex items-center gap-1.5">
    <input type="hidden" id="{{ $inputId }}" name="{{ $name }}" value="{{ $timeVal }}" data-br-hidden>
    <select
        id="{{ $hourId }}"
        data-br-hour
        aria-label="{{ $hourAriaLabel ?? 'Hora (00 a 23)' }}"
        @if(!empty($required)) required @endif
        class="{{ $selectClasses }}"
    >
        <option value="" @selected($hourVal === '')>HH</option>
        @for ($h = 0; $h < 24; $h++)
            @php $hh = str_pad((string) $h, 2, '0', STR_PAD_LEFT); @endphp
            <option value="{{ $hh }}" @selected($hourVal === $hh)>{{ $hh }}</option>
        @endfor
    </select>
    <span class="text-muted-foreground font-semibold select-none" aria-hidden="true">:</span>
    <select
        id="{{ $minuteId }}"
        data-br-minute
        aria-label="{{ $minuteAriaLabel ?? 'Minuto (00 a 59)' }}"
        @if(!empty($required)) required @endif
        class="{{ $selectClasses }}"
    >
        <option value="" @selected($minuteVal === '')>MM</option>
        @for ($m = 0; $m < 60; $m++)
            @php $mm = str_pad((string) $m, 2, '0', STR_PAD_LEFT); @endphp
            <option value="{{ $mm }}" @selected($minuteVal === $mm)>{{ $mm }}</option>
        @endfor
    </select>
</div>
