<div x-data x-init="$nextTick(() => window.prepareReportPages())">
    <nav class="toolbar" aria-label="Tindakan laporan">
        <div class="toolbar-inner">
            <div class="toolbar-identity">
                <svg class="toolbar-icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6M8 13h8M8 17h5"/></svg>
                <div><div class="toolbar-title">Rekap Berita</div><div class="toolbar-subtitle">Pratinjau cetak</div></div>
            </div>
            <div class="actions">
                <a href="{{ $rekapUrl }}" class="button">← Filter</a>
                @if($laporan)
                    <label class="page-picker"><span>Halaman</span>
                        <select aria-label="Lompat ke halaman laporan" @change="document.getElementById($event.target.value)?.scrollIntoView({ block: 'start' })">
                            <option value="report-cover">01 · Cover</option>
                            @foreach($laporan['artikel'] as $halaman)
                                <option value="report-article-{{ $halaman['nomor'] }}">{{ str_pad($halaman['nomor'] + 1, 2, '0', STR_PAD_LEFT) }} · {{ \Illuminate\Support\Str::limit($halaman['judul'], 42) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="button" class="button button-primary" x-data="{ sibuk: false }" :disabled="sibuk"
                        @click="sibuk = true; try { await window.prepareReportPages(); window.print(); } finally { sibuk = false; }">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v7H6zM17 12h1"/></svg>
                        <span x-text="sibuk ? 'Menyiapkan…' : 'Cetak laporan'">Cetak laporan</span>
                    </button>
                @endif
            </div>
        </div>
    </nav>

    <main class="workspace">
        <form class="report-filters" wire:submit="terapkanFilter" x-data="{ mode: @js($modePeriode) }" aria-label="Filter laporan berita">
            <div class="filter-heading"><strong>Filter laporan</strong><span>Berdasarkan tanggal publikasi</span></div>
            <div class="filter-fields">
                <label class="filter-field"><span>Periode</span>
                    <select wire:model="modePeriode" x-model="mode">
                        <option value="hari">Hari / tanggal</option>
                        <option value="rentang">Rentang tanggal</option>
                        <option value="bulan">Bulan</option>
                        <option value="tahun">Tahun</option>
                        <option value="semua">Semua waktu</option>
                    </select>
                </label>
                <label class="filter-field" x-show="mode === 'hari'" x-cloak><span>Tanggal</span><input type="date" wire:model="filterHari" :disabled="mode !== 'hari'" :required="mode === 'hari'"></label>
                <div class="filter-range" x-show="mode === 'rentang'" x-cloak>
                    <label class="filter-field"><span>Dari</span><input type="date" wire:model="filterDari" :disabled="mode !== 'rentang'" :required="mode === 'rentang'"></label>
                    <label class="filter-field"><span>Sampai</span><input type="date" wire:model="filterSampai" :disabled="mode !== 'rentang'" :required="mode === 'rentang'"></label>
                </div>
                <label class="filter-field" x-show="mode === 'bulan'" x-cloak><span>Bulan</span><input type="month" wire:model="filterBulan" :disabled="mode !== 'bulan'" :required="mode === 'bulan'"></label>
                <label class="filter-field" x-show="mode === 'tahun'" x-cloak><span>Tahun</span><input type="number" min="1900" max="9999" step="1" wire:model="filterTahun" :disabled="mode !== 'tahun'" :required="mode === 'tahun'"></label>
                <label class="filter-field filter-keyword"><span>Kata kunci</span><input type="search" wire:model="filterKeyword" maxlength="120" placeholder="Cari judul atau isi berita…"></label>
                <button type="submit" class="button button-primary" wire:loading.attr="disabled" wire:target="terapkanFilter"><span wire:loading.remove wire:target="terapkanFilter">Terapkan</span><span wire:loading wire:target="terapkanFilter">Memuat…</span></button>
            </div>
            @if($errors->any())
                <div class="filter-errors" role="alert">{{ $errors->first() }}</div>
            @endif
        </form>
        @if(! $laporan)
            <section class="empty" role="status">
                <div class="eyebrow">Rekap laporan berita</div>
                <h1>{{ $terlaluLuas ? 'Persempit cakupan laporan' : 'Belum ada artikel' }}</h1>
                <p>{{ $terlaluLuas ? 'Ditemukan ' . number_format($totalArtikel, 0, ',', '.') . ' artikel. Maksimal ' . $batasArtikel . ' artikel per laporan. Pilih periode atau kategori yang lebih spesifik.' : 'Tidak ada artikel yang cocok dengan filter ini. Sesuaikan periode, status, kategori, atau kata kunci.' }}</p>
                <a href="{{ $rekapUrl }}" class="button button-primary">Kembali ke filter</a>
            </section>
        @else
            <div class="preview-note"><div class="preview-badges"><span>A4 · Potret</span><span>{{ $laporan['total'] }} artikel</span><span>{{ $laporan['total'] + 1 }} halaman</span></div><p>Simpan PDF melalui dialog cetak.</p></div>
            <div class="pages">
                <section id="report-cover" class="paper report-cover" aria-label="Cover laporan berita">
                    @if($laporan['situs']['logo'])
                        <img class="cover-watermark" src="{{ $laporan['situs']['logo'] }}" alt="" aria-hidden="true">
                    @endif
                    <div class="cover-frame" aria-hidden="true"></div>
                    <header class="brand-row">
                        <div class="brand">
                            @if($laporan['situs']['logo'])<img src="{{ $laporan['situs']['logo'] }}" alt="" width="30" height="30">@endif
                            <div><span>{{ $laporan['situs']['nama'] }}</span><small class="brand-caption">ARSIP & DOKUMENTASI MEDIA</small></div>
                        </div>
                        <div class="edition"><span class="edition-label">LAPORAN PUBLIKASI</span><span class="edition-caption">Dokumentasi terstruktur</span></div>
                    </header>
                    <div class="cover-heading">
                        <span class="cover-number" aria-hidden="true">PUBLIKASI & DOKUMENTASI</span>
                        <div class="cover-rule" aria-hidden="true"></div><h1>Laporan<br>Rekap Berita<span class="cover-dot">.</span></h1>
                        <p>Dokumentasi publikasi dan informasi<br>{{ $laporan['situs']['nama'] }}</p>
                    </div>
                    <div class="cover-period">
                        <div class="eyebrow">Periode laporan</div>
                        <strong>{{ $laporan['filter']['periode'] }}</strong>
                        <div class="cover-stats">
                            <div><b>{{ number_format($laporan['total'], 0, ',', '.') }}</b><span>Artikel terdokumentasi</span></div>
                            <div><b>{{ collect($laporan['artikel'])->pluck('kategori')->unique()->count() }}</b><span>Kategori tercakup</span></div>
                        </div>
                    </div>
                    <dl class="cover-details">
                        <div><dt>Status publikasi</dt><dd>{{ $laporan['filter']['status'] }}</dd></div>
                        <div><dt>Kategori</dt><dd>{{ $kategoriLabel }}</dd></div>
                        <div><dt>Kata kunci</dt><dd>{{ $laporan['filter']['kata_kunci'] ?: 'Semua kata kunci' }}</dd></div>
                        <div><dt>Urutan</dt><dd>{{ $urutanLabel }}</dd></div>
                    </dl>
                    <footer class="report-footer"><div><span class="footer-label">REKAP PUBLIKASI · {{ $laporan['situs']['nama'] }}</span><span class="footer-date">Disusun {{ $laporan['dicetak'] }}</span></div><div class="page-number"><span>HALAMAN</span><strong>01 <small>/ {{ str_pad($laporan['total'] + 1, 2, '0', STR_PAD_LEFT) }}</small></strong></div></footer>
                </section>
                @foreach($laporan['artikel'] as $item)
                    <article id="report-article-{{ $item['nomor'] }}" class="paper article-paper" aria-label="Artikel {{ $item['nomor'] }}: {{ $item['judul'] }}">
                        <header class="brand-row">
                            <div class="brand">
                                @if($laporan['situs']['logo'])<img src="{{ $laporan['situs']['logo'] }}" alt="" width="30" height="30">@endif
                                <div><span>{{ $laporan['situs']['nama'] }}</span><small class="brand-caption">ARSIP & DOKUMENTASI MEDIA</small></div>
                            </div>
                            <div class="edition"><span class="edition-label">REKAP LAPORAN BERITA</span><span class="edition-caption">{{ $laporan['filter']['periode'] }}</span></div>
                        </header>
                        <header class="article-header">
                            <div class="article-top"><span class="ref"><b>{{ str_pad($item['nomor'], 2, '0', STR_PAD_LEFT) }}</b> ARTIKEL · REF #{{ $item['ref_id'] }}</span><span class="status">{{ $item['status'] }}</span></div>
                            <h1>{{ $item['judul'] }}</h1>
                            <dl class="metadata">
                                <div><dt>Penulis / redaksi</dt><dd>{{ $item['penulis'] }}</dd></div>
                                <div><dt>Tanggal publikasi</dt><dd>{{ $item['tanggal'] }}</dd></div>
                                <div><dt>Kategori</dt><dd>{{ $item['kategori'] }}</dd></div>
                            </dl>
                        </header>
                        @if($item['gambar'])
                            <figure class="feature"><img src="{{ $item['gambar'] }}" alt="Ilustrasi: {{ $item['judul'] }}"></figure>
                        @endif
                        @php
                            // Preserve word separation between HTML blocks before making a plain-text excerpt.
                            $teksArtikel = preg_replace('/<[^>]+>/u', ' ', $item['isi'] !== '' ? $item['isi'] : $item['ringkasan']);
                            $teksArtikel = trim(preg_replace('/\s+/u', ' ', html_entity_decode($teksArtikel, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                            $kataArtikel = preg_split('/\s+/u', $teksArtikel, -1, PREG_SPLIT_NO_EMPTY);
                            $dipotong = count($kataArtikel) > 140;
                            $cuplikan = $dipotong ? implode(' ', array_slice($kataArtikel, 0, 140)) . '…' : $teksArtikel;
                        @endphp
                        <div class="content-window">
                            <div class="content">
                                @if($cuplikan !== '')
                                    <p>{{ $cuplikan }}</p>
                                @else
                                    <p><em>Konten teks artikel lengkap tidak tersedia.</em></p>
                                @endif
                            </div>
                        </div>
                        @php
                            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query([
                                'data' => $item['tautan_qr'],
                                'size' => '400x400',
                                'format' => 'png',
                                'ecc' => 'M',
                                'qzone' => 4,
                            ], '', '&', PHP_QUERY_RFC3986);
                        @endphp
                        <div class="source source-with-qr">
                            <div class="source-copy">
                        @if(!empty($item['tags']))
                            <div class="article-tags" aria-label="Tag berita">
                                <span class="tags-label">TAG BERITA</span>
                                <div class="tag-list">
                                    @foreach($item['tags'] as $tag)
                                        <span class="tag-chip">#{{ $tag }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                                <div class="source-link-block">
                                <a href="{{ $item['tautan_qr'] }}" target="_blank" rel="noopener noreferrer">
                                    <strong>Selengkapnya ↗</strong>
                                    <span class="source-url">{{ $item['tautan_qr'] }}</span>
                                </a>
                                <p class="qr-hint">{{ $item['status_kunci'] === 'published' && $item['tautan'] ? 'Pindai QR untuk berita lengkap.' : 'Pindai QR ke editor · Login CMS diperlukan.' }}</p>
                                </div>
                            </div>
                            <a class="article-qr" href="{{ $item['tautan_qr'] }}" target="_blank" rel="noopener noreferrer"
                                aria-label="Buka berita: {{ $item['judul'] }}" x-data="{ gagal: false }">
                                <img src="{{ $qrUrl }}" width="120" height="120" alt="QR code tautan berita" referrerpolicy="no-referrer"
                                    x-show="!gagal" x-on:error="gagal = true">
                                <span class="qr-fallback" x-show="gagal" style="display: none">QR tidak tersedia.<br>Gunakan tautan Selengkapnya.</span>
                            </a>
                        </div>
                        <footer class="report-footer"><div><span class="footer-label">REKAP PUBLIKASI · {{ $laporan['situs']['nama'] }}</span><span class="footer-date">Disusun {{ $laporan['dicetak'] }}</span></div><div class="page-number"><span>HALAMAN</span><strong>{{ str_pad($item['nomor'] + 1, 2, '0', STR_PAD_LEFT) }} <small>/ {{ str_pad($laporan['total'] + 1, 2, '0', STR_PAD_LEFT) }}</small></strong></div></footer>
                    </article>
                @endforeach
            </div>
        @endif
    </main>
</div>
