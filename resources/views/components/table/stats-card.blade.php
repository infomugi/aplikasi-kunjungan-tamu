@props([
    'title' => '',
    'value' => '0',
    'unit' => '',
    'subtitle' => '',
    'icon' => 'bar-chart-2',
    'color' => 'indigo', // indigo, emerald, amber, cyan, rose, slate
    'active' => false,
    'pulse' => false,
    'loadingTarget' => null,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $colorMap = [
        'idds' => [
            'iconBg' => 'bg-[#EDF8FF] text-[#0049B8] group-hover:bg-[#0049B8] group-hover:text-white',
            'valueText' => 'text-slate-900',
            'activeBorder' => 'border-[#0049B8] ring-1 ring-[#0049B8]/20 bg-[#EDF8FF]/30',
            'hoverBorder' => 'hover:border-[#0049B8]/40 hover:shadow-sm',
            'pulse' => 'bg-[#0049B8]',
            'accent' => 'bg-[#0049B8]',
        ],
        'indigo' => [
            'iconBg' => 'bg-[#EDF8FF] text-[#0049B8] group-hover:bg-[#0049B8] group-hover:text-white',
            'valueText' => 'text-slate-900',
            'activeBorder' => 'border-[#0049B8] ring-1 ring-[#0049B8]/20 bg-[#EDF8FF]/30',
            'hoverBorder' => 'hover:border-[#0049B8]/40 hover:shadow-sm',
            'pulse' => 'bg-[#0049B8]',
            'accent' => 'bg-[#0049B8]',
        ],
        'emerald' => [
            'iconBg' => 'bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white',
            'valueText' => 'text-emerald-700',
            'activeBorder' => 'border-emerald-500/90 ring-1 ring-emerald-500/20 bg-emerald-50/30',
            'hoverBorder' => 'hover:border-emerald-300 hover:shadow-sm',
            'pulse' => 'bg-emerald-500',
            'accent' => 'bg-emerald-600',
        ],
        'amber' => [
            'iconBg' => 'bg-amber-50 text-amber-600 group-hover:bg-amber-600 group-hover:text-white',
            'valueText' => 'text-amber-700',
            'activeBorder' => 'border-amber-500/90 ring-1 ring-amber-500/20 bg-amber-50/30',
            'hoverBorder' => 'hover:border-amber-300 hover:shadow-sm',
            'pulse' => 'bg-amber-500',
            'accent' => 'bg-amber-600',
        ],
        'cyan' => [
            'iconBg' => 'bg-cyan-50 text-cyan-600 group-hover:bg-cyan-600 group-hover:text-white',
            'valueText' => 'text-slate-900',
            'activeBorder' => 'border-cyan-500/90 ring-1 ring-cyan-500/20 bg-cyan-50/30',
            'hoverBorder' => 'hover:border-cyan-300 hover:shadow-sm',
            'pulse' => 'bg-cyan-500',
            'accent' => 'bg-cyan-600',
        ],
        'rose' => [
            'iconBg' => 'bg-rose-50 text-rose-600 group-hover:bg-rose-600 group-hover:text-white',
            'valueText' => 'text-rose-700',
            'activeBorder' => 'border-rose-500/90 ring-1 ring-rose-500/20 bg-rose-50/30',
            'hoverBorder' => 'hover:border-rose-300 hover:shadow-sm',
            'pulse' => 'bg-rose-500',
            'accent' => 'bg-rose-600',
        ],
        'slate' => [
            'iconBg' => 'bg-slate-100 text-slate-600 group-hover:bg-slate-800 group-hover:text-white',
            'valueText' => 'text-slate-900',
            'activeBorder' => 'border-slate-500/90 ring-1 ring-slate-500/20 bg-slate-50',
            'hoverBorder' => 'hover:border-slate-300 hover:shadow-sm',
            'pulse' => 'bg-slate-500',
            'accent' => 'bg-slate-600',
        ],
    ];

    $c = $colorMap[$color] ?? $colorMap['indigo'];

    $hpAccent = [
        'idds' => 'text-hpanel-purple',
        'indigo' => 'text-hpanel-purple',
        'emerald' => 'text-hpanel-green',
        'amber' => 'text-hpanel-text',
        'cyan' => 'text-hpanel-text',
        'rose' => 'text-hpanel-red',
        'slate' => 'text-hpanel-text',
    ][$color] ?? 'text-hpanel-text';

    $borderClass = $hp
        ? ($active ? 'border-hpanel-purple/60 ring-2 ring-hpanel-purple/10' : 'border-gray-200/90 hover:border-gray-300')
        : ($active ? $c['activeBorder'] : 'border-slate-200/80 bg-white hover:border-slate-300');

    $shell = $hp
        ? "relative rounded-2xl px-4 py-3.5 border bg-white shadow-[0_1px_2px_rgba(0,0,0,0.02)] transition-colors duration-150 cursor-pointer group select-none overflow-hidden"
        : "relative rounded-2xl p-3 sm:p-3.5 border shadow-2xs {$c['hoverBorder']} hover:-translate-y-0.5 transition-all duration-150 cursor-pointer group select-none overflow-hidden";
@endphp

<div {{ $attributes->merge(['class' => $shell . ' ' . $borderClass]) }}>
    <!-- Active Indicator Bar -->
    @if($active && !$hp)
        <div class="absolute top-0 left-0 right-0 h-1 {{ $c['accent'] }}"></div>
    @endif

    <!-- Skeleton Loading Shimmer Overlay -->
    @if($loadingTarget)
        <div wire:loading.delay.shorter wire:target="{{ $loadingTarget }}" class="absolute inset-0 bg-slate-100/90 backdrop-blur-[2px] z-10 p-3 flex flex-col justify-between animate-pulse">
            <div class="flex items-center justify-between">
                <div class="h-2.5 w-14 bg-slate-300 rounded"></div>
                <div class="w-6 h-6 rounded-lg bg-slate-300"></div>
            </div>
            <div class="h-5 w-10 bg-slate-300 rounded mt-1"></div>
            <div class="h-2 w-20 bg-slate-200 rounded mt-0.5"></div>
        </div>
    @endif

    <div class="flex items-center justify-between gap-2">
        <span class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-muted normal-case tracking-normal truncate' : 'text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate' }}">{{ $title }}</span>
        @unless($hp)
        <div class="w-7 h-7 rounded-xl {{ $c['iconBg'] }} flex items-center justify-center group-hover:scale-105 transition-all duration-150 relative shrink-0 shadow-2xs">
            @if($pulse)
                <span class="w-1.5 h-1.5 rounded-full {{ $c['pulse'] }} absolute top-1 right-1 animate-pulse"></span>
            @endif
            <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 transition-transform"></i>
        </div>
        @endunless
    </div>
    
    <div class="flex items-baseline gap-1 {{ $hp ? 'mt-0.5' : 'mt-1' }}">
        <span class="{{ $hp ? "text-[22px] font-bold {$hpAccent} tracking-tight" : "text-xl font-extrabold {$c['valueText']}" }} leading-none">{{ $value }}</span>
        @if($unit)
            <span class="{{ $hp ? 'text-[11px] font-medium text-hpanel-muted' : 'text-[11px] font-bold text-slate-400' }}">{{ $unit }}</span>
        @endif
    </div>

    @if($subtitle)
        <p class="{{ $hp ? 'text-[11px] text-hpanel-muted mt-1 font-normal' : 'text-[10px] text-slate-400 mt-1 font-medium' }} truncate leading-tight">
            {{ $subtitle }}
        </p>
    @endif
</div>
