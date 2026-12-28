@props([
    'title' => 'Formulir',
    'subtitle' => null,
    'badge' => null,
    'backUrl' => null,
    'backTitle' => 'Kembali',
    'icon' => 'file-text',
])

@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div {{ $attributes->merge(['class' => $hp ? 'relative' : 'relative bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-6 lg:p-7 border border-slate-200/80 shadow-xs overflow-hidden flex flex-col md:flex-row md:items-center justify-between gap-4']) }}>
    @unless($hp)
    <!-- Soft Dynamic Ambient Lighting in Header -->
    <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full blur-3xl pointer-events-none opacity-40" style="background-color: var(--cms-primary);"></div>
    <div class="absolute right-32 -bottom-16 w-48 h-48 rounded-full blur-2xl pointer-events-none opacity-20" style="background-color: var(--cms-accent);"></div>
    @endunless

    <div class="relative z-10 flex items-center gap-3.5 sm:gap-4.5 min-w-0">
        @if($backUrl)
            <a 
                href="{{ $backUrl }}" 
                wire:navigate
                class="w-10 h-10 sm:w-11 sm:h-11 {{ $hp ? 'rounded-lg bg-white hover:bg-[#FAFBFD] text-hpanel-muted hover:text-hpanel-text border-gray-200/90' : 'rounded-xl sm:rounded-2xl bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200 shadow-2xs' }} flex items-center justify-center transition-all cursor-pointer shrink-0 border active:scale-95"
                title="{{ $backTitle }}"
            >
                <i data-lucide="arrow-left" class="w-4 h-4 sm:w-5 sm:h-5"></i>
            </a>
        @endif
        
        <div class="min-w-0">
            @if($badge)
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full mb-1.5 border {{ $hp ? 'text-[11px] font-medium normal-case tracking-normal bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/20' : 'text-[10px] sm:text-[11px] font-black uppercase tracking-wider' }}" @unless($hp) style="background-color: var(--cms-light); color: var(--cms-primary); border-color: var(--cms-border-light);" @endunless>
                    <span class="w-1.5 h-1.5 rounded-full animate-pulse {{ $hp ? 'bg-hpanel-purple' : '' }}" @unless($hp) style="background-color: var(--cms-primary);" @endunless></span>
                    <span>{{ $badge }}</span>
                </div>
            @endif
            <h1 class="{{ $hp ? 'text-[22px] sm:text-[24px] font-bold text-hpanel-text tracking-tight leading-tight' : 'text-xl sm:text-2xl lg:text-3xl font-black text-slate-900 tracking-tight leading-tight' }}">
                {{ $title }}
            </h1>
            @if($subtitle)
                <p class="{{ $hp ? 'text-[12.5px] text-hpanel-muted font-normal mt-0.5' : 'text-xs sm:text-sm text-slate-500 font-medium mt-1' }} hidden sm:block max-w-2xl leading-relaxed">
                    {{ $subtitle }}
                </p>
            @endif
        </div>
    </div>

    @if(isset($actions))
        <div class="{{ $hp ? 'relative z-10 flex items-center gap-2 justify-end flex-wrap' : 'relative z-10 flex items-center gap-2 sm:gap-3 self-stretch sm:self-auto justify-end flex-wrap pt-3 sm:pt-0 border-t border-slate-100 sm:border-0' }}">
            {{ $actions }}
        </div>
    @endif
</div>
