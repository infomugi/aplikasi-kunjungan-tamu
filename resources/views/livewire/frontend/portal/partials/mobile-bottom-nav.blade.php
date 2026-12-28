@php
    // Panel Terpopuler homepage disembunyikan -> tombol "Populer" ikut hilang agar
    // tidak menjadi dead button; jumlah kolom grid disesuaikan supaya tidak ada slot kosong.
    $navPopulerAktif = \App\Support\BlokSisi::terpopulerAktif();
@endphp

<nav class="md:hidden fixed bottom-0 inset-x-0 z-40 h-[58px] bg-white/92 dark:bg-forest-card/92 backdrop-blur-md border-t border-line dark:border-forest-border px-1.5 shadow-[0_-4px_16px_rgba(0,0,0,0.06)]">
    <div class="grid {{ $navPopulerAktif ? 'grid-cols-5' : 'grid-cols-4' }} h-full items-center text-[10px] font-bold">
        <button data-mobile-nav="top" class="mobile-nav-btn flex flex-col items-center justify-center gap-0.5 text-forest dark:text-gold-light">
            <i data-lucide="home" class="w-[19px] h-[19px]"></i>
            <span>Beranda</span>
        </button>
        @if ($navPopulerAktif)
        <button data-mobile-nav="terpopulerSection" class="mobile-nav-btn flex flex-col items-center justify-center gap-0.5 text-slate-500 dark:text-slate-400">
            <i data-lucide="flame" class="w-[19px] h-[19px]"></i>
            <span>Populer</span>
        </button>
        @endif
        <button data-mobile-nav="shortVideosSection" class="mobile-nav-btn flex flex-col items-center justify-center gap-0.5 text-slate-500 dark:text-slate-400">
            <i data-lucide="clapperboard" class="w-[19px] h-[19px]"></i>
            <span>Shorts</span>
        </button>
        <button data-mobile-nav="regions" class="mobile-nav-btn flex flex-col items-center justify-center gap-0.5 text-slate-500 dark:text-slate-400">
            <i data-lucide="map-pin" class="w-[19px] h-[19px]"></i>
            <span>Wilayah</span>
        </button>
        <button data-mobile-nav="saved" class="mobile-nav-btn relative flex flex-col items-center justify-center gap-0.5 text-slate-500 dark:text-slate-400">
            <i data-lucide="bookmark" class="w-[19px] h-[19px]"></i>
            <span id="mobileSavedBadge" class="hidden absolute top-1 right-3 min-w-[15px] h-[15px] px-1 rounded-full bg-gold text-forest-dark text-[9px] font-extrabold flex items-center justify-center">0</span>
            <span>Simpan</span>
        </button>
    </div>
</nav>
