<div>
    @php
        $wilayahParam = $wilayah !== 'Semua Wilayah' ? ['wilayah' => $wilayah] : [];
        $cariParam = $cari !== '' ? ['cari' => $cari] : [];
        $labelTag ??= null;

        $urlTanpaKategori = route('berita', $cariParam + $wilayahParam);
        $urlTanpaWilayah = $kategoriSlug === 'home'
            ? route('berita', $cariParam)
            : route('berita.kategori', array_merge(['kategori' => $kategoriSlug], $cariParam));
        $urlTanpaCari = $kategoriSlug === 'home'
            ? route('berita', $wilayahParam)
            : route('berita.kategori', array_merge(['kategori' => $kategoriSlug], $wilayahParam));

        $tabUrl = fn ($slug) => $slug === 'home'
            ? route('berita', $wilayahParam)
            : route('berita.kategori', array_merge(['kategori' => $slug], $wilayahParam));

        $wilayahUrl = fn ($nama) => $kategoriSlug === 'home'
            ? route('berita', ['wilayah' => $nama])
            : route('berita.kategori', ['kategori' => $kategoriSlug, 'wilayah' => $nama]);

        $adaFilter = $kategoriSlug !== 'home' || $cari !== '' || $wilayah !== 'Semua Wilayah';
        $utama = $berita->first();
        $sisa = $berita->slice(1);

        // Saklar widget sidebar (Pengaturan Situs -> Widget Sidebar). Slot iklan
        // berita.index.sidebar TIDAK ikut disakelari: kolom aside tetap dibuka selama
        // iklan itu masih tayang, supaya tidak hilang diam-diam. Tanpa widget DAN tanpa
        // iklan, daftar berita mengambil lebar penuh (bukan kolom hampa).
        $sisiTrendingAktif = \App\Support\BlokSisi::trendingAktif();
        $sisiTerpopulerAktif = \App\Support\BlokSisi::terpopulerAktif();
        $sisiWilayahAktif = \App\Support\BlokSisi::wilayahAktif();
        $asideSisiAktif = \App\Support\BlokSisi::adaWidget()
            || (bool) \App\Support\IklanSisip::tampil('berita.index.sidebar');
    @endphp

    <main class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 py-3 sm:py-6 space-y-4 sm:space-y-5">

        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1 text-[11px] text-slate-500 dark:text-slate-400 font-medium">
            <a href="{{ route('beranda') }}" class="hover:text-forest dark:hover:text-gold-light">Beranda</a>
            <i data-lucide="chevron-right" class="w-3 h-3"></i>
            @if ($labelTag)
                <a href="{{ route('berita') }}" class="hover:text-forest dark:hover:text-gold-light">Berita</a>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
                <span class="text-forest dark:text-gold-light font-bold" aria-current="page">#{{ $labelTag }}</span>
            @elseif ($labelKategori)
                <a href="{{ route('berita') }}" class="hover:text-forest dark:hover:text-gold-light">Berita</a>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
                <span class="text-forest dark:text-gold-light font-bold" aria-current="page">{{ $labelKategori }}</span>
            @else
                <span class="text-forest dark:text-gold-light font-bold" aria-current="page">Berita</span>
            @endif
        </nav>

        <header class="min-w-0">
            <p class="inline-flex items-center gap-1.5 text-[10.5px] font-extrabold uppercase tracking-[0.18em] text-gold">
                <span class="w-4 h-[3px] rounded-full bg-gold"></span>
                Indeks Berita
            </p>
            <h1 class="mt-1.5 text-2xl sm:text-3xl font-extrabold tracking-[-0.02em] text-slate-900 dark:text-white">{{ $judul }}</h1>
            <p class="mt-1 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                {{ $total }} berita{{ $labelTag ? ' bertopik #' . $labelTag : ($labelKategori ? ' • ' . $labelKategori : '') }} — diperbarui setiap hari
            </p>
        </header>

        

        {{-- Iklan indeks: di atas grid daftar berita. --}}
        <x-ui.ad-slot placement="berita.index.top" />

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
            <div class="{{ $asideSisiAktif ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-4 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                        Menampilkan <span class="font-extrabold text-slate-800 dark:text-slate-200">{{ $berita->count() }}</span> dari {{ $total }} berita
                    </p>
                    <span wire:loading wire:target="cari,wilayah,muatLebih,resetFilter" class="inline-flex items-center gap-1 text-[10.5px] font-bold text-gold">
                        <i data-lucide="loader-2" class="w-3 h-3 animate-spin"></i> Memuat…
                    </span>
                </div>

                <div wire:loading.class="opacity-60" wire:target="cari,wilayah,muatLebih,resetFilter" class="space-y-4 sm:space-y-5 transition-opacity">
                    @if ($berita->isEmpty())
                        <div class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-10 text-center space-y-2.5">
                            <div class="w-11 h-11 rounded-full bg-gold-tint dark:bg-forest-charcoal text-gold mx-auto flex items-center justify-center">
                                <i data-lucide="search-x" class="w-5 h-5"></i>
                            </div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">Berita tidak ditemukan</h3>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Coba kata kunci, kategori, atau wilayah Jawa Barat lainnya.</p>
                            <a href="{{ route('berita') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-full bg-forest hover:bg-forest-hover text-white text-xs font-bold transition">Tampilkan Semua Berita</a>
                        </div>
                    @else
                        <article class="group bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border overflow-hidden shadow-2xs hover:shadow-lg transition-shadow">
                            <a href="{{ route('berita.detail', $utama->slug) }}" class="block relative overflow-hidden bg-forest-dark" aria-label="{{ $utama->judul }}">
                                <img src="{{ $utama->gambar_url }}" alt="{{ $utama->judul }}" width="1200" height="675" loading="eager" fetchpriority="high" decoding="async" class="w-full aspect-[16/9] sm:aspect-[2/1] object-cover group-hover:scale-[1.02] transition-transform duration-700" />
                                <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-forest/90 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-gold-light ring-1 ring-gold/40 backdrop-blur-sm">
                                    <i data-lucide="star" class="w-3 h-3"></i> Utama
                                </span>
                                @if ($utama->wilayah)
                                    <span class="absolute bottom-2.5 left-3 px-2 py-0.5 rounded bg-black/55 text-[10px] font-bold text-white backdrop-blur-sm">{{ $utama->wilayah }}</span>
                                @endif
                            </a>
                            <div class="p-4 sm:p-5 space-y-2">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[10px] sm:text-[11px] font-bold">
                                    <span class="text-gold uppercase tracking-wide">{{ $utama->kategori?->nama_kategori ?? 'JABAR NEWS' }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">•</span>
                                    <span class="text-slate-500 dark:text-slate-400 font-medium">{{ $utama->waktu_label }}</span>
                                    <span class="text-slate-300 dark:text-slate-600">•</span>
                                    <span class="text-slate-400 font-medium">{{ $utama->estimasi_menit_baca }} mnt baca</span>
                                </div>
                                <h2 class="text-lg sm:text-2xl font-extrabold leading-snug tracking-[-0.01em] line-clamp-2">
                                    <a href="{{ route('berita.detail', $utama->slug) }}" class="text-slate-900 dark:text-white group-hover:text-forest dark:group-hover:text-gold-light transition-colors">{{ $utama->judul }}</a>
                                </h2>
                                <p class="text-sm text-slate-600 dark:text-slate-300 line-clamp-2 sm:line-clamp-3 leading-relaxed">{{ $utama->ringkasan }}</p>
                                <div class="flex items-center justify-between gap-2 pt-1">
                                    <span class="text-[10.5px] font-semibold text-forest dark:text-emerald-400 truncate">{{ $utama->jumlah_dilihat_label }} dibaca</span>
                                    <a href="{{ route('berita.detail', $utama->slug) }}" class="inline-flex items-center gap-1 text-xs font-bold text-forest dark:text-gold-light hover:underline shrink-0">
                                        Baca selengkapnya <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                </div>
                            </div>
                        </article>

                        <div class="space-y-3 sm:space-y-4">
                            @foreach ($sisa as $art)
                                <article class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-3 sm:p-4 shadow-2xs hover:shadow-md hover:border-gold/40 transition flex gap-3 sm:gap-4 group">
                                    <a href="{{ route('berita.detail', $art->slug) }}" class="w-[104px] h-[78px] sm:w-56 sm:h-auto sm:aspect-video rounded-lg sm:rounded-xl overflow-hidden bg-forest-dark shrink-0 relative">
                                        <img src="{{ $art->gambar_url }}" alt="{{ $art->judul }}" width="640" height="360" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" decoding="async" />
                                        <span class="hidden sm:block absolute bottom-2 left-2 px-2 py-0.5 rounded bg-forest/90 text-[10px] font-bold text-gold-light">{{ $art->wilayah ?: 'Jawa Barat' }}</span>
                                    </a>
                                    <div class="flex-1 min-w-0 flex flex-col justify-between gap-1.5">
                                        <div>
                                            <div class="flex items-center justify-between gap-2 mb-1">
                                                <div class="flex items-center gap-1.5 sm:gap-2 text-[10px] sm:text-[11px] font-bold truncate">
                                                    <span class="text-gold uppercase tracking-wide">{{ $art->kategori?->nama_kategori ?? 'JABAR NEWS' }}</span>
                                                    <span class="text-slate-300 dark:text-slate-600">•</span>
                                                    <span class="text-slate-500 dark:text-slate-400 font-medium">{{ $art->waktu_label }}</span>
                                                    <span class="hidden sm:inline text-slate-300 dark:text-slate-600">•</span>
                                                    <span class="hidden sm:inline text-slate-400 font-medium">{{ $art->estimasi_menit_baca }} mnt baca</span>
                                                </div>
                                                <button data-save-id="{{ $art->id }}" title="Simpan Berita" aria-label="Simpan Berita" class="p-1.5 rounded-lg hover:bg-alabaster dark:hover:bg-forest-border transition text-slate-400 shrink-0">
                                                    <i data-lucide="bookmark" class="w-4 h-4"></i>
                                                </button>
                                            </div>
                                            <h2 class="text-sm sm:text-lg font-extrabold leading-snug line-clamp-2">
                                                <a href="{{ route('berita.detail', $art->slug) }}" class="text-slate-900 dark:text-white group-hover:text-forest dark:group-hover:text-gold-light transition-colors">{{ $art->judul }}</a>
                                            </h2>
                                            <p class="hidden sm:block mt-1 text-sm text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">{{ $art->ringkasan }}</p>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[10.5px] text-forest dark:text-emerald-400 font-semibold truncate">{{ $art->wilayah ?: 'Jawa Barat' }} • {{ $art->jumlah_dilihat_label }} dibaca</span>
                                            <a href="{{ route('berita.detail', $art->slug) }}" class="text-[11px] sm:text-xs font-bold text-forest dark:text-gold-light hover:underline inline-flex items-center gap-1 shrink-0">
                                                Baca <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>

                                {{-- Iklan in-feed: 1 per 6 kartu (mobile ~1 per layar), maks 2 blok; daftar pendek tetap dapat satu celah. --}}
                                @if (\App\Support\IklanSisip::celahInFeed($loop->iteration, $sisa->count(), 6))
                                    <x-ui.ad-slot placement="berita.index.in-feed" varian="in-feed" />
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($berita->isNotEmpty() && $total > $batas)
                    <div class="pt-1 text-center space-y-1.5">
                        <button wire:click="muatLebih" wire:loading.attr="disabled" wire:target="muatLebih" class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full border border-forest dark:border-gold text-forest dark:text-gold-light hover:bg-forest hover:text-white dark:hover:bg-gold dark:hover:text-forest-dark text-xs sm:text-sm font-bold transition disabled:opacity-60 disabled:cursor-wait">
                            <span wire:loading.remove wire:target="muatLebih">Muat Lebih Banyak</span>
                            <span wire:loading wire:target="muatLebih">Memuat…</span>
                            <i wire:loading.remove wire:target="muatLebih" data-lucide="chevron-down" class="w-4 h-4"></i>
                            <i wire:loading wire:target="muatLebih" data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                        </button>
                        <p class="text-[10.5px] text-slate-400">Menampilkan {{ min($batas, $total) }} dari {{ $total }} berita</p>
                    </div>
                @endif
            </div>

            @if ($asideSisiAktif)
            <aside class="lg:col-span-4 space-y-4 sm:space-y-5 lg:sticky lg:top-28 min-w-0">
                @if ($sisiTrendingAktif)
                <div class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-3.5 sm:p-5 shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between pb-2 border-b border-line dark:border-forest-border">
                        <div class="flex items-center gap-2">
                            <i data-lucide="trending-up" class="w-4 h-4 text-gold"></i>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Topik Trending</h3>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($trending as $tag)
                            <a href="{{ route('berita.tag', \Illuminate\Support\Str::slug($tag)) }}" class="px-2.5 py-1 rounded-full bg-gold-tint dark:bg-forest-charcoal border border-gold/30 text-[10.5px] font-semibold text-forest dark:text-gold-light hover:bg-gold hover:text-forest-dark transition">
                                #{{ $tag }}
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Iklan sidebar indeks: setelah widget teratas (Topik Trending). --}}
                <x-ui.ad-slot placement="berita.index.sidebar" />

                @if ($sisiTerpopulerAktif)
                <div class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-3.5 sm:p-5 shadow-2xs space-y-2">
                    <div class="flex items-center gap-2 pb-2 border-b border-line dark:border-forest-border">
                        <i data-lucide="flame" class="w-4 h-4 text-gold"></i>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Terpopuler</h3>
                    </div>
                    <ol class="divide-y divide-line dark:divide-forest-border">
                        @foreach ($terpopuler as $idx => $art)
                            <li class="py-2.5 first:pt-1 last:pb-0 flex items-start gap-2.5 group">
                                <span class="rank-numeral text-2xl w-5 text-center shrink-0 select-none pt-0.5">{{ $idx + 1 }}</span>
                                <a href="{{ route('berita.detail', $art->slug) }}" class="min-w-0 flex-1 space-y-0.5">
                                    <h4 class="text-xs font-bold leading-snug text-slate-900 dark:text-slate-100 group-hover:text-forest dark:group-hover:text-gold-light transition line-clamp-2">{{ $art->judul }}</h4>
                                    <span class="block text-[10px] text-slate-500">{{ $art->waktu_label }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
                @endif

                @if ($sisiWilayahAktif)
                <div class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-3.5 sm:p-5 shadow-2xs space-y-2.5">
                    <div class="flex items-center gap-2">
                        <i data-lucide="map" class="w-4 h-4 text-gold"></i>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Kanal Wilayah</h3>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($regions as $region)
                            @php $wilayahAktif = $wilayah === $region->nama; @endphp
                            <a href="{{ $wilayahUrl($region->nama) }}" aria-current="{{ $wilayahAktif ? 'true' : 'false' }}" class="px-3 py-1.5 rounded-full border text-xs font-bold transition {{ $wilayahAktif ? 'bg-forest text-gold-light border-forest' : 'bg-alabaster dark:bg-forest-charcoal border-line dark:border-forest-border hover:border-gold text-slate-700 dark:text-slate-200' }}">
                                {{ $region->nama }}
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif
            </aside>
            @endif
        </div>
    </main>
</div>
