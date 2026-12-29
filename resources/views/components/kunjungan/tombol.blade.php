{{-- Tombol halaman tamu. Panel petugas memakai x-form.button. --}}
@props(['href' => null, 'varian' => 'utama', 'ikon' => null, 'ikonAkhir' => null, 'target' => null])
@php
    $kelas = 'inline-flex items-center justify-center gap-1.5 min-h-11 sm:min-h-10 px-4 rounded-lg text-[13px] font-extrabold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest disabled:opacity-60 disabled:cursor-wait '.match ($varian) {
        'sekunder' => 'border border-line bg-white text-slate-700 hover:border-forest hover:text-forest',
        'bahaya' => 'border border-rose-300 bg-white text-rose-700 hover:border-rose-700',
        default => 'bg-forest hover:bg-forest-hover text-white',
    };
    $warnaIkon = $varian === 'utama' ? 'text-gold-light' : '';
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $kelas]) }} @if($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif>
@endif
    @if($target)<span wire:loading wire:target="{{ $target }}" aria-hidden="true" class="w-4 h-4 rounded-full border-2 border-current border-r-transparent animate-spin"></span>@endif
    @if($ikon)<i data-lucide="{{ $ikon }}" class="w-4 h-4 {{ $warnaIkon }}"></i>@endif
    {{ $slot }}
    @if($ikonAkhir)<i data-lucide="{{ $ikonAkhir }}" class="w-4 h-4 {{ $warnaIkon }}"></i>@endif
@if($href)</a>@else</button>@endif
