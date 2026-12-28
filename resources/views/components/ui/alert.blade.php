@props([
    'type' => 'info', // 'info', 'success', 'warning', 'danger'
    'title' => null,
    'icon' => null,
    'dismissible' => false,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $typeClasses = $hp
        ? ([
            'info' => 'bg-white border-hpanel-purple/25 text-hpanel-text',
            'success' => 'bg-white border-hpanel-green/25 text-hpanel-text',
            'warning' => 'bg-white border-amber-200 text-hpanel-text',
            'danger' => 'bg-white border-hpanel-red/25 text-hpanel-text',
        ][$type] ?? 'bg-white border-gray-200/90 text-hpanel-text')
        : ([
            'info' => 'bg-sky-50/80 border-sky-200 text-sky-900',
            'success' => 'bg-emerald-50/80 border-emerald-200 text-emerald-900',
            'warning' => 'bg-amber-50/80 border-amber-200 text-amber-900',
            'danger' => 'bg-rose-50/80 border-rose-200 text-rose-900',
        ][$type] ?? 'bg-sky-50/80 border-sky-200 text-sky-900');

    $iconClasses = $hp
        ? ([
            'info' => 'text-hpanel-purple',
            'success' => 'text-hpanel-green',
            'warning' => 'text-amber-500',
            'danger' => 'text-hpanel-red',
        ][$type] ?? 'text-hpanel-purple')
        : '';

    $defaultIcons = [
        'info' => 'info',
        'success' => 'check-circle',
        'warning' => 'alert-triangle',
        'danger' => 'alert-circle',
    ];

    $iconName = $icon ?? ($defaultIcons[$type] ?? 'info');
@endphp

<div 
    x-data="{ open: true }" 
    x-show="open" 
    {{ $attributes->merge([
        'class' => ($hp ? 'p-3.5 rounded-xl shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl shadow-2xs') . " border flex items-start gap-3 {$typeClasses}"
    ]) }}
>
    <div class="shrink-0 mt-0.5 {{ $iconClasses }}">
        <i data-lucide="{{ $iconName }}" class="{{ $hp ? 'w-4 h-4' : 'w-5 h-5' }}"></i>
    </div>

    <div class="flex-1 {{ $hp ? 'text-[12.5px]' : 'text-xs sm:text-sm' }}">
        @if($title)
            <h4 class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'font-bold' }} mb-0.5 leading-tight">{{ $title }}</h4>
        @endif
        <div class="{{ $hp ? 'text-hpanel-muted leading-relaxed' : 'leading-relaxed opacity-90' }}">
            {{ $slot }}
        </div>
    </div>

    @if($dismissible)
        <button 
            type="button" 
            x-on:click="open = false" 
            class="shrink-0 {{ $hp ? 'text-gray-400 hover:text-hpanel-text' : 'opacity-60 hover:opacity-100' }} transition-opacity p-0.5 cursor-pointer"
        >
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    @endif
</div>
