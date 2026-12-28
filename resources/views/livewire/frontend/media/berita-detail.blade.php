<div>
    @php
        // Saklar widget sidebar (Pengaturan Situs -> Widget Sidebar). Kolom aside halaman
        // detail hanya ditutup bila SEMUA isinya benar-benar hilang: kedua widget mati,
        // kartu "Jabar Hari Ini" tidak punya artikel terkait, dan kedua slot iklan sidebar
        // tidak menayangkan apa pun. Cukup satu isi yang tampil -> aside tetap dibuka,
        // supaya iklan tidak pernah hilang diam-diam dan artikel tidak melebar tak menentu.
        $asideDetailAktif = \App\Support\BlokSisi::trendingAktif()
            || \App\Support\BlokSisi::terpopulerAktif()
            || $terkait->isNotEmpty()
            || (bool) \App\Support\IklanSisip::tampil('global.sidebar')
            || (bool) \App\Support\IklanSisip::tampil('berita.detail.sidebar');
    @endphp

    <div class="bg-white dark:bg-forest-charcoal border-b border-line dark:border-forest-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-6">
            <div class="{{ $asideDetailAktif ? 'grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_336px] gap-8 lg:gap-12' : 'grid grid-cols-1 gap-8 lg:gap-12' }}">

                <div class="min-w-0">
                    @include('livewire.frontend.portal.partials.article-reader', [
                        'artikel' => $berita,
                        'terkait' => $terkait,
                    ])
                </div>

                @if ($asideDetailAktif)
                <aside class="min-w-0 space-y-8 lg:sticky lg:top-[92px] lg:self-start">
                    {{-- Kolom sidebar 336px -> iklan dibatasi 300px agar tidak meluber. --}}
                    <x-ui.ad-slot placement="global.sidebar" class="mx-auto w-full max-w-[300px]" />

                    @if (\App\Support\BlokSisi::trendingAktif())
                    @php $topik = array_slice($trending, 0, 7); @endphp
                    <section>
                        <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-line dark:border-forest-border">
                            <div class="flex items-center gap-2">
                                <span class="h-3.5 w-[3px] rounded-full bg-gold"></span>
                                <h2 class="text-[12px] font-extrabold uppercase tracking-[0.14em] text-slate-900 dark:text-white">Topik Populer</h2>
                            </div>
                            <span class="text-[10.5px] font-semibold text-slate-500 dark:text-slate-400">{{ count($topik) }} teratas</span>
                        </div>
                        <ol class="divide-y divide-slate-200/80 dark:divide-forest-border">
                            @foreach ($topik as $tag)
                                <li>
                                    <a href="{{ route('berita.tag', \Illuminate\Support\Str::slug($tag)) }}" class="group flex w-full items-center gap-2 rounded-lg py-2.5 text-left transition-colors hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                                        <span class="shrink-0 font-serif text-[17px] font-bold leading-none text-gold tabular-nums dark:text-gold-light">#</span>
                                        <span class="min-w-0 flex-1 truncate text-[11.5px] font-bold uppercase tracking-[0.06em] text-slate-700 transition-colors group-hover:text-forest dark:text-slate-200 dark:group-hover:text-gold-light">{{ $tag }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                    @endif

                    {{-- Iklan sidebar kedua: setelah widget teratas (Topik Populer). --}}
                    <x-ui.ad-slot placement="berita.detail.sidebar" class="mx-auto w-full max-w-[300px]" />

                    @if ($terkait->isNotEmpty())
                        @php
                            $utama = $terkait->first();
                            $mini = $terkait->slice(1, 2);
                        @endphp
                        <section>
                            <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-line dark:border-forest-border">
                                <div class="flex items-center gap-2">
                                    <span class="h-3.5 w-[3px] rounded-full bg-gold"></span>
                                    <h2 class="text-[12px] font-extrabold uppercase tracking-[0.14em] text-slate-900 dark:text-white">Jabar Hari Ini</h2>
                                </div>
                                <a href="{{ route('berita') }}" class="group inline-flex items-center gap-0.5 text-[10.5px] font-semibold text-slate-500 dark:text-slate-400 hover:text-forest dark:hover:text-gold-light transition-colors">
                                    Lihat Semua
                                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5"></i>
                                </a>
                            </div>

                            <article data-open-article="{{ $utama->id }}" class="group mt-3 cursor-pointer">
                                <div class="relative overflow-hidden rounded-xl bg-slate-100 dark:bg-forest-border">
                                    <img src="{{ $utama->gambar_url }}" alt="{{ $utama->judul }}" width="640" height="360" loading="lazy" decoding="async" class="w-full aspect-[16/9] object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                                    <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/45 to-transparent"></div>
                                    <span class="absolute left-2.5 top-2.5 inline-flex max-w-[calc(100%_-_1.25rem)] items-center gap-1 rounded-full bg-black/50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-[0.1em] text-white ring-1 ring-white/15 backdrop-blur-sm">
                                        <span class="h-1 w-1 shrink-0 rounded-full bg-gold-light"></span>
                                        <span class="truncate">{{ $utama->kategori?->nama_kategori ?? 'Jabar News' }}</span>
                                    </span>
                                </div>
                                <h3 class="mt-2 text-[13px] font-bold leading-snug text-slate-900 dark:text-slate-100 line-clamp-2 group-hover:text-forest dark:group-hover:text-gold-light transition-colors">{{ $utama->judul }}</h3>
                            </article>

                            <div class="mt-2 divide-y divide-slate-200/80 dark:divide-forest-border">
                                @foreach ($mini as $m)
                                    <article data-open-article="{{ $m->id }}" class="group flex items-start gap-2.5 py-3 cursor-pointer">
                                        <img src="{{ $m->gambar_url }}" alt="{{ $m->judul }}" width="92" height="64" loading="lazy" decoding="async" class="w-[92px] h-[64px] rounded-lg object-cover shrink-0 bg-slate-100 dark:bg-forest-border" />
                                        <div class="min-w-0 flex-1">
                                            <span class="block truncate text-[9px] font-bold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ $m->kategori?->nama_kategori ?? 'Jabar News' }}</span>
                                            <h3 class="mt-0.5 text-[12.5px] font-semibold leading-snug text-slate-800 dark:text-slate-200 line-clamp-2 group-hover:text-forest dark:group-hover:text-gold-light transition-colors">{{ $m->judul }}</h3>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif

                    @if (\App\Support\BlokSisi::terpopulerAktif() && $terpopuler->isNotEmpty())
                        @php $teratas = $terpopuler->first(); @endphp
                        <section>
                            <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-line dark:border-forest-border">
                                <div class="flex items-center gap-2">
                                    <span class="h-3.5 w-[3px] rounded-full bg-gold"></span>
                                    <h2 class="text-[12px] font-extrabold uppercase tracking-[0.14em] text-slate-900 dark:text-white">Populer</h2>
                                </div>
                                <a href="{{ route('berita') }}" class="group inline-flex items-center gap-0.5 text-[10.5px] font-semibold text-slate-500 dark:text-slate-400 hover:text-forest dark:hover:text-gold-light transition-colors">
                                    Lihat Semua
                                    <i data-lucide="chevron-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5"></i>
                                </a>
                            </div>

                            <article data-open-article="{{ $teratas->id }}" class="group mt-3 cursor-pointer">
                                <div class="relative overflow-hidden rounded-xl bg-slate-100 dark:bg-forest-border">
                                    <img src="{{ $teratas->gambar_url }}" alt="{{ $teratas->judul }}" width="640" height="360" loading="lazy" decoding="async" class="w-full aspect-[16/9] object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]" />
                                    <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/45 to-transparent"></div>
                                    <span class="absolute left-2.5 top-2.5 inline-flex items-center gap-1 rounded-full bg-black/50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-[0.1em] text-white ring-1 ring-white/15 backdrop-blur-sm">
                                        <span class="h-1 w-1 rounded-full bg-gold-light"></span>
                                        Terpopuler
                                    </span>
                                </div>
                                <div class="mt-2.5 flex items-start gap-2.5">
                                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-gold/10 text-[11px] font-extrabold leading-none text-gold ring-1 ring-gold/25 dark:bg-gold/15 dark:text-gold-light dark:ring-gold/30">01</span>
                                    <div class="min-w-0">
                                        <span class="block truncate text-[9px] font-bold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ $teratas->kategori?->nama_kategori ?? 'Jabar News' }}</span>
                                        <h3 class="mt-0.5 text-[13px] font-bold leading-snug text-slate-900 dark:text-slate-100 line-clamp-2 group-hover:text-forest dark:group-hover:text-gold-light transition-colors">{{ $teratas->judul }}</h3>
                                    </div>
                                </div>
                            </article>

                            <ol class="mt-3 border-t border-slate-200/80 dark:border-forest-border">
                                @foreach ($terpopuler->slice(1)->values() as $i => $art)
                                    <li class="border-b border-slate-200/80 last:border-b-0 dark:border-forest-border">
                                        <article data-open-article="{{ $art->id }}" class="group flex items-start gap-2.5 rounded-lg py-2.5 cursor-pointer transition-colors hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                                            <span class="w-6 shrink-0 pt-0.5 text-center font-serif text-[19px] font-bold leading-none text-gold tabular-nums dark:text-gold-light">{{ str_pad($i + 2, 2, '0', STR_PAD_LEFT) }}</span>
                                            <div class="min-w-0 flex-1">
                                                <span class="block truncate text-[9px] font-bold uppercase tracking-[0.12em] text-slate-500 dark:text-slate-400">{{ $art->kategori?->nama_kategori ?? 'Jabar News' }}</span>
                                                <h3 class="mt-0.5 text-[12.5px] font-semibold leading-snug text-slate-800 dark:text-slate-200 line-clamp-2 group-hover:text-forest dark:group-hover:text-gold-light transition-colors">{{ $art->judul }}</h3>
                                            </div>
                                        </article>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    @endif
                </aside>
                @endif
            </div>
        </div>
    </div>
</div>
