@props([
    'value' => null,
    'required' => false,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<label {{ $attributes->merge(['class' => $hp ? 'block text-[13px] font-semibold text-hpanel-text mb-2' : 'block text-xs font-black text-slate-700 uppercase tracking-wider mb-2']) }}>
    {{ $value ?? $slot }}
    @if($required)
        <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }} font-black ml-0.5">*</span>
    @endif
</label>
