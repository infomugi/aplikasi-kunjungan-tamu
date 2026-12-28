@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'prefix' => null,
    'prefixBadge' => null,
    'suffix' => null,
    'icon' => null,
    'helper' => null,
    'status' => 'default', // 'default' | 'success' | 'error'
    'statusMessage' => null,
    'required' => false,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
    $id = $attributes->get('id', $name ?? 'input-' . uniqid());
@endphp

<div class="w-full space-y-1.5">
    @if($label || $status === 'success' || $statusMessage)
        <div class="flex items-center justify-between">
            @if($label)
                <label for="{{ $id }}" class="block {{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-[13px] font-medium text-gray-700' }}">
                    {{ $label }}
                    @if($required) <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }}">*</span> @endif
                </label>
            @endif

            @if($status === 'success' || ($statusMessage && $status !== 'error'))
                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-600">
                    <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                    {{ $statusMessage ?? 'Available' }}
                </span>
            @endif
        </div>
    @endif

    <div class="relative flex items-center">
        @if($prefixBadge)
            <div class="h-10 px-3.5 {{ $hp ? 'bg-gray-50 border-gray-200/90 text-hpanel-muted' : 'bg-gray-50 border-gray-200 text-gray-500' }} border border-r-0 rounded-l-xl flex items-center text-[13px] font-medium select-none shrink-0">
                {{ $prefixBadge }}
            </div>
        @endif

        @if($prefix)
            <span class="text-gray-300 font-light text-lg select-none px-2 shrink-0">
                {{ $prefix }}
            </span>
        @endif

        <div class="relative w-full flex items-center">
            @if($icon)
                <span class="absolute left-3.5 text-gray-400 pointer-events-none">
                    <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
                </span>
            @endif

            <input 
                type="{{ $type }}"
                name="{{ $name }}"
                id="{{ $id }}"
                {{ $required ? 'required' : '' }}
                {{ $attributes->merge([
                    'class' => ($hp
                        ? 'w-full h-10 text-[13.5px] text-hpanel-text placeholder:text-gray-400 bg-white border border-gray-200/90 transition focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 shadow-[0_1px_2px_rgba(0,0,0,0.03)] '
                        : 'w-full h-10 text-[13.5px] text-gray-900 placeholder-gray-400 bg-white border border-gray-200 transition focus:outline-none focus:border-brand-500 focus:shadow-focus-coral ') .
                        ($prefixBadge ? 'rounded-r-xl ' : 'rounded-xl ') .
                        ($icon ? 'pl-9 pr-3.5 ' : 'px-3.5 ') .
                        ($suffix ? 'pr-9 ' : '')
                ]) }}
            >

            @if($suffix)
                <span class="absolute right-3 text-gray-400">
                    <i data-lucide="{{ $suffix }}" class="w-4 h-4"></i>
                </span>
            @endif
        </div>
    </div>

    @if($helper)
        <p class="text-[11.5px] text-gray-400">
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
