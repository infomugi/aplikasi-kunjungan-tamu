@php
    $judul = $artikel?->judul ?? 'Berita Jabar Istimewa';
    $penulis = $artikel?->nama_penulis_tampil ?? 'Redaksi Jabar Istimewa';
    $kategori = $artikel?->kategori?->nama_kategori ?? 'Jabar News';
    $wilayah = $artikel?->wilayah;
    $gambar = $artikel?->gambar_url;
    $caption = $artikel?->keterangan_gambar ?: 'Foto: Dokumentasi Jabar Istimewa';
    $tanggal = $artikel?->tanggal_publikasi?->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H:i');
    $menit = $artikel?->estimasi_menit_baca ?? 1;
    $ringkasan = trim(strip_tags($artikel?->ringkasan ?? ''));
    $terkait = $terkait ?? collect();

    $inisial = collect(explode(' ', $penulis))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');

    $isi = $artikel?->isi_konten_html ?? '';
    $bacaJuga = $terkait->first();

    $galeri = ($artikel?->galeri ?? collect())
        ->filter(fn ($foto) => trim((string) ($foto->url ?? '')) !== '')
        ->values();
    $modeGaleri = in_array($artikel?->mode_galeri, ['slide', 'pagination', 'satu_halaman'], true)
        ? $artikel->mode_galeri
        : 'slide';

    $calloutMulai = null;
    $calloutAkhir = null;

    if ($bacaJuga && str_contains($isi, '</p>')) {
        $callout = '<div class="my-6 border-l-4 border-gold pl-4 py-0.5">'
            . '<p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-gold">Baca Juga</p>'
            . '<p class="mt-1 text-base sm:text-[17px] font-bold leading-snug">'
            . '<a href="' . e(route('berita.detail', $bacaJuga->slug)) . '" data-open-article="' . e($bacaJuga->id) . '" class="baca-juga-link text-slate-900 dark:text-slate-100 transition">'
            . e($bacaJuga->judul)
            . '</a></p></div>';
        $posisi = strpos($isi, '</p>') + 4;
        $calloutMulai = $posisi;
        $isi = substr($isi, 0, $posisi) . $callout . substr($isi, $posisi);
        $calloutAkhir = $calloutMulai + strlen($callout);
    }

    // Mode 1 Halaman: foto disisipkan otomatis ke badan artikel (naskah asli di DB tidak diubah).
    if ($modeGaleri === 'satu_halaman' && $galeri->isNotEmpty() && $isi !== '') {
        $figurGaleri = $galeri->map(function ($foto) use ($judul) {
            $keterangan = trim((string) ($foto->keterangan ?? ''));
            $alt = $keterangan !== '' ? $keterangan : $judul;
            $caption = $keterangan !== '' ? $keterangan : 'Foto: Dokumentasi Jabar Istimewa';

            return '<figure data-galeri-inline class="my-6">'
                . '<img src="' . e($foto->url) . '" alt="' . e($alt) . '" loading="lazy" decoding="async" class="w-full aspect-[16/9] object-cover rounded-lg bg-slate-100 dark:bg-forest-border" />'
                . '<figcaption class="mt-2 text-[12px] leading-relaxed text-slate-500 dark:text-slate-400">' . e($caption) . '</figcaption>'
                . '</figure>';
        })->values()->all();

        $posisiParagraf = [];
        $offset = 0;
        while (($pos = stripos($isi, '</p>', $offset)) !== false) {
            $akhir = $pos + 4;

            // Lewati paragraf di dalam callout "Baca Juga" agar figure tidak masuk ke kotak tersebut.
            if ($calloutMulai !== null && $akhir > $calloutMulai && $akhir <= $calloutAkhir) {
                $offset = $akhir;
                continue;
            }

            $sebelum = strtolower(substr($isi, 0, $akhir));
            // Jangan menyisipkan di dalam elemen figure/gambar yang sudah ada.
            if (substr_count($sebelum, '<figure') <= substr_count($sebelum, '</figure>')) {
                $posisiParagraf[] = $akhir;
            }
            $offset = $akhir;
        }

        if ($posisiParagraf === []) {
            $isi .= implode('', $figurGaleri);
        } elseif ($figurGaleri !== []) {
            $jumlahParagraf = count($posisiParagraf);
            $jumlahFoto = count($figurGaleri);
            $grup = array_fill(0, $jumlahParagraf, []);

            foreach ($figurGaleri as $indexFoto => $figure) {
                $target = min($jumlahParagraf - 1, (int) floor($indexFoto * $jumlahParagraf / $jumlahFoto));
                $grup[$target][] = $figure;
            }

            for ($p = $jumlahParagraf - 1; $p >= 0; $p--) {
                if ($grup[$p] === []) {
                    continue;
                }

                $posisi = $posisiParagraf[$p];
                $isi = substr($isi, 0, $posisi) . implode('', $grup[$p]) . substr($isi, $posisi);
            }
        }
    }

    // Panggung foto tunggal: foto utama jadi slide 1, foto galeri slide berikutnya.
    // Dipakai mode slide & pagination supaya pembaca tidak melihat dua foto bertumpuk.
    $slides = [];
    if ($galeri->isNotEmpty() && in_array($modeGaleri, ['slide', 'pagination'], true)) {
        if (trim((string) $gambar) !== '') {
            $slides[] = ['url' => $gambar, 'alt' => $judul, 'caption' => $caption];
        }

        foreach ($galeri as $foto) {
            $keteranganFoto = trim((string) ($foto->keterangan ?? ''));
            $slides[] = [
                'url' => $foto->url,
                'alt' => $keteranganFoto !== '' ? $keteranganFoto : $judul,
                'caption' => $keteranganFoto !== '' ? $keteranganFoto : 'Foto: Dokumentasi Jabar Istimewa',
            ];
        }
    }
    $pakaiPanggung = count($slides) > 1;
    $jumlahSlide = count($slides);
    $idPanggung = 'galeri-' . ($artikel?->id ?? 'artikel');

    $tautan = route('berita.detail', $artikel?->slug);
    $tautanEnc = rawurlencode($tautan);
    $judulEnc = rawurlencode($judul);
    $ikonTombol = 'w-9 h-9 rounded-full border border-slate-300 dark:border-forest-border text-slate-700 dark:text-slate-200 hover:text-forest hover:border-forest dark:hover:text-gold-light dark:hover:border-gold flex items-center justify-center transition shrink-0';
@endphp

<article data-reader-static data-article-id="{{ $artikel?->id }}" class="min-w-0">

    <div class="h-[3px] w-full bg-slate-100 dark:bg-forest-border/70 rounded-full overflow-hidden">
        <div data-reading-progress class="h-full bg-gradient-to-r from-forest via-gold to-gold-light w-0 transition-all duration-100"></div>
    </div>

    <div class="flex items-center gap-1.5 pt-3 text-[11.5px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium min-w-0">
        <a href="{{ route('berita') }}" data-reader-back class="inline-flex items-center gap-1 hover:text-forest dark:hover:text-gold-light shrink-0">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span class="font-bold">Kembali</span>
        </a>
        <span class="text-slate-300 dark:text-slate-600">|</span>
        <a href="{{ route('beranda') }}" class="hover:text-forest dark:hover:text-gold-light">Beranda</a>
        <i data-lucide="chevron-right" class="w-3 h-3"></i>
        <a href="{{ route('berita') }}" class="hover:text-forest dark:hover:text-gold-light">Berita</a>
        <i data-lucide="chevron-right" class="w-3 h-3"></i>
        <span class="text-slate-800 dark:text-slate-200 font-semibold truncate">{{ $kategori }}</span>
    </div>

    @if (auth()->user()?->peran?->slug === 'super-admin')
        <div
            x-show="editorMode"
            x-cloak
            data-editor-mode-panel
            class="mt-3 rounded-xl border border-gold/50 bg-gold-tint/60 dark:bg-forest-card px-3.5 py-3"
        >
            <div class="flex items-center justify-between gap-2 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <i data-lucide="images" class="w-4 h-4 text-forest dark:text-gold-light shrink-0"></i>
                    <p class="text-[12px] sm:text-[12.5px] font-extrabold uppercase tracking-[0.12em] text-forest dark:text-gold-light truncate">Mode Tampilan Galeri</p>
                </div>
                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 shrink-0">{{ $galeri->count() }} foto galeri</span>
            </div>

            <div class="mt-2.5 grid grid-cols-3 gap-1.5 sm:gap-2">
                @foreach ([
                    'slide' => ['label' => 'Slide', 'ikon' => 'gallery-horizontal'],
                    'pagination' => ['label' => 'Pagination', 'ikon' => 'book-open'],
                    'satu_halaman' => ['label' => '1 Halaman', 'ikon' => 'newspaper'],
                ] as $nilaiMode => $opsiMode)
                    @php $aktifMode = $modeGaleri === $nilaiMode; @endphp
                    <button
                        type="button"
                        wire:click="ubahModeGaleri('{{ $nilaiMode }}')"
                        wire:loading.attr="disabled"
                        data-editor-mode-option="{{ $nilaiMode }}"
                        aria-pressed="{{ $aktifMode ? 'true' : 'false' }}"
                        class="flex items-center justify-center gap-1.5 rounded-lg border px-1.5 sm:px-2 py-1.5 text-[11.5px] sm:text-xs font-bold transition disabled:opacity-60 disabled:cursor-wait {{ $aktifMode ? 'border-forest bg-forest text-white shadow-sm' : 'border-line dark:border-forest-border bg-white dark:bg-forest-charcoal text-slate-600 dark:text-slate-300 hover:border-gold/70' }}"
                    >
                        <i data-lucide="{{ $opsiMode['ikon'] }}" class="w-3.5 h-3.5 shrink-0"></i>
                        <span class="truncate">{{ $opsiMode['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <p
                class="mt-2 text-[10.5px] leading-relaxed text-slate-500 dark:text-slate-400"
                aria-live="polite"
                data-editor-mode-message
            >{{ $pesanMode !== '' ? $pesanMode : 'Panel ini hanya tampil untuk Super Admin.' }}</p>
        </div>
    @endif

    <h1 data-reader-title class="mt-3 text-[28px] sm:text-[36px] lg:text-[42px] font-extrabold leading-[1.12] tracking-[-0.02em] text-slate-900 dark:text-white">
        {{ $judul }}
    </h1>

    @if ($ringkasan !== '')
        <p class="mt-3 text-[15px] sm:text-[17px] leading-relaxed text-slate-600 dark:text-slate-300">
            {{ $ringkasan }}
        </p>
    @endif

    <div class="mt-5 pt-4 pb-4 border-t border-slate-200 dark:border-forest-border flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-10 h-10 rounded-full bg-slate-200 dark:bg-forest-border text-slate-500 dark:text-slate-200 font-bold flex items-center justify-center text-[13px] shrink-0">
                {{ $inisial ?: 'JI' }}
            </div>
            <div class="min-w-0">
                <p class="text-[12.5px] text-slate-500 dark:text-slate-400">
                    Oleh <span class="font-bold text-slate-900 dark:text-white">{{ $penulis }}</span>
                </p>
                <p class="text-[11.5px] text-slate-500 dark:text-slate-400">
                    Diterbitkan {{ $tanggal }} WIB
                    <span class="mx-1 text-slate-300 dark:text-slate-600">•</span>
                    {{ $menit }} menit baca
                </p>
            </div>
        </div>

        <div class="flex items-center gap-1.5">
            <button data-share-native data-share-title="{{ $judul }}" data-share-url="{{ $tautan }}" title="Bagikan" aria-label="Bagikan" class="hidden w-9 h-9 rounded-full border border-slate-300 dark:border-forest-border text-slate-700 dark:text-slate-200 hover:text-forest hover:border-forest dark:hover:text-gold-light dark:hover:border-gold flex items-center justify-center transition shrink-0">
                <i data-lucide="share-2" class="w-4 h-4"></i>
            </button>
            <button data-reader-bookmark title="Simpan Berita" aria-label="Simpan Berita" class="w-9 h-9 rounded-full border border-slate-300 dark:border-forest-border text-slate-700 dark:text-slate-200 hover:text-forest hover:border-forest dark:hover:text-gold-light dark:hover:border-gold flex items-center justify-center transition shrink-0">
                <i data-lucide="bookmark" class="w-4 h-4"></i>
            </button>
            <button data-share-copy title="Salin Tautan" aria-label="Salin Tautan" class="w-9 h-9 rounded-full border border-slate-300 dark:border-forest-border text-slate-700 dark:text-slate-200 hover:text-forest hover:border-forest dark:hover:text-gold-light dark:hover:border-gold flex items-center justify-center transition shrink-0">
                <i data-lucide="link-2" class="w-4 h-4"></i>
            </button>
            <button data-share-wa title="Bagikan ke WhatsApp" aria-label="Bagikan ke WhatsApp" class="w-9 h-9 rounded-full border border-slate-300 dark:border-forest-border text-slate-700 dark:text-slate-200 hover:text-forest hover:border-forest dark:hover:text-gold-light dark:hover:border-gold flex items-center justify-center transition shrink-0">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.65.07-.3-.15-1.25-.46-2.38-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.01-1.04 2.47s1.06 2.87 1.21 3.07c.15.2 2.09 3.2 5.07 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.75-.72 2-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35zM12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.21 4.79 1.21 5.46 0 9.91-4.45 9.91-9.91S17.5 2 12.04 2zm0 18.13c-1.53 0-3.03-.41-4.34-1.19l-.31-.18-3.12.82.83-3.04-.2-.32a8.2 8.2 0 0 1-1.26-4.36c0-4.54 3.7-8.23 8.24-8.23 4.54 0 8.23 3.69 8.23 8.23 0 4.54-3.69 8.27-8.27 8.27z"/></svg>
            </button>
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $tautanEnc }}" target="_blank" rel="noopener noreferrer" title="Bagikan ke Facebook" aria-label="Bagikan ke Facebook" class="{{ $ikonTombol }}">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5h2.5l.5-3h-3V8.6c0-.87.24-1.46 1.5-1.46H17V4.44c-.28-.04-1.23-.12-2.34-.12-2.31 0-3.9 1.41-3.9 4v2.18H8.25v3h2.5V21h2.75z"/></svg>
            </a>
            <a href="https://twitter.com/intent/tweet?url={{ $tautanEnc }}&text={{ $judulEnc }}" target="_blank" rel="noopener noreferrer" title="Bagikan ke X" aria-label="Bagikan ke X" class="{{ $ikonTombol }}">
                <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="currentColor" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-4.9-6.4L6.4 22H3.3l7.3-8.3L1.5 2h6.5l4.4 5.9L18.9 2zm-1.1 18.1h1.7L6.9 3.8H5l12.8 16.3z"/></svg>
            </a>
        </div>
    </div>

    {{-- Iklan leaderboard: setelah judul/meta, sebelum gambar utama & body. --}}
    <x-ui.ad-slot placement="berita.detail.top" class="mt-4" />

    @if ($pakaiPanggung)
        <section
            data-galeri
            data-galeri-mode="{{ $modeGaleri }}"
            data-galeri-autoplay="{{ $modeGaleri === 'slide' ? '1' : '0' }}"
            class="group/stage mt-2 min-w-0"
            aria-label="Galeri foto artikel"
            aria-roledescription="karosel"
        >
            <div class="mb-2 flex items-center justify-between gap-3 min-w-0">
                <h2 class="flex items-center gap-1.5 text-[11.5px] font-extrabold uppercase tracking-[0.14em] text-forest dark:text-gold-light">
                    <i data-lucide="images" class="w-3.5 h-3.5 shrink-0 text-gold"></i>
                    <span>Galeri Foto</span>
                </h2>
                <span data-galeri-counter aria-live="polite" class="shrink-0 text-[11px] font-bold tabular-nums tracking-[0.06em] text-slate-500 dark:text-slate-400">
                    01 <span class="text-slate-300 dark:text-slate-600">/</span> {{ str_pad((string) $jumlahSlide, 2, '0', STR_PAD_LEFT) }}
                </span>
            </div>

            <div data-galeri-viewport class="relative select-none touch-pan-y overflow-hidden rounded-xl border border-line dark:border-forest-border bg-slate-100 dark:bg-forest-charcoal">
                <div data-galeri-track class="flex transition-transform duration-[520ms] ease-out will-change-transform">
                    @foreach ($slides as $slide)
                        <figure id="{{ $idPanggung }}-slide-{{ $loop->index }}" data-galeri-item data-keterangan="{{ $slide['caption'] }}" class="w-full shrink-0" role="tabpanel" aria-labelledby="{{ $idPanggung }}-tab-{{ $loop->index }}">
                            <img src="{{ $slide['url'] }}" alt="{{ $slide['alt'] }}" width="1200" height="675" loading="{{ $loop->first ? 'eager' : 'lazy' }}" @if ($loop->first) fetchpriority="high" @endif decoding="async" draggable="false" class="pointer-events-none w-full aspect-[16/9] object-cover" />
                        </figure>
                    @endforeach
                </div>

                @if ($modeGaleri === 'slide')
                    <button type="button" data-galeri-prev aria-label="Foto sebelumnya" title="Foto sebelumnya" class="absolute left-2.5 top-1/2 z-10 grid h-8 w-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-forest ring-1 ring-black/5 transition duration-200 hover:bg-white active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold dark:bg-forest-card/90 dark:text-gold-light dark:ring-white/10 sm:opacity-0 sm:group-hover/stage:opacity-100 sm:group-focus-within/stage:opacity-100 sm:focus-visible:opacity-100">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </button>
                    <button type="button" data-galeri-next aria-label="Foto selanjutnya" title="Foto selanjutnya" class="absolute right-2.5 top-1/2 z-10 grid h-8 w-8 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-forest ring-1 ring-black/5 transition duration-200 hover:bg-white active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold dark:bg-forest-card/90 dark:text-gold-light dark:ring-white/10 sm:opacity-0 sm:group-hover/stage:opacity-100 sm:group-focus-within/stage:opacity-100 sm:focus-visible:opacity-100">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-1" role="tablist" aria-label="Pilih foto">
                @foreach ($slides as $slide)
                    <button type="button" id="{{ $idPanggung }}-tab-{{ $loop->index }}" data-galeri-dot="{{ $loop->index }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="{{ $idPanggung }}-slide-{{ $loop->index }}" aria-label="Foto {{ $loop->iteration }} dari {{ $jumlahSlide }}" class="galeri-seg min-w-0 flex-1 rounded-full py-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                        <span class="block h-[3px] rounded-full"></span>
                    </button>
                @endforeach
            </div>

            <div class="mt-0.5 flex items-start justify-between gap-4">
                <p data-galeri-caption class="min-h-[2.1rem] min-w-0 flex-1 text-[12px] leading-relaxed text-slate-500 dark:text-slate-400">{{ $slides[0]['caption'] }}</p>

                @if ($modeGaleri === 'pagination')
                    <div class="flex shrink-0 items-center gap-1.5">
                        <button type="button" data-galeri-prev aria-label="Foto sebelumnya" class="grid h-8 w-8 place-items-center rounded-full border border-slate-300 text-slate-600 transition hover:border-forest hover:text-forest focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold disabled:cursor-not-allowed disabled:opacity-40 dark:border-forest-border dark:text-slate-300 dark:hover:border-gold dark:hover:text-gold-light">
                            <i data-lucide="chevron-left" class="w-4 h-4"></i>
                        </button>
                        <button type="button" data-galeri-next class="inline-flex h-8 items-center gap-1 rounded-full bg-forest px-3.5 text-[11.5px] font-bold text-white transition hover:bg-forest-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40 dark:bg-gold dark:text-forest dark:hover:bg-gold-light">
                            <span>Lihat halaman selanjutnya</span>
                            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                @endif
            </div>
        </section>
    @else
        <figure class="mt-2">
            <img src="{{ $gambar }}" alt="{{ $judul }}" width="1200" height="675" loading="eager" fetchpriority="high" decoding="async" class="w-full aspect-[16/9] object-cover rounded-lg bg-slate-100 dark:bg-forest-border" />
            <figcaption class="mt-2 text-[12px] leading-relaxed text-slate-500 dark:text-slate-400">{{ $caption }}</figcaption>
        </figure>
    @endif

    <div class="mt-6 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
        <span class="font-bold uppercase tracking-wider text-forest dark:text-gold-light">
            {{ $kategori }}@if ($wilayah) <span class="text-slate-300 dark:text-slate-600">•</span> {{ $wilayah }}@endif
        </span>
        <div class="flex items-center gap-1">
            <span class="hidden sm:inline mr-1">Ukuran teks</span>
            <button data-font-size="sm" title="Perkecil Teks" aria-label="Perkecil Teks" class="px-2 py-1 rounded border border-slate-300 dark:border-forest-border hover:border-forest dark:hover:border-gold font-bold transition">A-</button>
            <button data-font-size="lg" title="Perbesar Teks" aria-label="Perbesar Teks" class="px-2 py-1 rounded border border-slate-300 dark:border-forest-border hover:border-forest dark:hover:border-gold font-bold transition">A+</button>
            <span class="mx-1 text-slate-300 dark:text-slate-600">|</span>
            <button data-tts title="Dengarkan Berita (Audio id-ID)" class="inline-flex items-center gap-1 px-2 py-1 rounded border border-slate-300 dark:border-forest-border hover:border-forest dark:hover:border-gold font-bold transition">
                <i data-lucide="volume-2" class="w-3.5 h-3.5 text-forest dark:text-gold-light"></i>
                <span data-tts-label>Dengarkan</span>
            </button>
        </div>
    </div>

    {{-- Tag artikel yang tertulis di naskah jadi tautan topik (sekali per tag). --}}
    @php
        $isi = \App\Support\TautanTag::tautkan($isi, $artikel?->tag_list ?? []);
    @endphp

    <div data-reader-body class="portal-article-body mt-3 text-slate-800 dark:text-slate-200 text-[16.5px] sm:text-[17.5px] leading-[1.85]">
        {!! \App\Support\IklanSisip::keParagraf($isi, 'berita.detail.in-article', \App\Support\IklanSisip::paragrafMinimal('berita.detail.in-article')) !!}

        @if ($artikel?->kutipan)
            <blockquote class="my-6 border-l-4 border-gold bg-gold-tint dark:bg-forest-charcoal/70 px-4 py-3 rounded-r-lg">
                <p class="font-serif text-base sm:text-lg font-bold text-forest-dark dark:text-gold-light leading-relaxed">
                    “{{ $artikel->kutipan }}”
                </p>
            </blockquote>
        @endif
    </div>

    {{-- Iklan penutup artikel: setelah body, sebelum sumber/reaksi/komentar. --}}
    <x-ui.ad-slot placement="berita.detail.end" class="mt-6" />

    @php
        $sumberUrl = trim((string) ($artikel?->url_sumber ?? ''));
        $sumberHost = null;
        if ($sumberUrl !== '' && preg_match('~^https?://~i', $sumberUrl)) {
            try {
                $sumberHost = parse_url($sumberUrl, PHP_URL_HOST) ?: null;
            } catch (\Throwable) {
                $sumberHost = null;
            }
        }
        $sumberLabel = trim((string) ($artikel?->sumber_media ?? '')) ?: $sumberHost;
    @endphp
    @if ($sumberUrl !== '' && $sumberHost)
        <p class="mt-5 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400">
            <span class="font-bold uppercase tracking-wider">Sumber:</span>
            <a href="{{ $sumberUrl }}" target="_blank" rel="noopener noreferrer nofollow" class="font-semibold text-forest dark:text-gold-light hover:underline">{{ $sumberLabel }}</a>
            @if ($sumberLabel !== $sumberHost)
                <span class="text-slate-400 dark:text-slate-500">({{ $sumberHost }})</span>
            @endif
        </p>
    @endif

    @if ($artikel?->tag_list)
        <div class="mt-5 pt-4 border-t border-slate-200 dark:border-forest-border flex flex-wrap items-center gap-1.5">
            <span class="text-[11px] font-bold text-slate-500 mr-1">Topik:</span>
            @foreach ($artikel->tag_list as $tag)
                <a href="{{ route('berita.tag', \Illuminate\Support\Str::slug($tag)) }}" class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-forest-charcoal border border-slate-200 dark:border-forest-border text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 hover:border-gold hover:text-forest dark:hover:text-gold-light transition">
                    #{{ $tag }}
                </a>
            @endforeach
        </div>
    @endif

    <div class="mt-5 pt-4 border-t border-slate-200 dark:border-forest-border space-y-2">
        <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bagaimana reaksi Anda?</p>
        <div data-reactions class="flex items-stretch gap-1 p-1 rounded-lg border border-line dark:border-forest-border bg-alabaster dark:bg-forest-card"></div>
    </div>

    <div class="mt-6 pt-4 border-t border-slate-200 dark:border-forest-border space-y-3">
        <h2 class="text-[15px] sm:text-base font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
            <i data-lucide="message-square" class="w-4 h-4 text-gold"></i>
            <span>Komentar Pembaca</span>
            <span data-comment-count class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-gold-tint dark:bg-forest-charcoal text-forest dark:text-gold-light">0</span>
        </h2>

        <form data-comment-form class="space-y-2 bg-alabaster dark:bg-forest-charcoal p-3.5 rounded-lg border border-slate-200 dark:border-forest-border">
            <input name="author" type="text" required placeholder="Nama Anda (misal: Kang Dedi)" class="w-full px-3 py-2 rounded-lg bg-white dark:bg-forest-card border border-slate-200 dark:border-forest-border text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-gold/50" />
            <textarea name="text" rows="2" required placeholder="Tulis tanggapan santun Anda..." class="w-full px-3 py-2 rounded-lg bg-white dark:bg-forest-card border border-slate-200 dark:border-forest-border text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-gold/50"></textarea>
            <div class="flex justify-end">
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-forest hover:bg-forest-hover text-white text-xs font-bold transition">Kirim</button>
            </div>
        </form>

        <div data-comments-list class="space-y-2.5"></div>
    </div>

    <div class="mt-7 pt-5 border-t border-slate-200 dark:border-forest-border space-y-3 pb-8">
        <h2 class="text-[15px] font-extrabold uppercase tracking-wider text-forest dark:text-gold-light">Berita Terkait</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($terkait as $rel)
                <article data-open-article="{{ $rel->id }}" class="cursor-pointer group">
                    <img src="{{ $rel->gambar_url }}" alt="{{ $rel->judul }}" width="640" height="400" loading="lazy" decoding="async" class="w-full aspect-[16/10] object-cover rounded-lg bg-slate-100 dark:bg-forest-border" />
                    <span class="mt-2 block text-[10px] font-bold uppercase tracking-wider text-gold">{{ $rel->kategori?->nama_kategori ?? 'Jabar News' }}</span>
                    <h3 class="mt-0.5 text-[13.5px] font-bold leading-snug text-slate-900 dark:text-slate-100 line-clamp-2 group-hover:text-forest dark:group-hover:text-gold-light transition">{{ $rel->judul }}</h3>
                </article>

                {{-- Kartu native di sela artikel terkait (setelah 2 kartu). --}}
                @if ($loop->index === 1)
                    <x-ui.ad-slot placement="berita.detail.native" varian="native" />
                @endif
            @endforeach
        </div>
    </div>
</article>
