@props([
    'label' => null,
    'badge' => null,
    'name' => null,
    'options' => [],
    'value' => null,
])

<div 
    x-data="{ 
        current: @entangle($attributes->wire('model')).live ? @entangle($attributes->wire('model')) : '{{ $value ?? (array_key_first($options) ?? '') }}' 
    }" 
    class="w-full space-y-1.5"
>
    @if($label || $badge)
        <div class="flex items-center justify-between">
            @if($label)
                <label class="text-[13px] font-medium text-gray-700 dark:text-gray-300">{{ $label }}</label>
            @endif
            @if($badge)
                <span class="text-[11px] text-gray-400">{{ $badge }}</span>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-{{ count($options) > 0 ? count($options) : 3 }} gap-1.5 p-1 bg-gray-100/90 dark:bg-gray-800 rounded-xl border border-gray-200/60 dark:border-gray-700/70">
        @foreach($options as $val => $optLabel)
            <button 
                type="button" 
                @click="current = '{{ $val }}'"
                :class="current === '{{ $val }}' 
                    ? 'bg-white dark:bg-gray-900 text-gray-900 dark:text-white shadow-sm font-semibold' 
                    : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white font-medium'"
                class="py-1.5 px-2.5 rounded-lg text-[12.5px] flex items-center justify-center gap-1.5 transition select-none"
            >
                <span 
                    x-show="current === '{{ $val }}'" 
                    class="w-2 h-2 rounded-full bg-brand-500 shrink-0"
                ></span>
                <span>{{ $optLabel }}</span>
            </button>
        @endforeach
    </div>

    @if($name)
        <input type="hidden" name="{{ $name }}" :value="current">
    @endif
</div>
