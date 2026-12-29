{{-- Dropdown dengan pencarian. Pemakaiannya sama dengan x-form.select dan wajib memakai wire:model. Perilakunya di resources/js/pilih-cari.js. --}}
@props(['name'])
@php
    $hp = \App\Support\TemaPanel::hostinger();
    $id = 'pilih-'.str_replace('.', '-', $name);
    $fokus = $hp ? 'focus-visible:border-hpanel-purple focus-visible:ring-2 focus-visible:ring-hpanel-purple/10' : 'focus-visible:border-brand-500 focus-visible:shadow-focus-coral';
@endphp
<div x-data="pilihCari(@js($attributes->wire('model')->value()))" x-on:click.outside="tutup(false)" class="relative w-full">
    <select x-ref="select" name="{{ $name }}" id="{{ $name }}" tabindex="-1" aria-hidden="true" x-on:focus="$refs.tombol.focus({ preventScroll: true })" {{ $attributes->merge(['class' => 'sr-only !w-full !h-full !m-0 pointer-events-none']) }}>{{ $slot }}</select>

    <div wire:ignore>
        <button type="button" x-ref="tombol" data-pilih aria-haspopup="listbox" x-bind:aria-expanded="buka" x-bind:aria-label="label + ': ' + terpilih.teks" x-bind:disabled="mati"
            x-on:click="buka ? tutup() : tampilkan()" x-on:keydown.down.prevent="tampilkan()" x-on:keydown.up.prevent="tampilkan()" x-on:keydown="ketik($event)"
            class="relative w-full h-10 pl-3.5 pr-9 rounded-xl border border-gray-200 bg-white text-left text-[13.5px] font-medium transition hover:border-gray-300 focus:outline-none disabled:bg-slate-50 disabled:cursor-not-allowed {{ $fokus }}">
            <span class="block truncate" x-text="terpilih.teks" x-bind:class="mati ? 'text-slate-500' : 'text-slate-900'"></span>
            <span aria-hidden="true" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400"><i data-lucide="chevrons-up-down" class="w-3.5 h-3.5"></i></span>
        </button>

        {{-- popover berada di lapisan teratas, jadi tidak terpotong dialog. --}}
        <div x-ref="panel" popover="manual" x-bind:style="gaya" x-on:keydown.escape.prevent.stop="tutup()" x-on:keydown.tab="tutup()"
            class="fixed inset-auto m-0 p-0 overflow-hidden rounded-xl border border-slate-200 bg-white text-slate-900 shadow-lg [&:popover-open]:flex flex-col">
            <div class="p-2 border-b border-slate-100 shrink-0">
                <input x-ref="cari" type="text" x-model="cari" role="combobox" aria-expanded="true" aria-autocomplete="list" aria-controls="{{ $id }}" x-bind:aria-label="'Cari ' + label" x-bind:aria-activedescendant="hasil.length ? '{{ $id }}-' + aktif : null"
                    autocomplete="off" spellcheck="false" placeholder="Ketik untuk mencari"
                    x-on:input.stop x-on:change.stop x-on:keydown.down.prevent="pindah(1)" x-on:keydown.up.prevent="pindah(-1)" x-on:keydown.enter.prevent.stop="ambil(hasil[aktif])"
                    class="w-full h-9 px-3 rounded-lg border border-slate-200 bg-white text-[13.5px] focus:outline-none">
            </div>
            <ul x-ref="daftar" id="{{ $id }}" role="listbox" x-bind:aria-label="label" class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-1.5">
                <template x-for="(o, i) in hasil" x-bind:key="o.nilai + '|' + i">
                    <li role="presentation">
                        <p x-show="o.kelompok && o.kelompok !== hasil[i - 1]?.kelompok" x-text="o.kelompok" class="px-2.5 pt-2.5 pb-1 text-[12px] font-bold text-slate-600"></p>
                        <div role="option" x-bind:id="'{{ $id }}-' + i" x-bind:aria-selected="i === aktif" x-on:click="ambil(o)" x-on:mousemove="aktif = i"
                            class="flex items-center justify-between gap-2 min-h-10 sm:min-h-9 px-2.5 py-1.5 rounded-lg text-[13.5px] cursor-pointer aria-selected:bg-slate-100">
                            <span x-text="o.teks" x-bind:class="o.nilai === nilai ? 'font-bold' : (o.nilai === '' ? 'text-slate-600' : '')"></span>
                            <span x-show="o.nilai === nilai && o.nilai !== ''" aria-hidden="true">✓</span>
                        </div>
                    </li>
                </template>
            </ul>
            <p x-show="hasil.length === 0" role="status" class="px-4 pb-4 pt-1 text-[13px] text-slate-600">Tidak ada yang cocok.</p>
        </div>
    </div>
</div>
