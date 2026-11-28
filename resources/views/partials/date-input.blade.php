@php
    $inputId = $id ?? $name;
    $displayId = $displayId ?? ($inputId . '_display');
    $rawValue = (string) ($value ?? '');
    $isoValue = '';
    $brValue = '';
    if ($rawValue !== '') {
        try {
            $parsed = preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $rawValue)
                ? \Carbon\Carbon::createFromFormat('d/m/Y', $rawValue)
                : \Carbon\Carbon::parse($rawValue);
            $isoValue = $parsed->format('Y-m-d');
            $brValue = $parsed->format('d/m/Y');
        } catch (\Throwable) {
            $isoValue = '';
            $brValue = $rawValue;
        }
    }
    $classes = $inputClass ?? 'block w-full px-3 py-2 bg-background border border-border rounded-lg text-foreground text-sm focus:ring-2 focus:ring-primary focus:border-transparent';
@endphp
<div data-br-date class="w-full">
    <input type="hidden" id="{{ $inputId }}" name="{{ $name }}" value="{{ $isoValue }}" data-br-hidden>
    <input
        type="text"
        id="{{ $displayId }}"
        value="{{ $brValue }}"
        inputmode="numeric"
        maxlength="10"
        placeholder="dd/mm/aaaa"
        autocomplete="off"
        data-br-date-display
        aria-label="{{ $ariaLabel ?? 'Data (dd/mm/aaaa)' }}"
        @if(!empty($required)) required @endif
        class="{{ $classes }}"
    >
</div>
