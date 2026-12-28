@props([
    'count' => 0,
    'label' => 'selected',
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div 
    x-data="{ count: {{ $count }} }"
    x-show="count > 0"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-y-10"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-10"
    class="fixed bottom-6 left-1/2 transform -translate-x-1/2 z-40 flex items-center gap-4 px-5 py-3 rounded-2xl shadow-2xl select-none {{ $hp ? 'bg-hpanel-purpleLight text-hpanel-text border border-hpanel-purple/20' : 'bg-gray-900 dark:bg-white text-white dark:text-gray-900 border border-gray-700 dark:border-gray-200' }}"
>
    <div class="flex items-center gap-2">
        <span class="w-5 h-5 rounded-full {{ $hp ? 'bg-hpanel-purple' : 'bg-brand-500' }} text-white flex items-center justify-center text-[10px] font-bold" x-text="count">
            {{ $count }}
        </span>
        <span class="{{ $hp ? 'text-[13px] font-semibold' : 'text-[13px] font-medium' }}" x-text="count + ' ' + '{{ $label }}'">
            {{ $count }} {{ $label }}
        </span>
    </div>

    <div class="w-px h-4 {{ $hp ? 'bg-hpanel-purple/20' : 'bg-gray-700 dark:bg-gray-300' }}"></div>

    <div class="flex items-center gap-2">
        {{ $slot }}
    </div>
</div>
