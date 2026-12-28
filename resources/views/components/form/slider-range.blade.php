@props([
    'label' => null,
    'name' => null,
    'min' => 0,
    'max' => 100,
    'step' => 1,
    'value' => 50,
    'unit' => 'GB',
    'extraCostPerUnit' => 0.1, // $ per unit
])

<div 
    x-data="{ 
        val: @entangle($attributes->wire('model')).live ? @entangle($attributes->wire('model')) : {{ $value }} 
    }" 
    class="p-3.5 rounded-2xl bg-gray-50/80 dark:bg-gray-800/50 border border-gray-200/70 dark:border-gray-700/60 space-y-3"
>
    <div class="flex items-center justify-between">
        @if($label)
            <span class="text-[12.5px] font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>
        @endif
        <span class="text-[12px] font-semibold px-2 py-0.5 rounded-md bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-brand-500">
            <span x-text="val"></span> {{ $unit }}
            @if($extraCostPerUnit > 0)
                (+<span x-text="'$' + Math.round(val * {{ $extraCostPerUnit }} * 10) / 10"></span>/mo)
            @endif
        </span>
    </div>

    <input 
        type="range" 
        name="{{ $name }}"
        min="{{ $min }}" 
        max="{{ $max }}" 
        step="{{ $step }}" 
        x-model="val"
        class="coral-slider w-full cursor-pointer"
    >

    {{ $slot }}
</div>
