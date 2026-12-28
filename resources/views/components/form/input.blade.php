@props([
    'name' => null,
    'type' => 'text',
    'hasIcon' => false,
    'icon' => null,
    'size' => 'default', // 'sm', 'default', 'lg'
    'clearable' => false,
    'prefix' => null,
    'suffix' => null,
    'prefixBadge' => null,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
    $hasLeadingIcon = ($icon || $hasIcon);

    $heightAndText = match($size) {
        'sm' => 'h-8 text-[12px] rounded-lg',
        'lg' => 'h-12 text-[15px] font-medium rounded-2xl',
        default => 'h-10 text-[13.5px] rounded-xl',
    };

    // Left padding
    if ($hasLeadingIcon) {
        $padLeft = match($size) {
            'sm' => 'pl-8',
            'lg' => 'pl-11',
            default => 'pl-9 sm:pl-9.5',
        };
    } else {
        $padLeft = match($size) {
            'sm' => 'pl-2.5',
            'lg' => 'pl-4',
            default => 'pl-3.5',
        };
    }

    // Right padding
    if ($clearable || $suffix) {
        $padRight = 'pr-9';
    } else {
        $padRight = match($size) {
            'sm' => 'pr-2.5',
            'lg' => 'pr-4',
            default => 'pr-3.5',
        };
    }
@endphp

<div 
    x-data="{ val: @entangle($attributes->wire('model')).live ? @entangle($attributes->wire('model')) : '' }" 
    class="relative w-full group"
>
    @if($icon)
        <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 {{ $hp ? 'group-focus-within:text-hpanel-purple' : 'group-focus-within:text-brand-500' }} pointer-events-none z-10 flex items-center justify-center transition-colors">
            <i data-lucide="{{ $icon }}" class="{{ $size === 'lg' ? 'w-5 h-5' : ($size === 'sm' ? 'w-3.5 h-3.5' : 'w-4 h-4') }}"></i>
        </div>
    @endif

    <div class="flex items-center w-full">
        @if($prefixBadge)
            <div class="h-10 px-3.5 {{ $hp ? 'bg-gray-50 border-gray-200/90 text-hpanel-muted' : 'bg-gray-50 border-gray-200 text-gray-500' }} border border-r-0 rounded-l-xl flex items-center text-[13px] font-medium select-none shrink-0">
                {{ $prefixBadge }}
            </div>
        @elseif($prefix)
            <span class="inline-flex items-center px-3 text-xs font-semibold {{ $hp ? 'bg-gray-50 border-gray-200/90 text-hpanel-muted' : 'bg-gray-50 border-gray-200 text-gray-500' }} border border-r-0 rounded-l-xl select-none shrink-0 h-10">
                {{ $prefix }}
            </span>
        @endif

        <input 
            type="{{ $type }}"
            @if($name) name="{{ $name }}" id="{{ $name }}" @endif
            @if($clearable) x-model="val" @endif
            {{ $attributes->merge([
                'class' => ($hp
                    ? "w-full bg-white hover:border-gray-300 focus:bg-white border border-gray-200/90 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text placeholder:text-gray-400 shadow-[0_1px_2px_rgba(0,0,0,0.03)] transition-all duration-150 {$heightAndText} {$padLeft} {$padRight} "
                    : "w-full bg-white hover:border-gray-300 focus:bg-white border border-gray-200 focus:border-brand-500 focus:shadow-focus-coral focus:outline-none text-gray-900 font-medium placeholder:font-normal placeholder:text-gray-400 shadow-btn-light transition-all duration-150 {$heightAndText} {$padLeft} {$padRight} ")
                    . (($prefix || $prefixBadge) ? 'rounded-l-none' : '') . ($suffix ? 'rounded-r-none' : '')
            ]) }}
        >

        @if($clearable)
            <button 
                type="button" 
                x-show="val" 
                @click="val = ''; $dispatch('input', '')" 
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 p-0.5 rounded transition"
            >
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        @endif

        @if($suffix)
            <span class="inline-flex items-center px-3 text-xs font-semibold {{ $hp ? 'bg-gray-50 border-gray-200/90 text-hpanel-muted' : 'bg-gray-50 border-gray-200 text-gray-500' }} border border-l-0 rounded-r-xl select-none shrink-0 h-10">
                {{ $suffix }}
            </span>
        @endif
    </div>
</div>
