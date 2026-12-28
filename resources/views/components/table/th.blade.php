@props([
    'align' => 'left',
    'sortable' => false,
    'sortField' => null,
    'currentSort' => null,
    'currentDirection' => 'asc',
    'compact' => false,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $alignClass = match($align) {
        'center' => 'text-center justify-center',
        'right' => 'text-right justify-end',
        default => 'text-left justify-start',
    };

    $paddingClass = $hp
        ? ($compact ? 'px-3 py-2' : 'px-4 py-2.5')
        : ($compact ? 'px-3.5 sm:px-4 py-2.5 sm:py-3' : 'px-4 sm:px-5 py-3 sm:py-3.5');
    $thClass = $hp
        ? "{$paddingClass} text-[12.5px] font-medium text-hpanel-muted normal-case tracking-normal select-none align-middle"
        : "{$paddingClass} text-[10px] uppercase font-black tracking-wider text-slate-400 select-none align-middle";
@endphp

<th {{ $attributes->merge(['class' => $thClass]) }}>
    @if($sortable && $sortField)
        <button 
            type="button" 
            wire:click="sortBy('{{ $sortField }}')" 
            class="inline-flex items-center gap-1.5 {{ $hp ? 'hover:text-hpanel-purple' : 'hover:text-[#0049B8]' }} transition-colors cursor-pointer group/th {{ $alignClass }}"
        >
            <span class="{{ $currentSort === $sortField ? ($hp ? 'text-hpanel-purple font-semibold' : 'text-[#0049B8] font-black') : '' }}">{{ $slot }}</span>
            <span class="text-slate-300 {{ $hp ? 'group-hover/th:text-hpanel-purple' : 'group-hover/th:text-[#0049B8]' }} transition-colors">
                @if($currentSort === $sortField)
                    @if($currentDirection === 'asc')
                        <i data-lucide="arrow-up" class="w-3.5 h-3.5 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}"></i>
                    @else
                        <i data-lucide="arrow-down" class="w-3.5 h-3.5 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}"></i>
                    @endif
                @else
                    <i data-lucide="chevrons-up-down" class="w-3 h-3 opacity-30 group-hover/th:opacity-100"></i>
                @endif
            </span>
        </button>
    @else
        <div class="flex items-center {{ $alignClass }}">
            {{ $slot }}
        </div>
    @endif
</th>
