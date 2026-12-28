@php
    $kotaUtama = array_key_first($portal['weather']) ?? 'Bandung';
    $suhuUtama = $portal['weather'][$kotaUtama]['temp'] ?? '23°C';
    $ticker = $portal['breaking'];
@endphp

<div id="top" class="bg-forest-dark text-[#F1F5F2] border-b border-white/10">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 h-7 md:h-9 flex items-center justify-between gap-2 md:gap-3 min-w-0">
        <div class="flex items-center gap-2 md:gap-3 min-w-0 flex-1">
            <span class="hidden lg:inline-flex items-center gap-1.5 text-xs text-emerald-100/80 font-medium shrink-0 pr-3 border-r border-white/15">
                <i data-lucide="calendar" class="w-3.5 h-3.5 text-gold-light"></i>
                {{ now()->locale('id')->translatedFormat('l, j F Y') }}
            </span>

            {{-- Saklar "Widget & Tampilan": strip TERKINI saja yang hilang; tanggal,
                 Cuaca, dan tombol dark-mode di atas tetap dirender. --}}
            @if (\App\Support\BlokTampilan::tickerAktif())
                <span class="inline-flex items-center gap-1 px-1.5 md:px-2 py-0.5 rounded bg-gold text-forest-dark font-extrabold text-[9.5px] md:text-[10px] tracking-wider uppercase shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-600 animate-ping"></span>
                    TERKINI
                </span>

                <div class="ticker-wrapper overflow-hidden flex-1 min-w-0 relative">
                    <div id="breakingTickerTrack" class="ticker-track items-center gap-6 md:gap-8 text-[11px] md:text-xs font-medium text-emerald-50/95">
                        @foreach ([...$ticker, ...$ticker] as $item)
                            <a href="{{ $item['url'] }}" class="inline-flex items-center gap-2 whitespace-nowrap hover:text-gold-light transition">
                                <span class="w-1 h-1 rounded-full bg-gold/80"></span>
                                {{ $item['judul'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="hidden md:flex items-center gap-3 shrink-0 pl-2 border-l border-white/15 text-xs">
            <button
                data-mobile-nav="weatherWidget"
                class="inline-flex items-center gap-1.5 text-emerald-100 hover:text-gold-light transition"
                title="Lihat Prakiraan Cuaca Jabar"
            >
                <i data-lucide="cloud-sun" class="w-3.5 h-3.5 text-gold-light"></i>
                <span class="font-semibold">{{ $kotaUtama }} {{ $suhuUtama }}</span>
            </button>

            <button
                data-toggle-theme
                class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-white/10 hover:bg-white/20 text-white transition"
                title="Ubah Mode Gelap / Terang"
            >
                <i data-lucide="sun" data-theme-icon class="w-3.5 h-3.5 text-gold-light"></i>
                <span class="text-[11px] font-semibold" data-theme-label>Gelap</span>
            </button>
        </div>
    </div>
</div>
