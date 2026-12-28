@props([
    'title',
    'value',
    'icon' => null,
    'badge' => null,
    'badgeType' => 'emerald', // 'emerald', 'amber', 'rose', 'sky', 'neutral'
    'description' => null,
    'trend' => null, // 'up', 'down'
    'trendValue' => null,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $badgeClasses = $hp
        ? ([
            'emerald' => 'bg-hpanel-green/10 text-hpanel-green border-hpanel-green/20',
            'amber' => 'bg-amber-50 text-amber-700 border-amber-200/70',
            'rose' => 'bg-hpanel-red/10 text-hpanel-red border-hpanel-red/20',
            'sky' => 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/20',
        ][$badgeType] ?? 'bg-gray-100 text-hpanel-muted border-gray-200/90')
        : ([
            'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
            'amber' => 'bg-amber-50 text-amber-700 border-amber-200/60',
            'rose' => 'bg-rose-50 text-rose-700 border-rose-200/60',
            'sky' => 'bg-sky-50 text-sky-700 border-sky-200/60',
            'neutral' => 'bg-slate-100 text-slate-600 border-slate-200/80',
        ][$badgeType] ?? 'bg-emerald-50 text-emerald-700 border-emerald-200/60');
@endphp

<div {{ $attributes->merge([
    'class' => $hp
        ? "bg-white p-4 rounded-2xl border border-gray-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.02)]"
        : "bg-white p-5 sm:p-6 rounded-2xl sm:rounded-3xl border border-slate-100 shadow-xs hover:shadow-md transition-all duration-200"
]) }}>
    <div class="flex items-center justify-between gap-3 mb-3">
        <span class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-muted normal-case tracking-normal' : 'text-xs font-bold text-slate-500 uppercase tracking-wider' }}">{{ $title }}</span>
        @if($icon)
            <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-purpleLight text-hpanel-purple' : 'w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600' }} flex items-center justify-center shrink-0">
                <i data-lucide="{{ $icon }}" class="{{ $hp ? 'w-4 h-4' : 'w-5 h-5' }}"></i>
            </div>
        @endif
    </div>

    <div class="flex items-baseline gap-2">
        <h3 class="{{ $hp ? 'text-[22px] font-bold text-hpanel-text leading-tight' : 'text-2xl sm:text-3xl font-black text-slate-900' }} tracking-tight">{{ $value }}</h3>
        @if($badge)
            <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full border {{ $badgeClasses }}">
                {{ $badge }}
            </span>
        @endif
    </div>

    @if($description || $trendValue)
        <div class="{{ $hp ? 'mt-1.5 text-[11.5px] text-hpanel-muted' : 'mt-2.5 text-xs text-slate-500' }} flex items-center gap-1.5">
            @if($trendValue)
                <span class="inline-flex items-center gap-0.5 font-semibold {{ $hp ? ($trend === 'down' ? 'text-hpanel-red' : 'text-hpanel-green') : ($trend === 'down' ? 'text-rose-600' : 'text-emerald-600') }}">
                    <i data-lucide="{{ $trend === 'down' ? 'trending-down' : 'trending-up' }}" class="w-3.5 h-3.5"></i>
                    {{ $trendValue }}
                </span>
            @endif
            @if($description)
                <span>{{ $description }}</span>
            @endif
        </div>
    @endif
</div>
