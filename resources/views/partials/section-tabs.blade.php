@php
    $visibleTabs = array_values(array_filter(
        $tabs ?? [],
        fn (array $tab): bool => (bool) ($tab['visible'] ?? true)
    ));
@endphp

@if(count($visibleTabs) > 0)
<nav aria-label="{{ $ariaLabel ?? __('Navegação da seção') }}" class="mb-6 border-b border-border">
    <ul class="flex flex-wrap gap-1 -mb-px">
        @foreach($visibleTabs as $tab)
            @php
                $isActive = (bool) ($tab['active'] ?? false);
            @endphp
            <li>
                <a
                    href="{{ $tab['url'] }}"
                    @if($isActive) aria-current="page" @endif
                    class="inline-flex items-center px-4 py-2.5 text-sm font-medium border-b-2 transition-colors {{ $isActive ? 'border-primary text-primary font-semibold' : 'border-transparent text-muted-foreground hover:text-foreground hover:border-border' }}"
                >
                    {{ $tab['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
@endif
