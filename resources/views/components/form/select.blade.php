@props([
    'name' => null,
    'size' => 'default', // 'sm', 'default', 'lg'
    'prefixBadge' => null,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $sizeClasses = match($size) {
        'sm' => 'h-8 text-[12px] pl-3 pr-8 rounded-lg',
        'lg' => 'h-12 text-[15px] pl-4 pr-10 rounded-2xl',
        default => 'h-10 text-[13.5px] pl-3.5 pr-9 rounded-xl',
    };
@endphp

<div class="relative w-full flex items-center group">
    @if($prefixBadge)
        <div class="h-10 px-3.5 {{ $hp ? 'bg-gray-50 border-gray-200/90 text-hpanel-muted' : 'bg-gray-50 border-gray-200 text-gray-500' }} border border-r-0 rounded-l-xl flex items-center text-[13px] font-medium select-none shrink-0">
            {{ $prefixBadge }}
        </div>
    @endif

    <div class="relative flex-1">
        <select 
            @if($name) name="{{ $name }}" id="{{ $name }}" @endif
            {{ $attributes->merge([
                'class' => ($hp
                    ? "custom-select w-full bg-white hover:border-gray-300 focus:bg-white border border-gray-200/90 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text font-medium transition-all duration-150 cursor-pointer shadow-[0_1px_2px_rgba(0,0,0,0.03)] {$sizeClasses} "
                    : "custom-select w-full bg-white hover:border-gray-300 focus:bg-white border border-gray-200 focus:border-brand-500 focus:shadow-focus-coral focus:outline-none text-gray-800 font-medium transition-all duration-150 cursor-pointer shadow-btn-light {$sizeClasses} ")
                    . ($prefixBadge ? 'rounded-l-none' : '')
            ]) }}
        >
            {{ $slot }}
        </select>

        <!-- Custom Double Chevron Arrow -->
        <div class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 group-hover:text-gray-600 transition-colors flex items-center justify-center">
            <i data-lucide="chevrons-up-down" class="w-3.5 h-3.5"></i>
        </div>
    </div>
</div>
