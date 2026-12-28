@props([
    'items' => [],
])

@php
    $hp = \App\Support\TemaPanel::hostinger();

    // Bar pill sub-tab (Fase 6). Sengaja TANPA state Livewire: `sub` dibaca dari
    // scope Alpine induk (`x-data="{ sub: ... }"` pada pembungkus panel), jadi ganti
    // sub-tab tidak mengirim request dan semua `wire:model` tetap ter-mount.
    // `cari` (scope akar) memaksa semua panel tampil supaya hasil pencarian di
    // sub-tab lain tidak tersembunyi.
    $wadah = $hp
        ? 'flex items-center gap-1 overflow-x-auto scrollbar-none pb-0.5'
        : 'flex items-center gap-1.5 overflow-x-auto scrollbar-none pb-0.5';

    $pill = $hp
        ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium transition-colors shrink-0 whitespace-nowrap cursor-pointer border '
        : 'px-3 py-1.5 rounded-xl text-[11px] font-bold uppercase tracking-wider transition-all shrink-0 whitespace-nowrap cursor-pointer border ';

    $aktif = $hp
        ? 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/25'
        : 'text-white border-transparent';

    $diam = $hp
        ? 'bg-white text-gray-500 border-gray-200 hover:text-hpanel-text hover:border-gray-300'
        : 'bg-slate-50 text-slate-500 border-slate-200 hover:text-slate-800 hover:bg-slate-100';
@endphp

@if(count($items) > 1)
    <div class="{{ $wadah }}">
        <span class="{{ $hp ? 'text-[11px] font-semibold text-gray-400 shrink-0 pr-0.5' : 'text-[10px] font-black uppercase tracking-wider text-slate-400 shrink-0 pr-0.5' }}">Bagian:</span>
        @foreach($items as $k => $label)
            <button
                type="button"
                x-on:click="sub = '{{ $k }}'"
                x-bind:class="sub === '{{ $k }}' || cari !== '' ? @js($aktif) : @js($diam)"
                class="{{ $pill }}"
            >{{ $label }}</button>
        @endforeach
        <span
            x-show="cari !== ''"
            x-cloak
            class="{{ $hp ? 'text-[11px] text-gray-400 shrink-0 pl-1' : 'text-[10px] font-semibold text-slate-400 shrink-0 pl-1' }}"
        >semua bagian ditampilkan</span>
    </div>
@endif
