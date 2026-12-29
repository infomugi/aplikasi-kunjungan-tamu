{{-- Kerangka halaman tamu, bergaya sama dengan /lapor. Gaya isian di dalamnya diatur .kunjungan-publik di app.css. --}}
@props(['judul', 'keterangan' => null, 'tujuan' => 'lacak'])
@php
    [$rute, $label, $ikon] = $tujuan === 'ajukan'
        ? ['kunjungan.ajukan', 'Ajukan kunjungan', 'plus'] : ['kunjungan.lacak', 'Lacak permohonan', 'search'];
@endphp
<div class="kunjungan-publik min-h-screen bg-alabaster">
    <div class="mx-auto w-full max-w-2xl px-4 sm:px-6 py-7 sm:py-10">
        <nav aria-label="Menu tamu" class="mb-5 flex items-center justify-between gap-3">
            <a href="{{ route($rute) }}" class="inline-flex items-center gap-1.5 min-h-9 px-3 rounded-lg border border-line bg-white text-[12px] font-bold text-slate-600 hover:border-forest hover:text-forest transition"><i data-lucide="{{ $ikon }}" class="w-3.5 h-3.5"></i>{{ $label }}</a>
            <a href="{{ route('kunjungan.ajukan') }}" class="font-serif text-[12px] font-extrabold tracking-wider text-forest">KUNJUNGAN TAMU</a>
        </nav>
        <header class="text-center">
            <p class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gold-tint border border-gold/30 text-[11px] font-bold text-forest"><i data-lucide="landmark" class="w-3 h-3"></i>Sekretariat Daerah Kabupaten Bandung</p>
            <h1 class="mt-3 font-serif text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">{{ $judul }}</h1>
            @if($keterangan)<p class="mt-1.5 text-[13px] leading-relaxed text-slate-600">{{ $keterangan }}</p>@endif
        </header>
        <main class="mt-6 space-y-5">{{ $slot }}</main>
        <footer class="mt-5 text-center text-[12px] text-slate-600">Petugas? <a href="{{ route('login') }}" class="font-bold text-forest hover:underline">Masuk ke panel</a></footer>
    </div>
</div>
