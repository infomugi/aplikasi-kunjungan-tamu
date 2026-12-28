@props([])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<tbody {{ $attributes->merge(['class' => $hp ? 'divide-y divide-gray-100 font-normal text-[13.5px] text-hpanel-text' : 'divide-y divide-slate-100 font-medium']) }}>
    {{ $slot }}
</tbody>
