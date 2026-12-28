@props([
    'label' => null,
    'description' => null,
    'badge' => null,
    'name' => null,
    'checked' => false,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div 
    x-data="{ 
        state: @entangle($attributes->wire('model')).live ? @entangle($attributes->wire('model')) : {{ $checked ? 'true' : 'false' }} 
    }" 
    class="flex items-center justify-between gap-3 select-none"
>
    <div>
        <div class="flex items-center gap-2">
            @if($label)
                <span class="text-[13.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-gray-800 dark:text-gray-200' }}">{{ $label }}</span>
            @endif
            @if($badge)
                <span class="px-2 py-0.5 text-[10.5px] font-semibold rounded-md {{ $hp ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'bg-brand-50 dark:bg-brand-500/15 text-brand-500' }}">
                    {{ $badge }}
                </span>
            @endif
        </div>
        @if($description)
            <p class="text-[12px] {{ $hp ? 'text-hpanel-muted' : 'text-gray-400 dark:text-gray-500' }} mt-0.5">{{ $description }}</p>
        @endif
    </div>

    <button 
        type="button" 
        @click="state = !state"
        :aria-pressed="state"
        :class="state ? '{{ $hp ? 'bg-hpanel-purple' : 'bg-brand-500' }}' : 'bg-gray-200 dark:bg-gray-700'"
        class="w-9 h-5 rounded-full p-0.5 flex items-center shrink-0 transition-colors duration-200 focus:outline-none focus-visible:ring-2 {{ $hp ? 'focus-visible:ring-hpanel-purple/30' : 'focus-visible:ring-brand-500/30' }}"
    >
        <span 
            :class="state ? 'translate-x-4' : 'translate-x-0'"
            class="toggle-dot w-4 h-4 rounded-full bg-white shadow-sm transform transition-transform"
        ></span>
    </button>

    @if($name)
        <input type="hidden" name="{{ $name }}" :value="state ? 1 : 0">
    @endif
</div>
