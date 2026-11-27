@php
    $inputId = $id ?? $name;
    $displayId = $displayId ?? ($inputId . '_date');
    $hourId = $hourId ?? ($inputId . '_hour');
    $minuteId = $minuteId ?? ($inputId . '_minute');
    $rawValue = (string) ($value ?? '');
    $brDate = '';
    $hourVal = '';
    $minuteVal = '';
    $isoDateTime = '';
    if ($rawValue !== '') {
        try {
            $parsed = \Carbon\Carbon::parse($rawValue);
            $brDate = $parsed->format('d/m/Y');
            $hourVal = $parsed->format('H');
            $minuteVal = $parsed->format('i');
            $isoDateTime = $parsed->format('Y-m-d\TH:i');
        } catch (\Throwable) {
        }
    }
    $inputClasses = $inputClass ?? 'block w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm focus:ring-2 focus:ring-primary focus:border-transparent';
    $selectClasses = $selectClass ?? 'px-2.5 py-2 bg-background border border-border rounded-lg text-foreground text-sm tabular-nums focus:ring-2 focus:ring-primary focus:border-transparent';
@endphp
<div data-br-datetime class="flex flex-wrap sm:flex-nowrap items-center gap-2">
    <input type="hidden" id="{{ $inputId }}" name="{{ $name }}" value="{{ $isoDateTime }}" data-br-hidden>
    <input
        type="text"
        id="{{ $displayId }}"
        value="{{ $brDate }}"
        inputmode="numeric"
        maxlength="10"
        placeholder="dd/mm/aaaa"
        autocomplete="off"
        data-br-date-display
        aria-label="{{ $dateAriaLabel ?? 'Data (dd/mm/aaaa)' }}"
        @if(!empty($required)) required @endif
        class="{{ $inputClasses }} flex-1 min-w-[8.5rem]"
    >
    <div class="flex items-center gap-1.5 shrink-0">
        <select
            id="{{ $hourId }}"
            data-br-hour
            aria-label="{{ $hourAriaLabel ?? 'Hora (00 a 23)' }}"
            @if(!empty($required)) required @endif
            class="{{ $selectClasses }} w-[4.5rem]"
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
            class="{{ $selectClasses }} w-[4.5rem]"
        >
            <option value="" @selected($minuteVal === '')>MM</option>
            @for ($m = 0; $m < 60; $m++)
                @php $mm = str_pad((string) $m, 2, '0', STR_PAD_LEFT); @endphp
                <option value="{{ $mm }}" @selected($minuteVal === $mm)>{{ $mm }}</option>
            @endfor
        </select>
    </div>
</div>
