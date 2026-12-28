@props([
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'max-w-[600px]',
    'onClose' => null,
    'backdropClose' => null,
    'bodyClass' => 'px-6 py-5',
    'fullscreen' => false,
])

@php
    $panelClass = $fullscreen
        ? 'relative bg-white w-full h-full flex flex-col overflow-hidden animate-in fade-in slide-in-from-bottom-2 duration-200'
        : 'relative bg-white w-full flex flex-col rounded-2xl ring-1 ring-black/5 shadow-[0_24px_70px_rgba(20,16,40,0.24)] overflow-hidden animate-in zoom-in-95 duration-150 ' . $maxWidth;
    $panelClass .= $fullscreen ? '' : ' max-h-[90vh]';
@endphp

<div class="fixed inset-0 z-50 !mt-0 {{ $fullscreen ? '' : 'overflow-y-auto' }}">
    <div @if($backdropClose) wire:click="{{ $backdropClose }}" @endif
        class="fixed inset-0 bg-black/40 backdrop-blur-[2px] animate-in fade-in duration-150"></div>

    <div class="{{ $fullscreen ? 'relative h-full w-full' : 'relative min-h-full flex items-center justify-center p-4' }}">
        <div {{ $attributes->class([$panelClass]) }}>
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 shrink-0 {{ $fullscreen ? 'px-5 sm:px-8 py-4 bg-white' : 'px-6 pt-5 pb-4' }}">
                <div class="min-w-0">
                    @if($title)
                        <h3 class="text-[17px] font-semibold text-hpanel-text leading-snug tracking-[-0.01em]">{{ $title }}</h3>
                    @endif
                    @if($subtitle)
                        <p class="text-[13px] text-hpanel-muted mt-1">{{ $subtitle }}</p>
                    @endif
                </div>
                @if($onClose)
                    <button type="button" wire:click="{{ $onClose }}"
                        class="w-8 h-8 -mr-1 rounded-lg text-gray-400 hover:text-hpanel-text hover:bg-gray-100 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                        aria-label="Tutup">
                        <i data-lucide="x" class="w-[18px] h-[18px]"></i>
                    </button>
                @endif
            </div>

            <div class="{{ $bodyClass }} {{ $fullscreen ? 'flex-1 min-h-0' : '' }} overflow-y-auto">{{ $slot }}</div>

            @isset($footer)
                <div class="border-t border-gray-100 shrink-0 {{ $fullscreen ? 'px-5 sm:px-8 py-3.5 bg-white' : 'px-6 py-4' }}">{{ $footer }}</div>
            @endisset
        </div>
    </div>
</div>
