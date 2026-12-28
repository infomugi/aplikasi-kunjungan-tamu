@php
    $hasFilter = $kategori !== 'HOME' || $wilayah !== 'Semua Wilayah' || $cari !== '';
    $filterLabel = collect([
        $kategori !== 'HOME' ? $kategori : null,
        $wilayah !== 'Semua Wilayah' ? $wilayah : null,
        $cari !== '' ? '"' . $cari . '"' : null,
    ])->filter()->implode(' • ');

    $feedHeading = $hasFilter
        ? 'Hasil Berita (' . $totalFeed . ')'
        : ($tab === 'Semua' ? 'Berita Terbaru' : $tab);

    $videoUtama = $spotlight->first();
    $kotaAwal = array_key_first($weather);

    // Saklar widget sidebar (Pengaturan Situs -> Widget Sidebar). Null-safe: baris
    // pengaturan absen berarti tampil; hanya nilai literal '0' yang menyembunyikan.
    $sisiTrendingAktif = \App\Support\BlokSisi::trendingAktif();
    $sisiTerpopulerAktif = \App\Support\BlokSisi::terpopulerAktif();
    $sisiWilayahAktif = \App\Support\BlokSisi::wilayahAktif();
    $sisiLaporAktif = \App\Support\BlokSisi::laporAktif();

    $aqiClass = function (int $aqi): string {
        if ($aqi <= 50) {
            return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300';
        }
        if ($aqi <= 100) {
            return 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300';
        }
        return 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300';
    };
@endphp

<div>

    <main class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 py-3 sm:py-6 space-y-4 sm:space-y-7">

        @if ($sisiTrendingAktif)
        <section aria-label="Topik Trending" class="bg-gold-tint dark:bg-forest-card border border-gold/30 dark:border-forest-border rounded-xl sm:rounded-2xl px-2.5 sm:px-3.5 py-2 flex items-center flex-nowrap gap-2 sm:gap-3 overflow-x-auto no-scrollbar snap-x">
            <div class="flex items-center gap-1 text-forest dark:text-gold-light font-extrabold text-[11px] sm:text-xs shrink-0 pr-2 border-r border-gold/30 dark:border-forest-border">
                <i data-lucide="trending-up" class="w-3.5 h-3.5 text-gold"></i>
                <span>Trending</span>
            </div>
            <div id="trendingTagsContainer" class="flex items-center flex-nowrap gap-1.5 sm:gap-2 shrink-0">
                @foreach ($trending as $tag)
                    <a href="{{ route('berita.tag', \Illuminate\Support\Str::slug($tag)) }}" class="snap-start px-2.5 py-1 rounded-full bg-white dark:bg-forest-charcoal border border-gold/30 dark:border-forest-border text-[11px] font-semibold text-slate-700 dark:text-slate-200 hover:bg-forest hover:text-white hover:border-forest dark:hover:bg-gold dark:hover:text-forest-dark transition whitespace-nowrap">
                        #{{ $tag }}
                    </a>
                @endforeach
            </div>
        </section>
        @endif

        <section id="heroSection" class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
            {{-- Panel Terpopuler mati -> hero melebar penuh supaya tidak ada sepertiga kolom kosong. --}}
            <div class="{{ $sisiTerpopulerAktif ? 'lg:col-span-8' : 'lg:col-span-12' }} bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border shadow-2xs overflow-hidden min-w-0">
                <div class="relative group" id="heroCarouselContainer">
                    <div id="heroSlideStage" class="cursor-pointer">
                        @foreach ($hero as $idx => $art)
                            <article data-hero-slide data-open-article="{{ $art->id }}" class="group {{ $idx === 0 ? '' : 'hidden' }}">
                                <div class="relative aspect-[16/10] sm:aspect-[16/9] w-full overflow-hidden bg-forest-dark">
                                    <img src="{{ $art->gambar_url }}" alt="{{ $art->judul }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}" fetchpriority="{{ $idx === 0 ? 'high' : 'auto' }}" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" />
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-transparent"></div>
                                    <div class="absolute top-2.5 left-2.5 sm:top-3.5 sm:left-3.5 flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded bg-gold text-forest-dark text-[9.5px] sm:text-[11px] font-extrabold uppercase tracking-wider">Headline</span>
                                        <span class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded bg-forest/90 backdrop-blur-sm text-white text-[9.5px] sm:text-[11px] font-bold">{{ $art->kategori->nama_kategori ?? 'JABAR NEWS' }}</span>
                                    </div>
                                    <div class="absolute bottom-3 left-3 right-14 sm:bottom-4 sm:left-5 sm:right-24 text-white">
                                        <div class="flex items-center gap-1.5 text-[10.5px] sm:text-xs text-emerald-100/90 font-semibold mb-1">
                                            <span class="text-gold-light uppercase">{{ $art->wilayah ?: 'Jawa Barat' }}</span>
                                            <span>•</span>
                                            <span>{{ $art->waktu_label }}</span>
                                        </div>
                                        <h1 class="text-[17px] sm:text-2xl md:text-[27px] font-extrabold leading-snug drop-shadow line-clamp-2 group-hover:text-gold-light transition-colors">
                                            {{ $art->judul }}
                                        </h1>
                                    </div>
                                </div>
                                <div class="hidden sm:block px-5 py-3 bg-white dark:bg-forest-card">
                                    <p class="text-sm text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">{{ $art->ringkasan }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="absolute top-2.5 right-2.5 sm:top-3.5 sm:right-3.5 z-10 flex items-center gap-1">
                        <button
                            id="heroAutoPlayToggle"
                            title="Jeda / Lanjutkan Slide Otomatis"
                            class="hidden sm:flex p-2 rounded-full bg-black/55 hover:bg-forest text-white backdrop-blur-sm transition border border-white/15"
                        >
                            <i id="heroAutoPlayIcon" data-lucide="pause" class="w-3.5 h-3.5"></i>
                        </button>
                        <button data-hero-step="-1" aria-label="Headline Sebelumnya" class="p-1.5 sm:p-2 rounded-full bg-black/50 hover:bg-gold hover:text-forest-dark text-white backdrop-blur-sm transition border border-white/15">
                            <i data-lucide="chevron-left" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
                        </button>
                        <button data-hero-step="1" aria-label="Headline Berikutnya" class="p-1.5 sm:p-2 rounded-full bg-black/50 hover:bg-gold hover:text-forest-dark text-white backdrop-blur-sm transition border border-white/15">
                            <i data-lucide="chevron-right" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
                        </button>
                    </div>

                    <div id="heroDotsContainer" class="absolute bottom-2.5 right-3 sm:bottom-3.5 sm:right-4 z-10 flex items-center gap-1.5">
                        @foreach ($hero as $idx => $art)
                            <button data-hero-dot="{{ $idx }}" aria-label="Slide {{ $idx + 1 }}" class="h-1.5 rounded-full transition-all duration-300 {{ $idx === 0 ? 'w-5 bg-gold' : 'w-1.5 bg-white/55 hover:bg-white' }}"></button>
                        @endforeach
                    </div>
                </div>

                <div id="subHeadlinesGrid" class="border-t border-line dark:border-forest-border divide-y sm:divide-y-0 sm:grid sm:grid-cols-3 sm:divide-x divide-line dark:divide-forest-border bg-white dark:bg-forest-card sm:bg-alabaster/50 sm:dark:bg-forest-charcoal/40">
                    @foreach ($subHeadline as $sub)
                        <article data-open-article="{{ $sub->id }}" class="p-3 sm:p-4 cursor-pointer hover:bg-gold-tint/60 dark:hover:bg-forest-border/40 transition group flex sm:block items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 text-[10.5px] font-semibold text-slate-500 dark:text-slate-400">
                                    <span class="text-forest dark:text-gold-light font-bold uppercase">{{ $sub->wilayah ?: 'Jawa Barat' }}</span>
                                    <span>•</span>
                                    <span>{{ $sub->waktu_label }}</span>
                                </div>
                                <h2 class="mt-1 text-[13px] sm:text-sm font-bold leading-snug text-slate-800 dark:text-slate-100 group-hover:text-forest dark:group-hover:text-gold-light transition-colors line-clamp-2">
                                    {{ $sub->judul }}
                                </h2>
                            </div>
                            <img src="{{ $sub->gambar_url }}" alt="{{ $sub->judul }}" class="sm:hidden w-16 h-12 rounded-md object-cover shrink-0 bg-forest-dark" />
                        </article>
                    @endforeach
                </div>
            </div>

            @if ($sisiTerpopulerAktif)
            <aside id="terpopulerSection" class="lg:col-span-4 bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border shadow-2xs p-3.5 sm:p-5 min-w-0">
                <div class="flex items-center justify-between mb-2.5 sm:mb-4 pb-2 sm:pb-3 border-b border-line dark:border-forest-border">
                    <div class="flex items-center gap-2">
                        <span class="w-1 h-5 rounded-full bg-gold"></span>
                        <h2 class="text-base sm:text-lg font-extrabold text-forest dark:text-white tracking-tight">Terpopuler</h2>
                    </div>
                    <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-forest dark:text-gold-light bg-gold-tint dark:bg-forest-charcoal px-2 py-0.5 rounded-full border border-gold/30">
                        Top 5 Jabar
                    </span>
                </div>

                <ol id="terpopulerList" class="divide-y divide-line dark:divide-forest-border">
                    @foreach ($terpopuler as $idx => $art)
                        <li data-open-article="{{ $art->id }}" class="py-2.5 sm:py-3.5 first:pt-0.5 last:pb-0 flex items-start gap-3 cursor-pointer group">
                            <span class="rank-numeral text-2xl sm:text-[40px] w-6 sm:w-8 text-center shrink-0 select-none pt-0.5">{{ $idx + 1 }}</span>
                            <div class="space-y-0.5 sm:space-y-1 min-w-0 flex-1">
                                <h3 class="text-[13.5px] sm:text-sm font-bold leading-snug text-slate-900 dark:text-slate-100 group-hover:text-forest dark:group-hover:text-gold-light transition-colors line-clamp-2">
                                    {{ $art->judul }}
                                </h3>
                                <div class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400 font-medium truncate">
                                    <span class="text-gold font-bold uppercase">{{ $art->kategori->nama_kategori ?? 'JABAR NEWS' }}</span>
                                    <span>•</span>
                                    <span>{{ $art->waktu_label }}</span>
                                    <span class="hidden sm:inline">• {{ $art->jumlah_dilihat_label }}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </aside>
            @endif
        </section>

        {{-- Iklan di bawah blok hero/headline (tidak menutupi headline). --}}
        <x-ui.ad-slot placement="beranda.hero" />

        @if($tampilSpotlight)
        <section id="istimewaPlusSection" class="rounded-xl sm:rounded-2xl overflow-hidden bg-gradient-to-br from-forest-dark via-[#0F3F23] to-[#082414] text-white shadow-md border border-gold/30">
            <div class="grid grid-cols-1 lg:grid-cols-12">
                <div data-open-video class="lg:col-span-7 relative aspect-video lg:aspect-auto lg:min-h-[340px] overflow-hidden cursor-pointer group">
                    <img id="spotlightImg" src="{{ $videoUtama->thumbnail ?? '' }}" alt="Video Unggulan ISTIMEWA+" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-black/20"></div>

                    <div class="absolute top-3 left-3 sm:top-4 sm:left-4 flex items-center gap-1.5 sm:gap-2">
                        <span class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded bg-gold text-forest-dark text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider flex items-center gap-1 shadow">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-600 animate-pulse"></span>
                            ISTIMEWA+
                        </span>
                        <span id="spotlightTag" class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded bg-black/55 backdrop-blur-sm text-gold-light text-[10px] sm:text-[11px] font-bold border border-white/15">
                            {{ $videoUtama->tag ?? 'PERSIB & BOLA' }}
                        </span>
                    </div>

                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-full bg-forest/90 border-2 border-gold text-gold-light flex items-center justify-center shadow-2xl group-hover:scale-110 group-hover:bg-gold group-hover:text-forest-dark transition-all duration-300">
                            <i data-lucide="play" class="w-6 h-6 sm:w-7 sm:h-7 fill-current ml-0.5"></i>
                        </div>
                    </div>

                    <div class="absolute bottom-3 left-3 right-3 sm:bottom-4 sm:left-4 sm:right-4">
                        <p id="spotlightDurationViews" class="text-[11px] sm:text-xs font-semibold text-gold-light mb-0.5">
                            @if(filled($videoUtama->durasi ?? null))
                                Durasi {{ $videoUtama->durasi }} • {{ $videoUtama->jumlah_tayangan ?? '0 tayangan' }}
                            @else
                                {{ $videoUtama->jumlah_tayangan ?? '0 tayangan' }}
                            @endif
                        </p>
                        <h3 id="spotlightTitle" class="text-sm sm:text-xl font-extrabold leading-snug text-white drop-shadow line-clamp-2">
                            {{ $videoUtama->judul ?? '' }}
                        </h3>
                    </div>
                </div>

                <div class="lg:col-span-5 p-3.5 sm:p-6 flex flex-col justify-between gap-3 sm:gap-5">
                    <div class="hidden sm:block space-y-2.5">
                        <div class="flex items-center justify-between">
                            <div class="inline-flex items-baseline gap-1">
                                <span class="font-serif text-2xl sm:text-3xl font-extrabold tracking-wide text-white">ISTIMEWA</span>
                                <span class="text-2xl sm:text-3xl font-extrabold text-gold-light">+</span>
                            </div>
                            <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest rounded-full bg-gold/20 text-gold-light border border-gold/40">
                                Video Pilihan
                            </span>
                        </div>

                        <p id="spotlightDesc" class="text-sm text-emerald-100/85 leading-relaxed line-clamp-3">
                            {{ $videoUtama->deskripsi ?? '' }}
                        </p>

                        <div class="pt-1">
                            <button data-open-video class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-gold hover:bg-gold-light text-forest-dark font-extrabold text-xs sm:text-sm transition shadow-md">
                                <i data-lucide="play-circle" class="w-4 h-4"></i>
                                <span>Tonton Tayangan Penuh</span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1.5 sm:pt-3 sm:border-t sm:border-white/15">
                        <div class="flex items-center justify-between">
                            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-gold-light/90">Playlist Sorotan:</p>
                            <button data-open-video class="sm:hidden text-[11px] font-bold text-gold-light underline">Tonton Penuh &rarr;</button>
                        </div>
                        <div id="spotlightSwitcherList" class="grid grid-cols-3 gap-2">
                            @foreach ($spotlight as $idx => $vid)
                                <button
                                    data-spotlight-id="{{ $vid->id }}"
                                    class="text-left rounded-xl overflow-hidden border transition group {{ $idx === 0 ? 'border-gold ring-2 ring-gold/40 bg-white/10' : 'border-white/15 bg-black/25 hover:border-gold/60' }}"
                                >
                                    <div class="relative aspect-video overflow-hidden">
                                        <img src="{{ $vid->thumbnail }}" alt="{{ $vid->judul }}" class="w-full h-full object-cover group-hover:scale-105 transition" />
                                        @if(filled($vid->durasi))
                                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-black/75 text-[9px] font-bold text-gold-light">{{ $vid->durasi }}</span>
                                        @endif
                                    </div>
                                    <p class="p-1.5 text-[10px] font-bold leading-tight text-emerald-50 line-clamp-2">{{ $vid->judul }}</p>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @endif

        @if($tampilShorts)
        <section id="shortVideosSection" class="space-y-2.5 sm:space-y-3.5">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-1 h-5 rounded-full bg-forest dark:bg-gold"></span>
                    <h2 class="text-base sm:text-xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                        Jabar Shorts
                        <span class="ml-1 px-1.5 py-0.5 rounded bg-gold-tint dark:bg-forest-card border border-gold/30 text-[9.5px] font-extrabold text-gold uppercase align-middle">9:16</span>
                    </h2>
                </div>

                <div class="hidden sm:flex items-center gap-2">
                    <button data-scroll-shorts="-340" aria-label="Geser Kiri" class="w-8 h-8 rounded-full border border-line dark:border-forest-border bg-white dark:bg-forest-card hover:border-gold flex items-center justify-center transition">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </button>
                    <button data-scroll-shorts="340" aria-label="Geser Kanan" class="w-8 h-8 rounded-full border border-line dark:border-forest-border bg-white dark:bg-forest-card hover:border-gold flex items-center justify-center transition">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div id="shortVideosCarousel" class="flex gap-2.5 sm:gap-3.5 overflow-x-auto no-scrollbar snap-x pb-1 scroll-smooth">
                @foreach ($shorts as $idx => $vid)
                    <article data-short-index="{{ $idx }}" class="snap-start relative w-[124px] sm:w-[158px] aspect-[9/16] rounded-xl sm:rounded-2xl overflow-hidden shrink-0 cursor-pointer group bg-forest-dark shadow-2xs border border-line dark:border-forest-border">
                        <img src="{{ $vid->thumbnail }}" alt="{{ $vid->judul }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
                        <div class="absolute inset-0 bg-gradient-to-t from-black/92 via-black/20 to-transparent"></div>

                        <div class="absolute top-2 left-2 px-1.5 py-0.5 rounded bg-forest/85 border border-gold/40 text-[9px] font-extrabold text-gold-light">Ji+</div>
                        @if(filled($vid->durasi))
                            <div class="absolute top-2 right-2 px-1.5 py-0.5 rounded bg-black/60 text-[9.5px] font-bold text-white">{{ $vid->durasi }}</div>
                        @endif

                        <div class="absolute bottom-2.5 inset-x-2.5">
                            <h3 class="text-[11px] sm:text-xs font-bold text-white leading-snug line-clamp-2 drop-shadow">{{ $vid->judul }}</h3>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
        @endif

        <section id="newsFeedSection" class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
            <div class="lg:col-span-8 space-y-3 sm:space-y-4 min-w-0">
                <div class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-3 sm:p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-1 h-5 rounded-full bg-gold shrink-0"></span>
                            <h2 id="feedHeading" class="text-base sm:text-xl font-extrabold text-slate-900 dark:text-white tracking-tight truncate">{{ $feedHeading }}</h2>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <div id="activeFilterBar" class="{{ $hasFilter ? 'flex' : 'hidden' }} items-center gap-1.5">
                                <span id="activeFilterLabel" class="text-[10px] sm:text-[11px] font-bold px-2 py-0.5 rounded-full bg-gold-tint dark:bg-forest-charcoal text-forest dark:text-gold-light border border-gold/40 max-w-[120px] sm:max-w-none truncate">{{ $filterLabel }}</span>
                                <button wire:click="resetFilter" class="text-[11px] font-bold text-gold hover:underline flex items-center gap-0.5">
                                    <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Reset
                                </button>
                            </div>

                            <div class="hidden sm:inline-flex items-center p-1 rounded-xl bg-alabaster dark:bg-forest-charcoal border border-line dark:border-forest-border">
                                <button data-view-mode="list" title="Tampilan Daftar" class="p-1.5 rounded-lg transition {{ $mode === 'list' ? 'bg-forest text-gold-light shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-forest' }}">
                                    <i data-lucide="list" class="w-4 h-4"></i>
                                </button>
                                <button data-view-mode="grid" title="Tampilan Grid Ringkas" class="p-1.5 rounded-lg transition {{ $mode === 'grid' ? 'bg-forest text-gold-light shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-forest' }}">
                                    <i data-lucide="layout-grid" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-line dark:border-forest-border min-w-0">
                        <div id="feedTabsContainer" class="flex items-center gap-1 sm:gap-1.5 overflow-x-auto no-scrollbar min-w-0">
                            @foreach ($feedTabs as $itemTab)
                                <button
                                    data-feed-tab="{{ $itemTab }}"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-bold shrink-0 transition {{ $tab === $itemTab ? 'bg-forest text-white shadow-xs' : 'bg-alabaster dark:bg-forest-charcoal text-slate-600 dark:text-slate-300 hover:bg-gold-tint dark:hover:bg-forest-border' }}"
                                >
                                    {{ $itemTab }}
                                </button>
                            @endforeach
                        </div>

                        <div class="flex items-center gap-1 shrink-0 pl-1.5 border-l border-line dark:border-forest-border">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-gold shrink-0 hidden sm:block"></i>
                            <select
                                id="regionSelectDropdown"
                                wire:model.live="wilayah"
                                aria-label="Filter Wilayah Jawa Barat"
                                class="text-[11px] sm:text-xs font-bold bg-alabaster dark:bg-forest-charcoal border border-line dark:border-forest-border rounded-lg px-2 py-1 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-gold/50 max-w-[118px] sm:max-w-none"
                            >
                                <option value="Semua Wilayah">Semua Wilayah</option>
                                @foreach ($regions as $region)
                                    <option value="{{ $region->nama }}">{{ $region->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                @if ($feed->isEmpty())
                    <div id="emptyFeedState" class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-8 text-center space-y-2.5">
                        <div class="w-11 h-11 rounded-full bg-gold-tint dark:bg-forest-charcoal text-gold mx-auto flex items-center justify-center">
                            <i data-lucide="search-x" class="w-5 h-5"></i>
                        </div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">Berita tidak ditemukan</h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Coba kata kunci, kategori, atau wilayah Jawa Barat lainnya.</p>
                        <button wire:click="resetFilter" class="px-4 py-2 rounded-full bg-forest hover:bg-forest-hover text-white text-xs font-bold transition">
                            Tampilkan Semua Berita
                        </button>
                    </div>
                @else
                    <div id="newsFeedContainer">
                        <div class="sm:hidden bg-white dark:bg-forest-card rounded-xl border border-line dark:border-forest-border divide-y divide-line dark:divide-forest-border overflow-hidden">
                            @foreach ($feed as $idx => $art)
                                <article class="p-3.5 flex items-start justify-between gap-3 active:bg-alabaster dark:active:bg-forest-charcoal transition">
                                    <div class="flex-1 min-w-0 flex flex-col justify-between gap-1">
                                        <div class="flex items-center justify-between gap-1 text-[10.5px] font-bold">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="text-gold uppercase">{{ $art->kategori->nama_kategori ?? 'JABAR NEWS' }}</span>
                                                <span class="text-slate-300 dark:text-slate-600">•</span>
                                                <span class="text-slate-500 dark:text-slate-400 font-medium">{{ $art->waktu_label }}</span>
                                            </div>
                                            <button data-save-id="{{ $art->id }}" aria-label="Simpan" class="p-1 -mr-1 text-slate-400">
                                                <i data-lucide="bookmark" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                        <h3 data-open-article="{{ $art->id }}" class="text-[14px] font-bold leading-snug text-slate-900 dark:text-white line-clamp-2 cursor-pointer">{{ $art->judul }}</h3>
                                        <span class="text-[10.5px] text-forest dark:text-emerald-400 font-semibold">{{ $art->wilayah ?: 'Jawa Barat' }} • {{ $art->estimasi_menit_baca }} mnt baca</span>
                                    </div>
                                    <img data-open-article="{{ $art->id }}" src="{{ $art->gambar_url }}" alt="{{ $art->judul }}" width="104" height="74" class="w-[104px] h-[74px] rounded-lg object-cover shrink-0 bg-forest-dark cursor-pointer mt-0.5" loading="lazy" decoding="async" />
                                </article>

                                @if ($idx === 2 && $feed->count() > 3)
                                    @php $sorotan = $feed->get(2); @endphp
                                    <div class="p-3 bg-alabaster/50 dark:bg-forest-charcoal/50">
                                        <article data-open-article="{{ $sorotan->id }}" class="bg-gold-tint dark:bg-[#17231B] rounded-xl sm:rounded-2xl border-l-4 border-gold border-y border-r border-gold/30 p-3.5 sm:p-5 cursor-pointer group hover:shadow-sm transition">
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4">
                                                <div class="space-y-1 flex-1 min-w-0">
                                                    <div class="inline-flex items-center gap-1.5">
                                                        <span class="px-2 py-0.5 rounded bg-forest text-gold-light text-[9.5px] font-extrabold uppercase tracking-wider">Laporan Khusus</span>
                                                        <span class="text-[11px] font-bold text-gold">Editorial Jabar</span>
                                                    </div>
                                                    <h3 class="font-serif text-base sm:text-xl font-extrabold text-forest-dark dark:text-gold-light leading-snug group-hover:underline">{{ $sorotan->judul }}</h3>
                                                    <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 line-clamp-2 leading-relaxed">{{ $sorotan->ringkasan }}</p>
                                                </div>
                                                <span class="inline-flex items-center gap-1 text-xs font-extrabold text-forest dark:text-gold-light shrink-0">
                                                    Baca Liputan <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                                </span>
                                            </div>
                                        </article>
                                    </div>
                                @endif

                                {{-- Iklan in-feed (daftar kartu mobile): ritme 6 kartu, maks 2 blok; feed pendek tetap dapat satu celah. --}}
                                @if (\App\Support\IklanSisip::celahInFeed($idx + 1, $feed->count(), 6))
                                    <x-ui.ad-slot placement="beranda.in-feed" varian="in-feed" class="p-3" />
                                @endif
                            @endforeach
                        </div>

                        <div class="hidden sm:block {{ $mode === 'grid' ? 'sm:grid sm:grid-cols-2 sm:gap-4' : 'space-y-4' }}">
                            @foreach ($feed as $idx => $art)
                                @if ($mode === 'grid')
                                    <article class="bg-white dark:bg-forest-card rounded-2xl border border-line dark:border-forest-border overflow-hidden shadow-2xs hover:shadow-md transition flex flex-col group">
                                        <div data-open-article="{{ $art->id }}" class="aspect-video overflow-hidden bg-forest-dark relative cursor-pointer">
                                            <img src="{{ $art->gambar_url }}" alt="{{ $art->judul }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" decoding="async" />
                                            <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-forest/85 text-gold-light text-[10px] font-bold">{{ $art->wilayah ?: 'Jawa Barat' }}</span>
                                        </div>
                                        <div class="p-4 flex-1 flex flex-col justify-between gap-2.5">
                                            <div>
                                                <div class="flex items-center justify-between text-[11px] font-bold mb-1.5">
                                                    <span class="text-gold uppercase">{{ $art->kategori->nama_kategori ?? 'JABAR NEWS' }}</span>
                                                    <span class="text-slate-400 font-medium">{{ $art->estimasi_menit_baca }} mnt baca</span>
                                                </div>
                                                <h3 data-open-article="{{ $art->id }}" class="text-base font-extrabold leading-snug text-slate-900 dark:text-white group-hover:text-forest dark:group-hover:text-gold-light transition cursor-pointer line-clamp-2">{{ $art->judul }}</h3>
                                            </div>
                                            <div class="flex items-center justify-between pt-2 border-t border-line dark:border-forest-border text-[11px] text-slate-400">
                                                <span>{{ $art->waktu_label }}</span>
                                                <div class="flex items-center gap-1">
                                                    <button data-share-copy="{{ $art->id }}" title="Bagikan" class="p-1.5 rounded-lg hover:bg-alabaster dark:hover:bg-forest-border hover:text-forest dark:hover:text-gold-light transition">
                                                        <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                    <button data-save-id="{{ $art->id }}" title="Simpan" class="p-1.5 rounded-lg hover:bg-alabaster dark:hover:bg-forest-border transition text-slate-400">
                                                        <i data-lucide="bookmark" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                @else
                                    <article class="bg-white dark:bg-forest-card rounded-2xl border border-line dark:border-forest-border p-4 shadow-2xs hover:shadow-md transition flex gap-4 group">
                                        <div data-open-article="{{ $art->id }}" class="w-56 md:w-60 aspect-video rounded-xl overflow-hidden bg-forest-dark shrink-0 cursor-pointer relative">
                                            <img src="{{ $art->gambar_url }}" alt="{{ $art->judul }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" decoding="async" />
                                            <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-forest/90 text-[10px] font-bold text-gold-light">{{ $art->wilayah ?: 'Jawa Barat' }}</span>
                                        </div>
                                        <div class="flex-1 min-w-0 flex flex-col justify-between gap-2">
                                            <div>
                                                <div class="flex items-center justify-between gap-2 mb-1">
                                                    <div class="flex items-center gap-2 text-[11px] font-bold">
                                                        <span class="text-gold uppercase tracking-wide">{{ $art->kategori->nama_kategori ?? 'JABAR NEWS' }}</span>
                                                        <span class="text-slate-300 dark:text-slate-600">•</span>
                                                        <span class="text-slate-500 dark:text-slate-400 font-medium">{{ $art->waktu_label }}</span>
                                                        <span class="text-slate-300 dark:text-slate-600">•</span>
                                                        <span class="text-slate-400 font-medium">{{ $art->estimasi_menit_baca }} mnt baca</span>
                                                    </div>
                                                    <div class="flex items-center gap-1">
                                                        <button data-share-copy="{{ $art->id }}" title="Salin Tautan" class="p-1.5 rounded-lg hover:bg-alabaster dark:hover:bg-forest-border text-slate-400 hover:text-forest dark:hover:text-gold-light transition">
                                                            <i data-lucide="share-2" class="w-4 h-4"></i>
                                                        </button>
                                                        <button data-save-id="{{ $art->id }}" title="Simpan Berita" class="p-1.5 rounded-lg hover:bg-alabaster dark:hover:bg-forest-border transition text-slate-400">
                                                            <i data-lucide="bookmark" class="w-4 h-4"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                                <h3 data-open-article="{{ $art->id }}" class="text-lg font-extrabold leading-snug text-slate-900 dark:text-white group-hover:text-forest dark:group-hover:text-gold-light transition-colors cursor-pointer line-clamp-2">{{ $art->judul }}</h3>
                                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">{{ $art->ringkasan }}</p>
                                            </div>
                                            <div class="flex items-center justify-between pt-1">
                                                <span class="text-[11px] text-slate-400 font-medium">Oleh {{ $art->nama_penulis_tampil }}</span>
                                                <button data-open-article="{{ $art->id }}" class="text-xs font-bold text-forest dark:text-gold-light hover:underline inline-flex items-center gap-1">
                                                    Baca Selengkapnya <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                @endif

                                @if ($idx === 2 && $feed->count() > 3)
                                    @php $sorotan = $feed->get(2); @endphp
                                    <article data-open-article="{{ $sorotan->id }}" class="{{ $mode === 'grid' ? 'sm:col-span-2' : '' }} bg-gold-tint dark:bg-[#17231B] rounded-xl sm:rounded-2xl border-l-4 border-gold border-y border-r border-gold/30 p-3.5 sm:p-5 cursor-pointer group hover:shadow-sm transition my-3 sm:my-0">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4">
                                            <div class="space-y-1 flex-1 min-w-0">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <span class="px-2 py-0.5 rounded bg-forest text-gold-light text-[9.5px] font-extrabold uppercase tracking-wider">Laporan Khusus</span>
                                                    <span class="text-[11px] font-bold text-gold">Editorial Jabar</span>
                                                </div>
                                                <h3 class="font-serif text-base sm:text-xl font-extrabold text-forest-dark dark:text-gold-light leading-snug group-hover:underline">{{ $sorotan->judul }}</h3>
                                                <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 line-clamp-2 leading-relaxed">{{ $sorotan->ringkasan }}</p>
                                            </div>
                                            <span class="inline-flex items-center gap-1 text-xs font-extrabold text-forest dark:text-gold-light shrink-0">
                                                Baca Liputan <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                            </span>
                                        </div>
                                    </article>
                                @endif

                                {{-- Iklan in-feed (daftar/grid desktop): ritme sama dengan mobile. --}}
                                @if (\App\Support\IklanSisip::celahInFeed($idx + 1, $feed->count(), 6))
                                    <x-ui.ad-slot placement="beranda.in-feed" varian="in-feed" class="{{ $mode === 'grid' ? 'sm:col-span-2' : '' }}" />
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-1 text-center {{ $totalFeed > $batas ? '' : 'hidden' }}">
                        <button wire:click="muatLebih" wire:loading.attr="disabled" wire:target="muatLebih" class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full border border-forest dark:border-gold text-forest dark:text-gold-light hover:bg-forest hover:text-white dark:hover:bg-gold dark:hover:text-forest-dark text-xs sm:text-sm font-bold transition disabled:opacity-60 disabled:cursor-wait">
                            <span wire:loading.remove wire:target="muatLebih">Muat Lebih Banyak</span>
                            <span wire:loading wire:target="muatLebih">Memuat…</span>
                            <i wire:loading.remove wire:target="muatLebih" data-lucide="chevron-down" class="w-4 h-4"></i>
                            <i wire:loading wire:target="muatLebih" data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                        </button>
                    </div>
                @endif
            </div>

            <aside id="sidebarSection" class="lg:col-span-4 space-y-4 sm:space-y-5 lg:sticky lg:top-28 min-w-0">
                @php
                    $prayerDefault = $prayer['kota_default'] ?? 'Bandung';
                    $prayerCities = $prayer['kota'] ?? [];
                    $prayerKota = $prayerCities[$prayerDefault] ?? [];
                    $prayerPayload = collect($prayerCities)->map(fn ($kota, $nama) => [
                        'nama' => $nama,
                        'lat' => $kota['lat'] ?? null,
                        'lng' => $kota['lng'] ?? null,
                        'zona' => $kota['zona'] ?? 'WIB',
                        'subuh' => $kota['subuh'] ?? null,
                        'dzuhur' => $kota['dzuhur'] ?? null,
                        'ashar' => $kota['ashar'] ?? null,
                        'maghrib' => $kota['maghrib'] ?? null,
                        'isya' => $kota['isya'] ?? null,
                    ])->all();
                @endphp
                <div id="prayerWidget"
                     class="bg-gradient-to-br from-forest-dark to-forest text-white rounded-xl sm:rounded-2xl border border-gold/40 p-3.5 sm:p-5 shadow-sm space-y-3"
                     data-prayer-default="{{ $prayerDefault }}"
                     data-prayer-cities="{{ json_encode($prayerPayload, JSON_UNESCAPED_UNICODE) }}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-gold-light shrink-0"></span>
                            <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider truncate">Jadwal Shalat</h3>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-gold/20 text-gold-light text-[10px] font-bold border border-gold/30 shrink-0">KEMENAG</span>
                    </div>

                    <div id="prayerCityTabs" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                        @foreach ($prayerCities as $namaKota => $dataKota)
                            <button data-prayer-city="{{ $namaKota }}" class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 transition border {{ $namaKota === $prayerDefault ? 'bg-gold text-forest-dark border-gold' : 'bg-white/10 text-emerald-50/90 border-white/10 hover:border-gold/50' }}">
                                {{ $namaKota }}
                            </button>
                        @endforeach
                    </div>

                    <div class="bg-black/25 backdrop-blur-sm rounded-xl p-2.5 sm:p-3 border border-white/10 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-200/80">Shalat Berikutnya</p>
                                <p class="text-sm sm:text-base font-extrabold text-gold-light" data-prayer-next-label>—</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-lg sm:text-xl font-extrabold tabular-nums leading-none" data-prayer-next-time>{{ $prayerKota['dzuhur'] ?? '--:--' }}</p>
                                <p class="text-[10px] text-emerald-100/80 mt-1" data-prayer-countdown>—</p>
                            </div>
                        </div>
                        <p class="text-[10px] text-emerald-100/70 text-center pt-1.5 border-t border-white/10">
                            <span data-prayer-date>{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
                            • <span data-prayer-city-label>{{ $prayerDefault }}</span>
                            • <span data-prayer-zone>{{ $prayerKota['zona'] ?? 'WIB' }}</span>
                        </p>
                    </div>

                    <div id="prayerTimesGrid" class="grid grid-cols-5 gap-1">
                        @foreach (['subuh' => 'Subuh', 'dzuhur' => 'Dzuhur', 'ashar' => 'Ashar', 'maghrib' => 'Maghrib', 'isya' => 'Isya'] as $kunci => $label)
                            <div data-prayer-time="{{ $kunci }}" class="rounded-lg py-1.5 text-center transition">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-200/70">{{ $label }}</p>
                                <p class="text-[11.5px] font-extrabold tabular-nums" data-prayer-value="{{ $kunci }}">{{ $prayerKota[$kunci] ?? '--:--' }}</p>
                            </div>
                        @endforeach
                    </div>

                    <p class="text-[9.5px] text-emerald-100/60 text-center">Sumber: Kemenag RI • diperbarui otomatis</p>
                </div>

                <div id="weatherWidget" class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-3.5 sm:p-5 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i data-lucide="cloud-sun" class="w-4 h-4 text-gold"></i>
                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white">Cuaca &amp; AQI 5 Kota Jabar</h3>
                        </div>
                        <span class="text-[9.5px] font-bold uppercase tracking-wider text-forest dark:text-gold-light bg-gold-tint dark:bg-forest-charcoal px-2 py-0.5 rounded-full">BMKG Live</span>
                    </div>

                    <div id="weatherMobileStrip" class="flex md:hidden gap-2.5 overflow-x-auto no-scrollbar snap-x pb-0.5">
                        @foreach ($weather as $kota => $w)
                            <div class="snap-start shrink-0 w-[132px] rounded-xl bg-alabaster dark:bg-forest-charcoal border border-line dark:border-forest-border p-2.5 space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-extrabold text-slate-800 dark:text-white">{{ $kota }}</span>
                                    <span class="text-sm font-extrabold text-forest dark:text-gold-light">{{ $w['temp'] }}</span>
                                </div>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">{{ $w['cond'] }}</p>
                                <span class="inline-block px-1.5 py-0.5 rounded text-[9.5px] font-bold {{ $aqiClass((int) $w['aqi']) }}">AQI {{ $w['aqi'] }} • {{ $w['aqi_label'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="hidden md:block space-y-3">
                        <div id="weatherCityTabs" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                            @foreach ($weather as $kota => $w)
                                <button data-weather-tab="{{ $kota }}" class="px-3 py-1 rounded-full text-xs font-bold shrink-0 transition {{ $kota === $kotaAwal ? 'bg-forest text-white' : 'bg-alabaster text-slate-600' }}">
                                    {{ $kota }}
                                </button>
                            @endforeach
                        </div>
                        <div id="weatherActiveCard" class="rounded-xl bg-alabaster dark:bg-forest-charcoal p-4 border border-line dark:border-forest-border">
                            @foreach ($weather as $kota => $w)
                                <div data-weather-panel="{{ $kota }}" class="{{ $kota === $kotaAwal ? '' : 'hidden' }}">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">{{ $kota }}, Jabar</p>
                                            <p class="text-3xl font-extrabold text-forest dark:text-white mt-0.5">{{ $w['temp'] }}</p>
                                            <p class="text-xs font-semibold text-gold mt-0.5">{{ $w['cond'] }}</p>
                                        </div>
                                        <div class="text-right space-y-1.5">
                                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-extrabold {{ $aqiClass((int) $w['aqi']) }}">AQI {{ $w['aqi'] }} • {{ $w['aqi_label'] }}</span>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Lembap {{ $w['humidity'] }} • {{ $w['wind'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if ($sisiWilayahAktif)
                <div id="daerahSection" class="bg-white dark:bg-forest-card rounded-xl sm:rounded-2xl border border-line dark:border-forest-border p-3.5 sm:p-5 shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i data-lucide="map" class="w-4 h-4 text-gold"></i>
                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white">Kanal Wilayah Jabar</h3>
                        </div>
                        <span class="text-[10.5px] font-semibold text-slate-400">27 Kab/Kota</span>
                    </div>
                    <div id="sidebarRegionGrid" class="flex flex-wrap gap-1.5 sm:gap-2">
                        @foreach ($regions as $region)
                            <button data-region="{{ $region->nama }}" class="px-3 py-1.5 rounded-full border text-xs font-bold transition {{ $wilayah === $region->nama ? 'bg-forest text-gold-light border-forest shadow-2xs' : 'bg-alabaster dark:bg-forest-charcoal border-line dark:border-forest-border hover:border-gold text-slate-700 dark:text-slate-200' }}">
                                {{ $region->nama }}
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Kartu ajakan Lapor saja yang disakelari; tombol header, footer,
                     route /lapor, dan bot WhatsApp tidak terpengaruh. --}}
                @if ($sisiLaporAktif)
                <div class="bg-gold-tint dark:bg-forest-card rounded-xl sm:rounded-2xl border border-gold/40 dark:border-gold/30 p-3.5 sm:p-5 shadow-2xs space-y-2.5">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-forest text-gold-light flex items-center justify-center shrink-0">
                            <i data-lucide="megaphone" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[9px] font-extrabold uppercase tracking-[0.16em] text-gold">Jurnalisme Warga</span>
                            <h3 class="text-xs sm:text-sm font-extrabold text-forest dark:text-white leading-tight">Lapor Aduan Warga</h3>
                        </div>
                    </div>
                    <p class="text-[11px] leading-relaxed text-slate-600 dark:text-slate-400">Kirim foto &amp; info peristiwa di sekitar Anda langsung ke redaksi.</p>
                    <ul class="space-y-1 text-[10.5px] text-slate-600 dark:text-slate-400">
                        <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-forest dark:text-gold-light"></i>Respon redaksi 1×24 jam</li>
                        <li class="flex items-center gap-1.5"><i data-lucide="check" class="w-3 h-3 text-forest dark:text-gold-light"></i>Identitas bisa disembunyikan</li>
                    </ul>
                    <a href="{{ route('lapor') }}" class="flex items-center justify-center gap-1.5 w-full h-9 rounded-lg bg-forest hover:bg-forest-hover text-white text-[11.5px] font-extrabold transition">
                        Buka Halaman Lapor
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-gold-light"></i>
                    </a>
                </div>
                @endif
            </aside>
        </section>
    </main>
</div>
