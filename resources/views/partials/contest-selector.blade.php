@if(($contests ?? collect())->count() > 1)
<form method="GET" action="{{ $action }}" class="flex flex-wrap items-center gap-2 {{ $formClass ?? '' }}">
    @foreach($preserve ?? [] as $paramKey => $paramValue)
        @if($paramValue !== null && $paramValue !== '')
            <input type="hidden" name="{{ $paramKey }}" value="{{ $paramValue }}">
        @endif
    @endforeach
    <label for="{{ $selectId ?? 'contest_id' }}" class="text-sm font-medium {{ $labelClass ?? 'text-muted-foreground' }}">
        {{ __('Competição:') }}
    </label>
    <select
        id="{{ $selectId ?? 'contest_id' }}"
        name="contest_id"
        data-auto-submit
        class="max-w-full min-w-0 text-sm px-3 py-2 rounded-lg border {{ $selectClass ?? 'bg-background text-foreground border-border' }}"
    >
        @foreach($contests as $c)
            <option value="{{ $c->id }}" @selected($contest && (int) $contest->id === (int) $c->id)>
                {{ $c->name }}
            </option>
        @endforeach
    </select>
    <button type="submit" class="{{ $buttonClass ?? 'button-secondary text-sm' }}">{{ __('Ver') }}</button>
</form>
@endif
