@props([
    'variant' => 'neutral', // 'emerald', 'amber', 'rose', 'sky', 'indigo', 'neutral', 'purple'
    'size' => 'default', // 'xs', 'sm', 'default', 'lg'
    'icon' => null,
    'dot' => false,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $variantClasses = $hp
        ? ([
            'emerald' => 'bg-hpanel-green/10 text-hpanel-green border-hpanel-green/20',
            'amber' => 'bg-amber-50 text-amber-700 border-amber-200/70',
            'rose' => 'bg-hpanel-red/10 text-hpanel-red border-hpanel-red/20',
            'sky' => 'bg-sky-50 text-sky-700 border-sky-200/70',
            'indigo' => 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/20',
            'purple' => 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/20',
            'neutral' => 'bg-gray-100 text-hpanel-muted border-gray-200/90',
        ][$variant] ?? 'bg-gray-100 text-hpanel-muted border-gray-200/90')
        : ([
            'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
            'amber' => 'bg-amber-50 text-amber-700 border-amber-200/80',
            'rose' => 'bg-rose-50 text-rose-700 border-rose-200/80',
            'sky' => 'bg-sky-50 text-sky-700 border-sky-200/80',
            'indigo' => 'bg-indigo-50 text-indigo-700 border-indigo-200/80',
            'purple' => 'bg-purple-50 text-purple-700 border-purple-200/80',
            'neutral' => 'bg-slate-100 text-slate-700 border-slate-200',
        ][$variant] ?? 'bg-slate-100 text-slate-700 border-slate-200');

    $dotClasses = $hp
        ? ([
            'emerald' => 'bg-hpanel-green',
            'amber' => 'bg-amber-500',
            'rose' => 'bg-hpanel-red',
            'sky' => 'bg-sky-500',
            'indigo' => 'bg-hpanel-purple',
            'purple' => 'bg-hpanel-purple',
            'neutral' => 'bg-gray-400',
        ][$variant] ?? 'bg-gray-400')
        : ([
            'emerald' => 'bg-emerald-500',
            'amber' => 'bg-amber-500',
            'rose' => 'bg-rose-500',
            'sky' => 'bg-sky-500',
            'indigo' => 'bg-indigo-500',
            'purple' => 'bg-purple-500',
            'neutral' => 'bg-slate-500',
        ][$variant] ?? 'bg-slate-500');

    $sizeClasses = $hp
        ? ([
            'xs' => 'px-2 py-0.5 text-[11px] gap-1',
            'sm' => 'px-2 py-0.5 text-[10.5px] gap-1',
            'default' => 'px-2 py-0.5 text-[11px] gap-1.5',
            'lg' => 'px-2.5 py-1 text-[12px] gap-1.5',
        ][$size] ?? 'px-2 py-0.5 text-[11px] gap-1.5')
        : ([
            'xs' => 'px-2 py-0.5 text-[11px] gap-1',
            'sm' => 'px-2 py-0.5 text-[10px] gap-1',
            'default' => 'px-2.5 py-1 text-xs gap-1.5',
            'lg' => 'px-3.5 py-1.5 text-sm gap-2',
        ][$size] ?? 'px-2.5 py-1 text-xs gap-1.5');
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center ' . ($hp ? 'font-medium shadow-none ' : 'font-bold shadow-2xs ') . "rounded-full border {$variantClasses} {$sizeClasses}"
]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotClasses }} shrink-0"></span>
    @endif

    @if($icon)
        <i data-lucide="{{ $icon }}" class="w-3.5 h-3.5 shrink-0"></i>
    @endif

    <span>{{ $slot }}</span>
</span>
