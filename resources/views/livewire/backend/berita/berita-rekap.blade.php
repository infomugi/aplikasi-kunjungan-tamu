@php
    $hp = \App\Support\TemaPanel::hostinger();

    $pdfUrl = route('admin.berita.rekap.pdf', array_filter([
        'dari' => $dariAktif,
        'sampai' => $sampaiAktif,
        'q' => $kataKunciAktif,
        'status' => $statusAktif,
        'kategori' => $kategoriAktif !== 'Semua' ? $kategoriAktif : null,
        'urutkan' => $urutkanAktif !== 'terbaru' ? $urutkanAktif : null,
    ], fn ($nilai) => $nilai !== null && $nilai !== ''));

    $bolehUnduh = $total > 0 && $total <= $batas;
    $terlaluLuas = $total > $batas;

    $hariIni = now('Asia/Jakarta');
    $awalBulan = $hariIni->copy()->startOfMonth()->toDateString();
    $tanggalHariIni = $hariIni->toDateString();

    $filterAktifCount = ($statusDipilih !== 'published' ? 1 : 0)
        + ($kategoriDipilih !== 'Semua' ? 1 : 0)
        + ($cari !== '' ? 1 : 0)
        + ($urutkan !== 'terbaru' ? 1 : 0)
        + ((($dariAktif ?? '') !== $awalBulan || ($sampaiAktif ?? '') !== $tanggalHariIni) ? 1 : 0);

    $chipDasar = $hp
        ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5'
        : 'px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-1.5';
    $chipAktif = $hp
        ? 'bg-hpanel-purple text-white shadow-sm'
        : 'bg-slate-900 text-white shadow-sm ring-1 ring-slate-900/20';
    $chipIdle = $hp
        ? 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text'
        : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600 hover:text-slate-900 border border-slate-200/70';

    $inputTanggal = $hp
        ? 'h-7 px-1.5 rounded-md bg-white border border-gray-200/90 text-hpanel-text text-[11px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 cursor-pointer'
        : 'h-7 px-1.5 rounded-md bg-slate-50 border border-slate-200 text-slate-700 text-[11px] font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] cursor-pointer';

    $selectKelas = $hp
        ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10'
        : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]';

    $teksMuted = $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11px] font-medium text-slate-500';
    $teksUtama = $hp ? 'text-hpanel-text' : 'text-slate-900';

    $btnKembali = $hp
        ? 'inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg text-hpanel-muted hover:text-hpanel-text hover:bg-gray-100 font-medium text-[12px] transition-colors cursor-pointer whitespace-nowrap'
        : 'inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 font-medium text-[12px] transition-colors cursor-pointer whitespace-nowrap';

    $btnPdf = $hp
        ? 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-hpanel-purple hover:bg-hpanel-purpleHover text-white text-[13px] font-semibold border border-hpanel-purple shadow-sm transition-all cursor-pointer active:scale-95'
        : 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white text-xs font-bold shadow-sm transition-all cursor-pointer active:scale-95';

    $btnPdfMati = $hp
        ? 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-gray-100 border border-gray-200/90 text-gray-400 text-[13px] font-semibold cursor-not-allowed'
        : 'inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 text-xs font-bold cursor-not-allowed';

    $statusBadge = [
        'published' => $hp ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'draft' => 'bg-amber-50 text-amber-700 border-amber-200/80',
        'archived' => 'bg-slate-100 text-slate-600 border-slate-200',
    ];

    $tanggalChip = fn (string $dari, string $sampai): bool => ($dariAktif ?? '') === $dari && ($sampaiAktif ?? '') === $sampai;
@endphp

<div class="space-y-6">

    {{-- ================= NOTIFIKASI ================= --}}
    @if(session()->has('pesan'))
        <div class="flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 {{ $hp ? 'bg-white border-gray-200/90 text-hpanel-text text-[12.5px]' : 'bg-emerald-50 border-emerald-200/80 text-emerald-800 text-[12px] font-medium' }}">
            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0"></i>
            <span class="flex-1 min-w-0">{{ session('pesan') }}</span>
            <button type="button" @click="$el.parentElement.remove()" class="p-1 rounded-md {{ $hp ? 'text-gray-400 hover:text-hpanel-text hover:bg-gray-100' : 'text-emerald-500 hover:text-emerald-700 hover:bg-emerald-100' }} transition-colors cursor-pointer" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    @endif

    @if(session()->has('galat'))
        <div role="alert" class="flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 {{ $hp ? 'bg-white border-amber-200/90 text-hpanel-text text-[12.5px]' : 'bg-amber-50 border-amber-200/80 text-amber-900 text-[12px] font-medium' }}">
            <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-500 shrink-0 mt-0.5"></i>
            <span class="flex-1 min-w-0">{{ session('galat') }}</span>
            <button type="button" @click="$el.parentElement.remove()" class="p-1 rounded-md {{ $hp ? 'text-gray-400 hover:text-hpanel-text hover:bg-gray-100' : 'text-amber-600 hover:text-amber-800 hover:bg-amber-100' }} transition-colors cursor-pointer" aria-label="Tutup peringatan">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    @endif

    {{-- ================= HEADER ================= --}}
    <x-table.header
        title="Rekap Laporan Berita"
        subtitle="Susun rekap artikel berita berdasarkan tanggal, kategori, status, dan kata kunci, lalu buka laporan siap cetak."
        badge="Publikasi Media • Arsip & Rekap"
        icon="file-text"
        color="idds"
    >
        <x-slot:actions>
            <div class="flex items-center gap-1.5 flex-wrap justify-end">
                <a href="{{ route('admin.berita') }}" wire:navigate class="{{ $btnKembali }}" title="Kembali ke daftar berita">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Berita</span>
                </a>

                <div x-data="{ menyiapkan: false }" class="contents">
                    @if($bolehUnduh)
                        <a
                            href="{{ route('admin.berita.rekap.preview-pdf', array_filter([
                                'dari' => $dariAktif,
                                'sampai' => $sampaiAktif,
                                'q' => $kataKunciAktif,
                                'status' => $statusAktif,
                                'kategori' => $kategoriAktif !== 'Semua' ? $kategoriAktif : null,
                                'urutkan' => $urutkanAktif !== 'terbaru' ? $urutkanAktif : null,
                            ], fn ($nilai) => $nilai !== null && $nilai !== '')) }}"
                            class="{{ $btnPdf }}"
                            aria-label="Pratinjau rekap {{ $total }} artikel berita pada halaman siap cetak"
                        >
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                            <span>Pratinjau & Cetak ({{ number_format($total, 0, ',', '.') }} artikel)</span>
                        </a>
                    @else
                        <span class="{{ $btnPdfMati }}" aria-disabled="true" title="{{ $total === 0 ? 'Tidak ada artikel untuk diunduh' : 'Filter terlalu luas untuk diekspor' }}">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Pratinjau & Cetak</span>
                        </span>
                    @endif

                    <div
                        x-show="menyiapkan"
                        style="display: none"
                        class="fixed inset-0 z-[90] bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center px-4"
                        role="status"
                        aria-live="polite"
                    >
                        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 px-6 py-5 flex items-center gap-3 max-w-sm w-full">
                            <svg class="animate-spin h-5 w-5 text-[#0049B8]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <div class="min-w-0">
                                <p class="text-[13px] font-semibold text-slate-900">Menyiapkan PDF…</p>
                                <p class="text-[11.5px] text-slate-500">Berkas akan terunduh otomatis setelah selesai.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </x-slot:actions>
    </x-table.header>

    {{-- ================= KARTU STATISTIK (basis tanggal + kata kunci + kategori) ================= --}}
    <div class="hidden sm:grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3">
        <x-table.stats-card
            title="Total Artikel"
            :value="number_format($statistik['total'], 0, ',', '.')"
            unit="Artikel"
            subtitle="Semua status pada filter"
            icon="file-text"
            color="idds"
            :active="$statusDipilih === 'Semua'"
            loading-target="pilihRentang, resetSemuaFilter, setFilterStatus, setFilterKategori, updatedDari, updatedSampai, cari"
            wire:click="setFilterStatus('Semua')"
        />

        <x-table.stats-card
            title="Terbit"
            :value="number_format($statistik['published'], 0, ',', '.')"
            unit="Live"
            subtitle="Tayang di portal"
            icon="check-circle"
            color="emerald"
            :active="$statusDipilih === 'published'"
            :pulse="true"
            loading-target="setFilterStatus, pilihRentang, resetSemuaFilter, updatedDari, updatedSampai, cari"
            wire:click="setFilterStatus('published')"
        />

        <x-table.stats-card
            title="Draf"
            :value="number_format($statistik['draft'], 0, ',', '.')"
            unit="Draf"
            subtitle="Belum dipublikasi"
            icon="file-edit"
            color="amber"
            :active="$statusDipilih === 'draft'"
            loading-target="setFilterStatus, pilihRentang, resetSemuaFilter, updatedDari, updatedSampai, cari"
            wire:click="setFilterStatus('draft')"
        />

        <x-table.stats-card
            title="Arsip"
            :value="number_format($statistik['archived'], 0, ',', '.')"
            unit="Arsip"
            subtitle="Disimpan sebagai arsip"
            icon="archive"
            color="slate"
            :active="$statusDipilih === 'archived'"
            loading-target="setFilterStatus, pilihRentang, resetSemuaFilter, updatedDari, updatedSampai, cari"
            wire:click="setFilterStatus('archived')"
        />

        <x-table.stats-card
            title="Dengan Thumbnail"
            :value="number_format($statistik['dengan_gambar'], 0, ',', '.')"
            unit="Gambar"
            subtitle="Punya gambar utama"
            icon="image"
            color="cyan"
            loading-target="pilihRentang, resetSemuaFilter, setFilterKategori, updatedDari, updatedSampai, cari"
        />

        <x-table.stats-card
            title="Total Pembaca"
            :value="number_format($statistik['total_dilihat'], 0, ',', '.')"
            unit="Views"
            subtitle="Akumulasi jumlah dibaca"
            icon="eye"
            color="cyan"
            loading-target="pilihRentang, resetSemuaFilter, setFilterKategori, updatedDari, updatedSampai, cari"
        />
    </div>

    {{-- ================= FILTER BAR ================= --}}
    <x-table.filter-bar search-placeholder="Cari judul, ringkasan, atau isi berita..." search-model="cari">
        <x-slot:top>
            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 scrollbar-none w-full">
                <button
                    type="button"
                    wire:click="pilihRentang('bulan-ini')"
                    class="{{ $chipDasar }} {{ $tanggalChip($awalBulan, $tanggalHariIni) ? $chipAktif : $chipIdle }}"
                >
                    Bulan Ini
                </button>
                <button
                    type="button"
                    wire:click="pilihRentang('7-hari')"
                    class="{{ $chipDasar }} {{ $tanggalChip($hariIni->copy()->subDays(6)->toDateString(), $tanggalHariIni) ? $chipAktif : $chipIdle }}"
                >
                    7 Hari
                </button>
                <button
                    type="button"
                    wire:click="pilihRentang('30-hari')"
                    class="{{ $chipDasar }} {{ $tanggalChip($hariIni->copy()->subDays(29)->toDateString(), $tanggalHariIni) ? $chipAktif : $chipIdle }}"
                >
                    30 Hari
                </button>
                <button
                    type="button"
                    wire:click="pilihRentang('bulan-lalu')"
                    class="{{ $chipDasar }} {{ $tanggalChip($hariIni->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $hariIni->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()) ? $chipAktif : $chipIdle }}"
                >
                    Bulan Lalu
                </button>

                <span class="w-px h-4 shrink-0 {{ $hp ? 'bg-gray-200' : 'bg-slate-200' }}" aria-hidden="true"></span>

                <label class="inline-flex items-center gap-1 shrink-0 {{ $hp ? 'text-[11px] font-medium text-hpanel-muted' : 'text-[10px] font-bold uppercase tracking-wider text-slate-400' }}">
                    <i data-lucide="calendar" class="w-3 h-3"></i>
                    <span>Dari</span>
                    <input
                        type="date"
                        wire:model.live="dari"
                        class="{{ $inputTanggal }}"
                        aria-label="Tanggal awal rekap"
                    >
                </label>

                <label class="inline-flex items-center gap-1 shrink-0 {{ $hp ? 'text-[11px] font-medium text-hpanel-muted' : 'text-[10px] font-bold uppercase tracking-wider text-slate-400' }}">
                    <span>Sampai</span>
                    <input
                        type="date"
                        wire:model.live="sampai"
                        class="{{ $inputTanggal }}"
                        aria-label="Tanggal akhir rekap"
                    >
                </label>
            </div>
        </x-slot:top>

        <x-slot:actions>
            <div class="flex items-center {{ $hp ? 'gap-1.5' : 'gap-2' }} w-full lg:w-auto flex-wrap sm:flex-nowrap">
                {{-- Kategori --}}
                <select wire:model.live="kategoriDipilih" class="{{ $selectKelas }} transition-all cursor-pointer" aria-label="Filter kategori berita">
                    <option value="Semua">Semua Kategori</option>
                    @foreach($kategoriList as $kategori)
                        <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                    @endforeach
                </select>

                {{-- Status --}}
                <select wire:model.live="statusDipilih" class="{{ $selectKelas }} transition-all cursor-pointer" aria-label="Filter status publikasi">
                    <option value="Semua">Semua Status</option>
                    <option value="published">Status: Published</option>
                    <option value="draft">Status: Draft</option>
                    <option value="archived">Status: Archived</option>
                </select>

                {{-- Urutkan --}}
                <select wire:model.live="urutkan" class="{{ $selectKelas }} transition-all cursor-pointer" aria-label="Urutan artikel">
                    <option value="terbaru">Urutan: Terbaru</option>
                    <option value="terlama">Urutan: Terlama</option>
                    <option value="terpopuler">Terbanyak Dilihat</option>
                    <option value="judul_asc">Judul: A - Z</option>
                </select>

                {{-- Per halaman --}}
                <select wire:model.live="perPage" class="{{ $selectKelas }} transition-all cursor-pointer" aria-label="Jumlah baris per halaman">
                    <option value="10">10 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                </select>

                {{-- Reset filter aktif --}}
                @if($filterAktifCount > 0)
                    <button
                        type="button"
                        wire:click="resetSemuaFilter"
                        class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-600 border border-gray-200 hover:border-rose-200 text-[11.5px] font-medium' : 'h-10 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-xs font-bold' }} transition-all flex items-center gap-1.5 cursor-pointer active:scale-95 shrink-0"
                        title="Reset semua filter"
                    >
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset</span>
                        <span class="w-4 h-4 rounded-full {{ $hp ? 'bg-rose-100 text-rose-600' : 'bg-rose-200 text-rose-800' }} text-[10px] font-black flex items-center justify-center">{{ $filterAktifCount }}</span>
                    </button>
                @endif

                {{-- View switcher: tabel | grid (tersimpan di localStorage) --}}
                <div
                    x-data="{
                        mode: localStorage.getItem('kormi_rekap_view') || @js($tampilanMode),
                        setMode(val) {
                            this.mode = val;
                            localStorage.setItem('kormi_rekap_view', val);
                            $wire.set('tampilanMode', val);
                        }
                    }"
                    x-init="
                        if (localStorage.getItem('kormi_rekap_view') && localStorage.getItem('kormi_rekap_view') !== @js($tampilanMode)) {
                            $wire.set('tampilanMode', localStorage.getItem('kormi_rekap_view'));
                        }
                    "
                    class="{{ $hp ? 'h-8 flex items-center p-0.5 bg-gray-100 rounded-lg border border-gray-200 shrink-0' : 'h-10 flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200 shrink-0' }}"
                >
                    <button
                        type="button"
                        @click="setMode('tabel')"
                        :class="mode === 'tabel' ? '{{ $hp ? 'bg-white text-hpanel-text shadow-sm font-semibold' : 'bg-white text-slate-900 shadow-sm font-bold' }}' : '{{ $hp ? 'text-hpanel-muted hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'"
                        class="{{ $hp ? 'h-full px-2 rounded-md' : 'h-full px-2.5 rounded-lg' }} transition-all cursor-pointer flex items-center justify-center"
                        title="Tampilan Tabel Data"
                        aria-label="Tampilan tabel"
                    >
                        <i data-lucide="list" class="{{ $hp ? 'w-3.5 h-3.5' : 'w-4 h-4' }}"></i>
                    </button>
                    <button
                        type="button"
                        @click="setMode('grid')"
                        :class="mode === 'grid' ? '{{ $hp ? 'bg-white text-hpanel-text shadow-sm font-semibold' : 'bg-white text-slate-900 shadow-sm font-bold' }}' : '{{ $hp ? 'text-hpanel-muted hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'"
                        class="{{ $hp ? 'h-full px-2 rounded-md' : 'h-full px-2.5 rounded-lg' }} transition-all cursor-pointer flex items-center justify-center"
                        title="Tampilan Kartu / Grid"
                        aria-label="Tampilan grid kartu"
                    >
                        <i data-lucide="layout-grid" class="{{ $hp ? 'w-3.5 h-3.5' : 'w-4 h-4' }}"></i>
                    </button>
                </div>
            </div>
        </x-slot:actions>
    </x-table.filter-bar>

    @if($errors->has('dari') || $errors->has('sampai') || $errors->has('cari'))
        <p class="px-1 text-[11px] text-rose-600 {{ $hp ? '' : 'font-semibold' }}">{{ $errors->first() }}</p>
    @endif

    {{-- ================= PERINGATAN BATAS ================= --}}
    @if($terlaluLuas)
        <div role="alert" class="flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 {{ $hp ? 'bg-amber-50/70 border-amber-200/90 text-[12.5px] text-amber-900' : 'bg-amber-50 border-amber-200/80 text-[12px] font-medium text-amber-900' }}">
            <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-500 shrink-0 mt-0.5"></i>
            <div class="min-w-0">
                <p class="font-semibold">Filter terlalu luas: {{ number_format($total, 0, ',', '.') }} artikel.</p>
                <p class="mt-0.5">Maksimal {{ $batas }} artikel per PDF. Persempit rentang tanggal, kategori, atau gunakan kata kunci agar rekap tetap cepat dan terbaca.</p>
            </div>
        </div>
    @endif

    {{-- ================= DAFTAR ARTIKEL ================= --}}
    @if($tampilanMode === 'tabel')
        <x-table.card>
            <x-table.table loading-target="cari, statusDipilih, kategoriDipilih, urutkan, perPage, dari, sampai, pilihRentang, resetSemuaFilter, gotoPage, nextPage, previousPage">
                <x-table.thead>
                    <tr>
                        <x-table.th compact>Berita &amp; Publikasi</x-table.th>
                        <x-table.th compact align="right" class="hidden md:table-cell">Tanggal terbit</x-table.th>
                        <x-table.th compact class="hidden lg:table-cell">Kategori</x-table.th>
                        <x-table.th compact class="hidden md:table-cell">Status</x-table.th>
                        <x-table.th compact align="right" class="hidden xl:table-cell">Pembaca</x-table.th>
                        <x-table.th compact align="right">Aksi</x-table.th>
                    </tr>
                </x-table.thead>
                <x-table.tbody>
                    @forelse($daftarBerita as $berita)
                        @php
                            $punyaGambar = trim((string) $berita->gambar_utama) !== '';
                            $labelStatus = $statusLabel[$berita->status_publikasi] ?? ucfirst((string) $berita->status_publikasi);
                            $refId = \App\Services\BeritaRekapService::refId((string) $berita->id);
                            $tautan = trim((string) $berita->slug) !== '' ? route('berita.detail', $berita->slug) : '';
                            $ringkasanBaris = trim(strip_tags((string) $berita->ringkasan));
                            if ($ringkasanBaris === '') {
                                $ringkasanBaris = \Illuminate\Support\Str::limit(trim(strip_tags((string) $berita->isi_konten)), 140);
                            }
                            $namaKategori = $berita->kategori?->nama_kategori ?: 'Tanpa Kategori';
                            $warnaKategori = $berita->kategori?->kode_warna_hex ?: '#64748b';
                            $tanggalBaris = $berita->tanggal_publikasi
                                ? $berita->tanggal_publikasi->copy()->locale('id')->translatedFormat('d M Y')
                                : 'Belum terbit';
                            $badgeStatus = $statusBadge[$berita->status_publikasi] ?? $statusBadge['archived'];
                        @endphp
                        <x-table.tr wire:key="baris-rekap-{{ $berita->id }}">
                            <x-table.td compact>
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($punyaGambar)
                                        <img
                                            src="{{ $berita->gambar_url }}"
                                            class="w-14 h-10 rounded-lg object-cover border border-slate-200/80 shrink-0"
                                            alt=""
                                            loading="lazy"
                                            referrerpolicy="no-referrer"
                                        >
                                    @else
                                        <span class="w-14 h-10 rounded-lg bg-slate-100 border border-slate-200/80 text-slate-400 flex items-center justify-center shrink-0" aria-hidden="true">
                                            <i data-lucide="image-off" class="w-3.5 h-3.5"></i>
                                        </span>
                                    @endif

                                    <div class="min-w-0">
                                        <p class="{{ $hp ? 'font-semibold text-hpanel-text text-[13px]' : 'font-bold text-slate-900 text-[12.5px]' }} line-clamp-1 leading-tight">{{ $berita->judul }}</p>
                                        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11px] text-slate-400' }} line-clamp-1 leading-normal">{{ $ringkasanBaris !== '' ? $ringkasanBaris : 'Tanpa ringkasan' }}</p>
                                        <div class="mt-0.5 flex items-center gap-1.5 min-w-0">
                                            <p class="text-[9px] font-bold tracking-wide text-[#059669] truncate">REF-ID: #{{ $refId }}</p>
                                            <span class="md:hidden inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wide border shrink-0 {{ $badgeStatus }}">
                                                <span class="w-1 h-1 rounded-full shrink-0 {{ match($berita->status_publikasi) { 'published' => 'bg-emerald-500', 'draft' => 'bg-amber-500', 'archived' => 'bg-slate-400', default => 'bg-slate-300' } }}" aria-hidden="true"></span>
                                                {{ $labelStatus }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </x-table.td>

                            <x-table.td compact align="right" class="hidden md:table-cell whitespace-nowrap">
                                <span class="{{ $hp ? 'text-[12px] font-medium text-hpanel-text' : 'text-[11.5px] font-semibold text-slate-700' }}">{{ $tanggalBaris }}</span>
                                @if($berita->tanggal_publikasi)
                                    <span class="{{ $hp ? 'text-[10px] text-hpanel-muted' : 'text-[10px] font-bold text-slate-400' }}">WIB</span>
                                @endif
                            </x-table.td>

                            <x-table.td compact class="hidden lg:table-cell">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold border whitespace-nowrap"
                                    style="background-color: {{ $warnaKategori }}15; color: {{ $warnaKategori }}; border-color: {{ $warnaKategori }}30;"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ $warnaKategori }}"></span>
                                    <span>{{ $namaKategori }}</span>
                                </span>
                            </x-table.td>

                            <x-table.td compact class="hidden md:table-cell">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide border whitespace-nowrap {{ $badgeStatus }}">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ match($berita->status_publikasi) { 'published' => 'bg-emerald-500', 'draft' => 'bg-amber-500', 'archived' => 'bg-slate-400', default => 'bg-slate-300' } }}" aria-hidden="true"></span>
                                    {{ $labelStatus }}
                                </span>
                            </x-table.td>

                            <x-table.td compact align="right" class="hidden xl:table-cell whitespace-nowrap">
                                <span class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text' : 'text-[11.5px] font-bold text-slate-700' }} tabular-nums">{{ number_format((int) $berita->jumlah_dilihat, 0, ',', '.') }}</span>
                            </x-table.td>

                            <x-table.td compact align="right" class="whitespace-nowrap">
                                @if($tautan !== '')
                                    <a
                                        href="{{ $tautan }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold {{ $hp ? 'text-hpanel-purple hover:text-hpanel-purpleHover' : 'text-[#0049B8] hover:text-[#003580]' }}"
                                        aria-label="Buka artikel {{ $berita->judul }} di tab baru"
                                    >
                                        <span class="md:hidden">Buka</span>
                                        <span class="hidden md:inline">Buka artikel</span>
                                        <i data-lucide="external-link" class="w-3 h-3" aria-hidden="true"></i>
                                    </a>
                                @else
                                    <span class="{{ $teksMuted }}">Tautan tidak tersedia</span>
                                @endif
                            </x-table.td>
                        </x-table.tr>
                    @empty
                        <x-table.empty
                            colspan="6"
                            icon="file-search"
                            title="Tidak ada artikel pada filter ini"
                            description="Sesuaikan rentang tanggal, kata kunci, kategori, atau status publikasi. Rekap PDF hanya mencakup artikel berita, bukan laporan warga."
                            reset-action="resetSemuaFilter"
                            reset-text="Reset Semua Filter"
                        />
                    @endforelse
                </x-table.tbody>
            </x-table.table>

            <div class="{{ $hp ? 'px-5 py-3 border-t border-gray-100 bg-white' : 'px-6 py-4 border-t border-slate-100 bg-slate-50/50' }}">
                {{ $daftarBerita->links() }}
            </div>
        </x-table.card>
    @else
        {{-- ================= TAMPILAN GRID: KARTU LAPORAN ================= --}}
        <div class="flex flex-wrap items-center justify-between gap-2 px-0.5">
            <h2 class="{{ $hp ? 'text-[12.5px] font-semibold text-hpanel-text' : 'text-[12px] font-bold text-slate-900' }}">
                Kartu laporan
            </h2>
            <p class="{{ $teksMuted }}">
                {{ $daftarBerita->isNotEmpty() ? 'Menampilkan ' . $daftarBerita->firstItem() . '–' . $daftarBerita->lastItem() . ' dari ' . number_format($total, 0, ',', '.') . ' artikel' : 'Tidak ada artikel' }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @forelse($daftarBerita as $berita)
                @php
                    $punyaGambar = trim((string) $berita->gambar_utama) !== '';
                    $labelStatus = $statusLabel[$berita->status_publikasi] ?? ucfirst((string) $berita->status_publikasi);
                    $warnaTitik = match ($berita->status_publikasi) {
                        'published' => 'bg-emerald-500',
                        'draft' => 'bg-amber-500',
                        'archived' => 'bg-slate-400',
                        default => 'bg-slate-300',
                    };
                    $warnaLabelStatus = $berita->status_publikasi === 'draft' ? 'text-amber-700' : ($berita->status_publikasi === 'published' ? 'text-emerald-700' : 'text-slate-600');
                    $refId = \App\Services\BeritaRekapService::refId((string) $berita->id);
                    $tautan = trim((string) $berita->slug) !== '' ? route('berita.detail', $berita->slug) : '';
                    $ringkasan = trim(strip_tags((string) $berita->ringkasan));
                    if ($ringkasan === '') {
                        $ringkasan = \Illuminate\Support\Str::limit(trim(strip_tags((string) $berita->isi_konten)), 220);
                    }
                    $tanggalTerbit = $berita->tanggal_publikasi
                        ? $berita->tanggal_publikasi->copy()->locale('id')->translatedFormat('d M Y') . ' WIB'
                        : 'Tanpa tanggal';
                    $namaPenulis = $berita->penulis?->nama_lengkap ?: 'Redaksi';
                    $namaKategori = $berita->kategori?->nama_kategori ?: 'Tanpa Kategori';
                    $labelMeta = $hp ? 'text-[9px] font-semibold uppercase tracking-wide text-hpanel-muted' : 'text-[8.5px] font-black uppercase tracking-wider text-slate-400';
                    $nilaiMeta = $hp ? 'text-[11px] font-semibold text-hpanel-text' : 'text-[11px] font-bold text-slate-800';
                @endphp
                <article
                    wire:key="kartu-rekap-{{ $berita->id }}"
                    class="{{ $hp ? 'bg-white border border-gray-200/90 rounded-2xl shadow-[0_1px_3px_rgba(0,0,0,0.03)]' : 'bg-white border border-slate-200/80 rounded-2xl shadow-[0_1px_3px_rgba(0,0,0,0.03)]' }} overflow-hidden flex flex-col min-w-0"
                >
                    {{-- Kepala kartu: label + REF-ID --}}
                    <div class="px-3.5 pt-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="{{ $hp ? 'text-[9px] font-semibold uppercase tracking-[0.14em] text-hpanel-muted' : 'text-[9px] font-black uppercase tracking-[0.14em] text-slate-500' }}">Tautan Berita</span>
                            <span class="text-[9.5px] font-bold tracking-wide text-[#059669] tabular-nums">REF-ID: #{{ $refId }}</span>
                        </div>

                        {{-- Blok metadata --}}
                        <div class="mt-2 rounded-lg border px-2.5 py-2 grid grid-cols-2 sm:grid-cols-3 gap-x-3 gap-y-1.5 {{ $hp ? 'bg-gray-50/70 border-gray-200/90' : 'bg-slate-50/80 border-slate-200/80' }}">
                            <div class="min-w-0">
                                <p class="{{ $labelMeta }} truncate">Tanggal terbit</p>
                                <p class="{{ $nilaiMeta }} truncate">{{ $tanggalTerbit }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="{{ $labelMeta }} truncate">Media</p>
                                <p class="{{ $nilaiMeta }} truncate">{{ $namaSitus }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="{{ $labelMeta }} truncate">Status</p>
                                <p class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wide {{ $warnaLabelStatus }}">
                                    <span class="inline-block w-1.5 h-1.5 rounded-full {{ $warnaTitik }}" aria-hidden="true"></span>
                                    {{ $labelStatus }}
                                </p>
                            </div>
                            <div class="min-w-0">
                                <p class="{{ $labelMeta }} truncate">Penulis</p>
                                <p class="{{ $nilaiMeta }} truncate">{{ $namaPenulis }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="{{ $labelMeta }} truncate">Kategori</p>
                                <p class="{{ $nilaiMeta }} truncate">{{ $namaKategori }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="{{ $labelMeta }} truncate">Topik</p>
                                <p class="truncate text-[10.5px] font-bold uppercase tracking-wide text-[#059669]">#{{ $namaKategori }}</p>
                            </div>
                        </div>

                        {{-- Tautan artikel --}}
                        <div class="mt-2 pb-2.5 border-b border-dashed {{ $hp ? 'border-gray-200' : 'border-slate-200' }} flex items-start gap-1.5">
                            <span class="{{ $labelMeta }} shrink-0 pt-0.5">Tautan artikel</span>
                            @if($tautan !== '')
                                <a
                                    href="{{ $tautan }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="min-w-0 flex-1 truncate text-[10.5px] font-medium text-[#2563EB] hover:text-[#1D4ED8] hover:underline"
                                    aria-label="Buka artikel {{ $berita->judul }} di tab baru"
                                >{{ $tautan }}</a>
                                <i data-lucide="external-link" class="w-3 h-3 shrink-0 text-[#2563EB] mt-0.5" aria-hidden="true"></i>
                            @else
                                <span class="{{ $teksMuted }}">Tautan tidak tersedia</span>
                            @endif
                        </div>
                    </div>

                    {{-- Ribbon media --}}
                    <div class="px-3.5 py-1.5" style="background-color: #059669;">
                        <p class="text-[9.5px] font-bold uppercase tracking-wide text-white truncate">{{ $namaSitus }} &middot; {{ $namaPenulis }}</p>
                    </div>

                    {{-- Gambar hero (kartu bergambar) atau panel judul ringkas (tanpa gambar) --}}
                    @if($punyaGambar)
                        <div class="relative bg-slate-100 overflow-hidden" style="height: 220px;">
                            <img
                                src="{{ $berita->gambar_url }}"
                                alt="Ilustrasi artikel {{ $berita->judul }}"
                                class="w-full h-full object-cover"
                                loading="lazy"
                                referrerpolicy="no-referrer"
                            >
                            <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(15,23,42,0.92) 0%, rgba(15,23,42,0.45) 40%, rgba(15,23,42,0.05) 72%, rgba(15,23,42,0) 100%);" aria-hidden="true"></div>
                            <h3 class="absolute left-0 right-0 bottom-0 px-3.5 pb-2.5 text-[14px] font-bold leading-snug text-white line-clamp-2">{{ $berita->judul }}</h3>
                        </div>
                    @else
                        <div class="px-3.5 py-3.5" style="background-color: #0f172a;">
                            <p class="flex items-center gap-1.5 text-[9px] font-semibold uppercase tracking-wide text-slate-400">
                                <i data-lucide="image-off" class="w-3 h-3" aria-hidden="true"></i>
                                Tanpa gambar
                            </p>
                            <h3 class="mt-2 text-[13.5px] font-bold leading-snug text-white line-clamp-2">{{ $berita->judul }}</h3>
                        </div>
                    @endif

                    {{-- Ringkasan + aksi --}}
                    <div class="px-3.5 py-2.5 flex-1 flex flex-col">
                        <p class="text-[11px] leading-relaxed {{ $hp ? 'text-hpanel-muted' : 'text-slate-600' }} line-clamp-3">
                            {{ $ringkasan !== '' ? $ringkasan : 'Tidak ada ringkasan.' }}
                        </p>
                        <div class="mt-auto pt-2 flex items-center justify-between gap-2">
                            <span class="{{ $teksMuted }} inline-flex items-center gap-1">
                                <i data-lucide="eye" class="w-3 h-3" aria-hidden="true"></i>
                                {{ number_format((int) $berita->jumlah_dilihat, 0, ',', '.') }}x dibaca
                            </span>
                            @if($tautan !== '')
                                <a
                                    href="{{ $tautan }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-[10.5px] font-bold {{ $hp ? 'text-hpanel-purple hover:text-hpanel-purpleHover' : 'text-[#0049B8] hover:text-[#003580]' }}"
                                    aria-label="Buka artikel {{ $berita->judul }} di tab baru"
                                >
                                    Buka artikel
                                    <i data-lucide="arrow-up-right" class="w-3 h-3" aria-hidden="true"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="{{ $hp ? 'bg-white border border-gray-200/90 rounded-2xl' : 'bg-white border border-slate-200/80 rounded-2xl' }} px-6 py-10 text-center md:col-span-2 xl:col-span-3">
                    <div class="mx-auto w-11 h-11 rounded-xl flex items-center justify-center {{ $hp ? 'bg-gray-100 text-gray-400' : 'bg-slate-100 text-slate-400' }}">
                        <i data-lucide="file-search" class="w-5 h-5"></i>
                    </div>
                    <h3 class="mt-3 text-[13px] font-semibold {{ $teksUtama }}">Tidak ada artikel pada filter ini</h3>
                    <p class="mt-1 {{ $teksMuted }} max-w-md mx-auto">
                        Sesuaikan rentang tanggal, kata kunci, kategori, atau status publikasi. Rekap PDF hanya mencakup artikel berita, bukan laporan warga.
                    </p>
                    <button type="button" wire:click="resetSemuaFilter" class="mt-3 {{ $hp ? 'inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg bg-white border border-gray-200/90 text-hpanel-text text-[12px] font-semibold hover:bg-gray-50 transition-colors cursor-pointer' : 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-white border border-slate-200 text-slate-700 text-[11px] font-bold hover:bg-slate-50 transition-colors cursor-pointer' }}">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset filter</span>
                    </button>
                </div>
            @endforelse
        </div>

        @if($daftarBerita->hasPages())
            <div class="{{ $hp ? 'bg-white border border-gray-200/90 rounded-2xl px-5 py-3' : 'bg-white border border-slate-200/80 rounded-2xl px-5 py-3.5' }}">
                {{ $daftarBerita->links() }}
            </div>
        @endif
    @endif

    <p class="{{ $teksMuted }}">
        Catatan: PDF memuat maksimal {{ $batas }} artikel per unduhan dengan thumbnail dan isi konten lengkap. Nomor halaman otomatis dicetak pada setiap lembar.
    </p>
</div>