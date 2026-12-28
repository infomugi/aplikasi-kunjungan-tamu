@props([
    'label' => null,
    'name' => null,
    'options' => [],
    'prefixBadge' => null,
    'helper' => null,
    'required' => false,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
    $id = $attributes->get('id', $name ?? 'select-' . uniqid());
@endphp

<div class="w-full space-y-1.5">
    @if($label)
        <label for="{{ $id }}" class="block {{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-[13px] font-medium text-gray-700 dark:text-gray-300' }}">
            {{ $label }}
            @if($required) <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span> @endif
        </label>
    @endif

    <div class="relative flex items-center">
        @if($prefixBadge)
            <div class="h-10 px-3.5 {{ $hp ? 'bg-gray-50 border-gray-200/90 text-hpanel-muted' : 'bg-gray-50 dark:bg-gray-800/90 border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400' }} border border-r-0 rounded-l-xl flex items-center text-[13px] font-medium select-none shrink-0">
                {{ $prefixBadge }}
            </div>
        @endif

        <div class="relative flex-1">
            <select 
                name="{{ $name }}"
                id="{{ $id }}"
                {{ $required ? 'required' : '' }}
                {{ $attributes->merge([
                    'class' => ($hp
                        ? 'custom-select w-full h-10 pl-3.5 pr-9 text-[13.5px] font-medium text-hpanel-text bg-white border border-gray-200/90 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 transition cursor-pointer shadow-[0_1px_2px_rgba(0,0,0,0.03)] '
                        : 'custom-select w-full h-10 pl-3.5 pr-9 text-[13.5px] font-medium text-gray-800 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 focus:outline-none focus:border-brand-500 focus:shadow-focus-coral transition cursor-pointer ') .
                        ($prefixBadge ? 'rounded-r-xl' : 'rounded-xl')
                ]) }}
            >
                @if(!empty($options))
                    @foreach($options as $val => $optLabel)
                        <option value="{{ $val }}">{{ $optLabel }}</option>
                    @endforeach
                @else
                    {{ $slot }}
                @endif
            </select>

            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-400">
                <i data-lucide="chevrons-up-down" class="w-3.5 h-3.5"></i>
            </div>
        </div>
    </div>

    @if($helper)
        <p class="text-[11.5px] text-gray-400 dark:text-gray-500">
            {{ $helper }}
        </p>
    @endif

    @if($name)
        @error($name)
            <p class="text-[11.5px] text-rose-500 font-medium inline-flex items-center gap-1">
                <i data-lucide="alert-circle" class="w-3 h-3"></i>
                {{ $message }}
            </p>
        @enderror
    @endif
</div>
