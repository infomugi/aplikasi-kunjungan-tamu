@props([])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<thead {{ $attributes->merge(['class' => $hp ? 'bg-white text-[12.5px] font-medium text-hpanel-muted normal-case tracking-normal border-b border-gray-200/80 sticky top-0 z-10' : 'bg-slate-50/90 text-[10px] uppercase font-black tracking-wider text-slate-400 border-b border-slate-200/80 sticky top-0 z-10 backdrop-blur-xs']) }}>
    {{ $slot }}
</thead>
