@props([
    'label' => null,
    'name' => null,
    'required' => false,
    'icon' => null,
    'indicatorColor' => 'bg-brand-500',
    'badge' => null,
    'hint' => null,
    'counter' => null,
    'maxCount' => null,
    'action' => null,
    'status' => null, // 'success', 'warning', 'error'
    'statusMessage' => null,
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="space-y-1.5 w-full">
    @if($label || $counter !== null || $action || $statusMessage)
        <div class="flex items-center justify-between gap-2">
            @if($label)
                <label @if($name) for="{{ $name }}" @endif class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-[13px] font-semibold text-gray-800' }} flex items-center gap-1.5 select-none">
                    @unless($hp)
                        <span class="w-1.5 h-1.5 rounded-full {{ $indicatorColor }}"></span>
                    @endunless
                    <span>{{ $label }}</span>
                    @if($required)
                        <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }} font-bold">*</span>
                    @endif
                    @if($badge)
                        <span class="ml-1 px-1.5 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-tight {{ $hp ? 'bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20' : 'bg-brand-50 text-brand-500 border border-brand-200/50' }}">{{ $badge }}</span>
                    @endif
                </label>
            @endif

            <div class="flex items-center gap-2.5 ml-auto">
                @if($status === 'success' || ($statusMessage && $status !== 'error'))
                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-600">
                        <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                        <span>{{ $statusMessage ?? 'Available' }}</span>
                    </span>
                @endif

                @if($action)
                    {{ $action }}
                @endif

                @if($counter !== null)
                    <span class="text-[11px] font-medium {{ $maxCount && $counter > ($maxCount * 0.9) ? 'text-amber-600 font-bold' : 'text-gray-400' }}">
                        {{ $counter }}{{ $maxCount ? ' / ' . $maxCount : '' }}
                    </span>
                @endif
            </div>
        </div>
    @endif

    <div class="relative">
        @if($icon)
            <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none flex items-center justify-center z-10">
                <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
            </div>
        @endif

        {{ $slot }}
    </div>

    @if($hint)
        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11.5px] text-gray-400' }} leading-normal">{{ $hint }}</p>
    @endif

    @if($name)
        @error($name)
            <span class="{{ $hp ? 'text-hpanel-red' : 'text-rose-500' }} text-[11.5px] font-medium inline-flex items-center gap-1 mt-1">
                <i data-lucide="alert-circle" class="w-3.5 h-3.5 shrink-0"></i>
                <span>{{ $message }}</span>
            </span>
        @enderror
    @endif
</div>
