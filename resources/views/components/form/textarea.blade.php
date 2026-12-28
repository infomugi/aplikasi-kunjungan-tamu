@props([
    'name' => null,
    'rows' => 3,
    'size' => 'default', // 'sm', 'default', 'lg'
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $sizeClasses = [
        'sm' => 'px-3 py-2 text-[12px] rounded-lg',
        'default' => 'px-3.5 py-2.5 text-[13px] rounded-xl',
        'lg' => 'px-4 py-3 text-[14.5px] rounded-2xl',
    ][$size] ?? 'px-3.5 py-2.5 text-[13px] rounded-xl';
@endphp

<textarea 
    @if($name) name="{{ $name }}" id="{{ $name }}" @endif
    rows="{{ $rows }}"
    {{ $attributes->merge([
        'class' => ($hp
            ? "w-full bg-white hover:border-gray-300 focus:bg-white border border-gray-200/90 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text placeholder:text-gray-400 shadow-[0_1px_2px_rgba(0,0,0,0.03)] transition-all duration-150 leading-relaxed resize-y {$sizeClasses}"
            : "w-full bg-white hover:border-gray-300 focus:bg-white border border-gray-200 focus:border-brand-500 focus:shadow-focus-coral focus:outline-none text-gray-900 font-medium placeholder:font-normal placeholder:text-gray-400 shadow-btn-light transition-all duration-150 leading-relaxed resize-y {$sizeClasses}")
    ]) }}
></textarea>
