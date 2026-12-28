@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'description' => null,
    'checked' => false,
    'size' => 'default', // sm, default, lg
    'type' => 'checkbox', // checkbox, radio, toggle
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
    $inputId = $id ?? $name ?? 'input-' . \Illuminate\Support\Str::random(8);
@endphp

@if($type === 'toggle')
    <label for="{{ $inputId }}" class="relative inline-flex items-start gap-3.5 cursor-pointer select-none group">
        <div class="relative shrink-0 mt-0.5">
            <input 
                type="checkbox" 
                id="{{ $inputId }}" 
                @if($name) name="{{ $name }}" @endif
                {{ $attributes->merge(['class' => 'sr-only peer']) }}
            >
            <div class="w-10 h-6 bg-gray-200 group-hover:bg-gray-300 {{ $hp ? 'peer-focus:ring-hpanel-purple/20 peer-checked:bg-hpanel-purple' : 'peer-focus:ring-brand-500/20 peer-checked:bg-brand-500' }} peer-focus:outline-none peer-focus:ring-2 rounded-full peer peer-checked:after:translate-x-4 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-transform after:duration-200 after:shadow-sm transition-colors duration-200"></div>
        </div>
        @if($label || $description || $slot->isNotEmpty())
            <div class="space-y-0.5 min-w-0">
                @if($label)
                    <span class="block text-[13px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-gray-800 group-hover:text-gray-900' }} transition-colors">{{ $label }}</span>
                @endif
                @if($description)
                    <p class="text-[11.5px] {{ $hp ? 'text-hpanel-muted' : 'text-gray-400' }} font-normal leading-normal">{{ $description }}</p>
                @endif
                {{ $slot }}
            </div>
        @endif
    </label>
@else
    <label for="{{ $inputId }}" class="relative inline-flex items-start gap-2.5 cursor-pointer select-none group">
        <input 
            type="{{ $type }}" 
            id="{{ $inputId }}" 
            @if($name) name="{{ $name }}" @endif
            {{ $attributes->merge([
                'class' => $hp
                    ? ($type === 'radio' ? 'w-4 h-4 accent-hpanel-purple focus:ring-hpanel-purple mt-0.5 cursor-pointer' : 'h-checkbox mt-0.5')
                    : "w-4 h-4 rounded text-brand-500 accent-[#f2633a] focus:ring-brand-500 focus:ring-offset-0 bg-white border-gray-300 transition duration-150 cursor-pointer shadow-btn-light mt-0.5"
            ]) }}
        >
        @if($label || $description || $slot->isNotEmpty())
            <div class="space-y-0.5 min-w-0">
                @if($label)
                    <span class="block text-[13px] font-medium {{ $hp ? 'text-hpanel-text' : 'text-gray-800 group-hover:text-gray-900' }} transition-colors leading-tight">{{ $label }}</span>
                @endif
                @if($description)
                    <p class="text-[11.5px] {{ $hp ? 'text-hpanel-muted' : 'text-gray-400' }} font-normal leading-normal">{{ $description }}</p>
                @endif
                {{ $slot }}
            </div>
        @endif
    </label>
@endif
