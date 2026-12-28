@props([
    'variant' => 'primary', // 'primary', 'secondary', 'draft', 'danger', 'ghost', 'emerald', 'outline'
    'size' => 'default', // 'sm', 'default', 'lg'
    'icon' => null,
    'iconPosition' => 'left', // 'left', 'right'
    'href' => null,
    'target' => null,
    'loadingTarget' => null,
    'type' => 'button',
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $variantClasses = $hp ? ([
        'primary' => 'bg-hpanel-purple hover:bg-hpanel-purpleHover active:bg-[#4A2BBF] text-white font-semibold shadow-sm border border-hpanel-purple',
        'emerald' => 'bg-[#00B090] hover:bg-[#009B7E] text-white font-semibold shadow-sm border border-[#00B090]',
        'secondary' => 'bg-white hover:bg-gray-50 text-hpanel-text font-semibold border border-gray-200 shadow-[0_1px_2px_rgba(0,0,0,0.02)]',
        'draft' => 'bg-amber-50 hover:bg-amber-100 text-amber-950 border border-amber-300/80 font-semibold shadow-[0_1px_2px_rgba(0,0,0,0.02)]',
        'danger' => 'bg-white hover:bg-[#FDECF1] text-hpanel-red border border-[#F6CBDA] font-semibold shadow-[0_1px_2px_rgba(0,0,0,0.02)]',
        'ghost' => 'bg-white/10 hover:bg-white/20 text-white font-semibold border border-white/20 shadow-[0_1px_2px_rgba(0,0,0,0.02)]',
        'outline' => 'bg-transparent hover:bg-gray-50 text-hpanel-text border border-gray-300 font-semibold',
    ][$variant] ?? 'bg-gray-100 hover:bg-gray-200 text-hpanel-text font-semibold') : ([
        'primary' => 'bg-[#0049B8] hover:bg-[#003580] active:bg-[#00255A] text-white font-bold shadow-md shadow-[#0049B8]/25 hover:shadow-lg border border-[#0049B8]',
        'emerald' => 'bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-md shadow-emerald-600/25 border-emerald-500/30',
        'secondary' => 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold border border-slate-200/80 shadow-2xs',
        'draft' => 'bg-gradient-to-r from-amber-50 to-orange-50/70 hover:from-amber-100 hover:to-orange-100 text-amber-950 border border-amber-300/80 font-extrabold shadow-2xs',
        'danger' => 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold shadow-2xs',
        'ghost' => 'bg-white/10 hover:bg-white/20 text-white font-bold border border-white/20 backdrop-blur-xs shadow-2xs',
        'outline' => 'bg-transparent hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold',
    ][$variant] ?? 'bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold');

    $sizeClasses = $hp ? ([
        'sm' => 'px-3 py-1.5 text-[12px] rounded-lg gap-1.5',
        'default' => 'px-4 py-2 text-[13px] rounded-xl gap-1.5',
        'lg' => 'px-4 py-2.5 text-[13.5px] rounded-xl gap-2',
    ][$size] ?? 'px-4 py-2 text-[13px] rounded-xl gap-1.5') : ([
        'sm' => 'px-3 py-1.5 text-[11px] rounded-lg sm:rounded-xl gap-1.5',
        'default' => 'px-4 sm:px-5 py-2 sm:py-2.5 text-xs uppercase tracking-wider rounded-xl sm:rounded-2xl gap-1.5 sm:gap-2',
        'lg' => 'px-6 sm:px-8 py-2.5 sm:py-3 text-xs uppercase tracking-wider rounded-xl sm:rounded-2xl gap-2 font-black',
    ][$size] ?? 'px-4 sm:px-5 py-2 sm:py-2.5 text-xs uppercase tracking-wider rounded-xl sm:rounded-2xl gap-1.5 sm:gap-2');
@endphp

@if($href)
    <a 
        href="{{ $href }}"
        @if($target) target="{{ $target }}" @endif
        {{ $attributes->merge([
            'class' => "inline-flex items-center justify-center transition-all duration-200 cursor-pointer active:scale-95 disabled:opacity-50 disabled:pointer-events-none select-none {$variantClasses} {$sizeClasses}"
        ]) }}
    >
        @if($icon && $iconPosition === 'left')
            <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0"></i>
        @endif

        <span>{{ $slot }}</span>

        @if($icon && $iconPosition === 'right')
            <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0"></i>
        @endif
    </a>
@else
    <button 
        type="{{ $type }}"
        {{ $attributes->merge([
            'class' => "inline-flex items-center justify-center transition-all duration-200 cursor-pointer active:scale-95 disabled:opacity-50 disabled:pointer-events-none select-none {$variantClasses} {$sizeClasses}"
        ]) }}
    >
        @if($loadingTarget)
            <span wire:loading.remove wire:target="{{ $loadingTarget }}" class="inline-flex items-center gap-1.5 sm:gap-2">
                @if($icon && $iconPosition === 'left')
                    <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0"></i>
                @endif

                <span>{{ $slot }}</span>

                @if($icon && $iconPosition === 'right')
                    <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0"></i>
                @endif
            </span>
            <span wire:loading.flex wire:target="{{ $loadingTarget }}" class="items-center gap-1.5">
                <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i>
                <span>Memproses...</span>
            </span>
        @else
            @if($icon && $iconPosition === 'left')
                <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0"></i>
            @endif

            <span>{{ $slot }}</span>

            @if($icon && $iconPosition === 'right')
                <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0"></i>
            @endif
        @endif
    </button>
@endif
