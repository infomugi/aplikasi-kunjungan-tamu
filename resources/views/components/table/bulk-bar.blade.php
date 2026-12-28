@props([
    'count' => 0,
    'label' => 'item dipilih',
    'resetAction' => 'resetSelection'
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    $shell = $hp
        ? 'px-4 py-2.5 bg-hpanel-purpleLight border border-hpanel-purple/20 text-hpanel-text rounded-xl shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3 animate-in fade-in slide-in-from-bottom-3 duration-200 sticky bottom-4 z-40'
        : 'p-3.5 sm:p-4 bg-slate-900/95 backdrop-blur-md text-white rounded-2xl sm:rounded-3xl shadow-2xl flex flex-col sm:flex-row items-center justify-between gap-3 animate-in fade-in slide-in-from-bottom-3 duration-200 border border-slate-800 ring-1 ring-white/10 sticky bottom-4 z-40';
@endphp

@if($count > 0)
    <div {{ $attributes->merge(['class' => $shell]) }}>
        <div class="flex items-center gap-3 shrink-0">
            <span class="w-7 h-7 rounded-full {{ $hp ? 'bg-hpanel-purple text-white font-semibold text-[11px]' : 'bg-gradient-to-br from-indigo-500 to-indigo-600 ring-indigo-400/30 text-white font-black text-xs ring-2' }} flex items-center justify-center shrink-0 shadow-sm">
                {{ $count }}
            </span>
            <div class="whitespace-nowrap">
                <p class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-black text-white' }} leading-tight">{{ $count }} {{ $label }}</p>
                <p class="{{ $hp ? 'text-[11px] text-hpanel-muted font-normal' : 'text-[10px] text-slate-400 font-medium' }} leading-snug">Pilih aksi massal</p>
            </div>
        </div>

        <div class="flex items-center gap-1.5 flex-wrap justify-end">
            {{ $slot }}

            @if($resetAction)
                <div class="h-5 w-[1px] {{ $hp ? 'bg-hpanel-purple/20' : 'bg-slate-800' }} mx-1 hidden sm:block"></div>
                <button 
                    type="button" 
                    wire:click="{{ $resetAction }}" 
                    class="{{ $hp ? 'p-2 text-hpanel-purple hover:text-hpanel-text hover:bg-white/70 rounded-lg text-[12px] font-medium' : 'p-2 text-slate-400 hover:text-white hover:bg-slate-800 rounded-xl text-xs font-semibold' }} transition-all cursor-pointer flex items-center gap-1"
                    title="Batalkan Pilihan"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                    <span class="hidden md:inline {{ $hp ? 'text-[12px]' : 'text-[11px]' }}">Batal</span>
                </button>
            @endif
        </div>
    </div>
@endif
