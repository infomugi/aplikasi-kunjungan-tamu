@props([
    'selected' => false,
    'striped' => false
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $stateClass = $selected
        ? ($hp ? 'bg-hpanel-purpleLight/60 hover:bg-hpanel-purpleLight/80' : 'bg-[#EDF8FF]/60 hover:bg-[#EDF8FF]/80')
        : ($striped
            ? ($hp ? 'odd:bg-[#FAFAFA] hover:bg-[#F4F5F8]' : 'odd:bg-slate-50/40 hover:bg-slate-50/80')
            : ($hp ? 'hover:bg-[#FAFBFD]' : 'hover:bg-slate-50/80'));
@endphp

<tr {{ $attributes->merge(['class' => 'group/tr border-b ' . ($hp ? 'border-gray-100' : 'border-slate-100') . ' last:border-b-0 transition-colors duration-150 ' . $stateClass]) }}>
    {{ $slot }}
</tr>
