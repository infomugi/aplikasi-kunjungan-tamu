@php
    $hp = \App\Support\TemaPanel::hostinger();

    $labelJenis = ['json' => 'REST JSON', 'rss' => 'RSS / Atom'];
    $labelAuth = ['none' => 'Tanpa autentikasi', 'header' => 'Header kustom', 'query' => 'Query string', 'bearer' => 'Bearer token'];

    $labelPublish = [
        'tidak' => 'Manual',
        'draft' => 'Draft otomatis',
        'langsung' => 'Otomatis',
        'terjadwal' => 'Terjadwal',
    ];

    $tabs = [
        'sumber' => ['label' => 'Sumber', 'ikon' => 'plug'],
        'penampungan' => ['label' => 'Penampungan', 'ikon' => 'inbox'],
        'antrian' => ['label' => 'Antrian Rewrite', 'ikon' => 'list-restart'],
        'keyword' => ['label' => 'Keyword', 'ikon' => 'list-checks'],
        'log' => ['label' => 'Log Sinkron', 'ikon' => 'history'],
        'jadwal' => ['label' => 'Penjadwalan & Status', 'ikon' => 'clock'],
    ];

    $labelStatusItem = [
        'menunggu' => 'Menunggu',
        'draft' => 'Draft',
        'terbit' => 'Terbit',
        'ditolak' => 'Ditolak',
    ];

    $badgeStatusItem = [
        'menunggu' => 'amber',
        'draft' => 'sky',
        'terbit' => 'emerald',
        'ditolak' => 'neutral',
    ];

    $labelRewriteItem = [
        'nonaktif' => ['Nonaktif', 'neutral'],
        'dijadwalkan' => ['Antrean AI', 'purple'],
        'dilewati' => ['AI dilewati', 'amber'],
        'berhasil' => ['AI selesai', 'emerald'],
        'gagal' => ['AI gagal', 'rose'],
    ];

    // Token tampilan — satu sumber kebenaran untuk kedua tema (FR-20).
    $clsSection = $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-[13px] font-bold text-slate-800';
    $clsSectionLabel = $hp ? 'text-[13px] font-semibold text-hpanel-text mb-2' : 'text-[13px] font-bold text-slate-800 mb-2';
    $clsLabel = $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-[13px] font-bold text-slate-700';
    $clsKartu = $hp ? 'bg-white rounded-2xl border border-gray-200/90 shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'bg-white rounded-xl border border-slate-200';
    $clsKartuDalam = $hp ? 'rounded-xl border border-gray-200/90 bg-white' : 'rounded-xl border border-slate-200 bg-white';
    $clsMeta = $hp ? 'text-[11px] text-hpanel-muted' : 'text-[11px] text-slate-500';
    $clsMetaTight = $hp ? 'text-[11px] text-hpanel-muted mt-1 break-words' : 'text-[11px] text-slate-500 mt-1 break-words';
    $clsMuted = $hp ? 'text-hpanel-muted' : 'text-slate-500';
    $clsCell = $hp ? 'text-[12.5px] font-semibold text-hpanel-text' : 'text-[12.5px] font-bold text-slate-800';
    $clsCellKecil = $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-[12.5px] font-semibold text-slate-700';
    $clsLink = $hp ? 'text-[12.5px] font-semibold text-hpanel-purple hover:underline' : 'text-[12.5px] font-bold text-sky-700 hover:underline';
    $clsPill = $hp ? 'bg-hpanel-purpleLight border border-hpanel-purple/20 text-hpanel-purple' : 'bg-sky-50 border border-sky-200 text-sky-800';
    $clsPillText = $hp ? 'text-[11px] font-semibold' : 'text-[11px] font-bold';
    $clsMenu = $hp ? 'fixed z-[80] w-48 rounded-xl border border-gray-200 bg-white p-1 shadow-xl' : 'fixed z-[80] w-48 rounded-xl border border-slate-200 bg-white p-1 shadow-xl';
    $clsBlok = $hp ? 'p-3 rounded-xl bg-gray-50 border border-gray-200/80' : 'p-3 rounded-xl bg-slate-50 border border-slate-200';
    $clsDetail = $hp ? 'rounded-xl border border-gray-200/90 bg-gray-50/40 p-3' : 'rounded-xl border border-slate-200 bg-slate-50/50 p-3';
    $clsCheckbox = $hp ? 'text-hpanel-purple focus:ring-hpanel-purple' : 'text-sky-600 focus:ring-sky-600';
    $clsBorder = $hp ? 'border-gray-100' : 'border-slate-200';
    $clsIkonBlok = $hp ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'bg-sky-50 text-sky-700';
    $clsTabAktif = $hp ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'bg-sky-600 text-white shadow-sm';
    $clsTabIdle = $hp ? 'text-gray-500 hover:text-hpanel-text hover:bg-gray-50' : 'text-slate-500 hover:text-slate-800 hover:bg-slate-100/80';
    $clsTabIkon = $hp ? 'text-hpanel-purple' : 'text-white';
    $clsGap = $hp ? 'gap-1.5' : 'gap-2';
    $clsTutup = $hp ? 'text-hpanel-muted hover:text-hpanel-text p-1.5 rounded-lg cursor-pointer' : 'text-slate-500 hover:text-slate-700 p-1.5 rounded-lg cursor-pointer';
    $clsSegmen = $hp ? 'bg-gray-100 rounded-xl border border-gray-200/70' : 'bg-slate-100 rounded-xl border border-slate-200';
    $clsSegmenAktif = $hp ? 'bg-white text-hpanel-purple shadow-sm' : 'bg-white text-sky-700 shadow-sm';
    $clsSegmenIdle = $hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800';
    $clsMiniBorder = $hp ? 'border-gray-200 bg-white' : 'border-violet-200 bg-white';
    $clsMiniHead = $hp ? 'bg-gray-50 text-hpanel-muted' : 'bg-violet-50 text-violet-700';
    $clsMiniRow = $hp ? 'border-gray-100' : 'border-violet-100';


    $clsMenuItem = $hp ? 'w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-[12.5px] font-medium text-hpanel-text hover:bg-gray-50 text-left cursor-pointer' : 'w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-[12.5px] font-semibold text-slate-700 hover:bg-slate-50 text-left cursor-pointer';
    $clsMenuItemDanger = $hp ? 'w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-[12.5px] font-medium text-hpanel-red hover:bg-rose-50 text-left cursor-pointer' : 'w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-[12.5px] font-semibold text-rose-600 hover:bg-rose-50 text-left cursor-pointer';

    $selectKelasItem = $hp
        ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12.5px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10'
        : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-[12.5px] font-semibold focus:outline-none focus:ring-2 focus:ring-sky-600/20 focus:border-sky-600';

    $badgeStatusSumber = [
        'ok' => 'emerald',
        'sebagian' => 'amber',
        'error' => 'rose',
        'belum' => 'neutral',
    ];
    $badgeStatusBatch = [
        'menunggu' => 'sky',
        'memproses' => 'amber',
        'dijeda' => 'indigo',
        'selesai' => 'emerald',
        'gagal' => 'rose',
        'dibatalkan' => 'neutral',
    ];
@endphp

<div class="space-y-5" @if($adaBatchAktif && $tabAktif === 'log') wire:poll.5s="segarkanLog" @elseif($tabAktif === 'antrian' && ($dataAntrean['aktif'] ?? false) && ! ($dataAntrean['dijeda'] ?? false)) wire:poll.3s="prosesItemAntrean" @elseif($adaRewriteAktif && $tabAktif === 'penampungan') wire:poll.3s @endif>

    @if(session()->has('pesan'))
        <x-ui.alert type="success" dismissible>{{ session('pesan') }}</x-ui.alert>
    @endif

    @if(session()->has('error'))
        <x-ui.alert type="danger" dismissible>{{ session('error') }}</x-ui.alert>
    @endif

    <x-table.header
        title="Integrasi Berita"
        subtitle="Kelola sumber, keyword, penampungan, dan log."
        badge="Berita • Sumber Eksternal"
        icon="rss"
        color="idds"
    />

    <div class="{{ $hp ? 'bg-white p-1 rounded-xl border border-gray-200/90 shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'bg-white p-1.5 rounded-2xl border border-slate-200/80 shadow-xs' }}">
        <div class="flex items-center gap-1 overflow-x-auto scrollbar-none" role="tablist" aria-label="Tab Integrasi Berita">
            @foreach($tabs as $kunci => $tab)
                <button
                    type="button"
                    role="tab"
                    id="tab-integrasi-{{ $kunci }}"
                    aria-selected="{{ $tabAktif === $kunci ? 'true' : 'false' }}"
                    aria-controls="panel-integrasi-{{ $kunci }}"
                    wire:click="setTab('{{ $kunci }}')"
                    class="px-3.5 py-2 sm:px-4 sm:py-2.5 rounded-lg sm:rounded-xl text-[13px] font-semibold transition-colors flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-600 focus-visible:ring-offset-2 {{ $tabAktif === $kunci ? $clsTabAktif : $clsTabIdle }}"
                >
                    <i data-lucide="{{ $tab['ikon'] }}" class="w-4 h-4 {{ $tabAktif === $kunci ? $clsTabIkon : $clsMuted }}" aria-hidden="true"></i>
                    <span>{{ $tab['label'] }}</span>
                    @if($kunci === 'log' && $adaBatchAktif)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse" aria-label="Ada proses sinkron berjalan"></span>
                    @elseif($kunci === 'penampungan' && $adaRewriteAktif)
                        <span class="w-1.5 h-1.5 rounded-full bg-violet-500 animate-pulse" aria-label="Rewrite AI berjalan"></span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    @if($tabAktif === 'sumber')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <x-ui.stat-card title="Sumber" :value="$daftarSumber->count()" icon="plug" description="Terdaftar" />
            <x-ui.stat-card title="Aktif" :value="$daftarSumber->where('aktif', true)->count()" icon="toggle-right" description="Diizinkan sinkron" />
            <x-ui.stat-card title="Jatuh Tempo" :value="$jumlahJatuhTempo" icon="alarm-clock" badge-type="amber" description="Menunggu jadwal" />
            <x-ui.stat-card
                title="Terakhir Sinkron"
                :value="$terakhirSinkron ? $terakhirSinkron->timezone('Asia/Jakarta')->format('d/m/Y H.i') : 'Belum ada'"
                icon="history"
                :description="$terakhirSinkron ? 'WIB · semua sumber' : 'Semua sumber'"
            />
        </div>

        <div id="panel-integrasi-sumber" role="tabpanel" aria-labelledby="tab-integrasi-sumber" class="space-y-5">
            <div class="{{ $clsKartu }} flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 px-3 py-2.5">
                <div class="min-w-0">
                    <p class="{{ $clsSection }}">Daftar Sumber</p>
                    <p class="{{ $clsMeta }}">{{ $daftarSumber->count() }} sumber terdaftar · {{ $jumlahJatuhTempo }} jatuh tempo</p>
                </div>
                <x-ui.button type="button" variant="primary" icon="plus" wire:click="bukaFormTambah" class="w-full sm:w-auto justify-center">
                    Tambah Sumber
                </x-ui.button>
            </div>

@if($formTerbuka)
            <div wire:key="form-sumber-berita" class="space-y-4">
                <x-form.card
                    :title="$editId ? 'Ubah Sumber Integrasi' : 'Tambah Sumber Integrasi'"
                    subtitle="Koneksi dan autentikasi endpoint sumber berita."
                    icon="plug"
                >
                    <x-slot:headerActions>
                        <button type="button" wire:click="tutupForm" class="{{ $clsTutup }}" aria-label="Tutup form">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </x-slot:headerActions>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button type="button" variant="secondary" size="sm" icon="wand-sparkles" wire:click="terapkanPresetSimanis">
                            Gunakan Preset Simanis (Infomugi)
                        </x-ui.button>
                        <span class="{{ $clsMeta }}">Mengisi base URL, mode keyword → news, pemetaan, dan pembersih boilerplate.</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="lg:col-span-2">
                            <x-form.field label="Nama Sumber" name="nama" :required="true">
                                <x-form.input name="nama" wire:model="nama" placeholder="Contoh: Antara Jabar" />
                            </x-form.field>
                        </div>
                        <x-form.field label="Jenis" name="jenis" :required="true">
                            <x-form.select name="jenis" wire:model.live="jenis">
                                <option value="json">REST JSON</option>
                                <option value="rss">RSS / Atom</option>
                            </x-form.select>
                        </x-form.field>
                        <x-form.field label="Metode" name="metode">
                            <x-form.select name="metode" wire:model="metode">
                                <option value="GET">GET</option>
                                <option value="POST">POST</option>
                            </x-form.select>
                        </x-form.field>
                        <div class="lg:col-span-4">
                            <x-form.field label="Endpoint" name="endpoint" :required="true" hint="URL absolut http/https atau path relatif yang diawali &quot;/&quot;. Redirect, alamat lokal/privat, dan respons > 3 MB ditolak setelah resolusi.">
                                <x-form.input name="endpoint" wire:model="endpoint" placeholder="https://api.contoh.com/v1/articles atau /api/v1/artikel" class="font-mono" />
                            </x-form.field>
                        </div>
                        <div class="lg:col-span-3">
                            <x-form.field label="Base URL (opsional)" name="baseUrl" :hint="'Kosong = memakai base URL global (' . $baseUrlGlobal . '). Bisa diubah di tab Penjadwalan.'">
                                <x-form.input name="baseUrl" wire:model="baseUrl" :placeholder="$baseUrlGlobal" class="font-mono" />
                            </x-form.field>
                        </div>
                        <x-form.field label="Mode Ambil" name="mode">
                            <x-form.select name="mode" wire:model.live="mode">
                                <option value="list">Satu endpoint (list)</option>
                                <option value="keyword_news">Parent → detail (keyword_news)</option>
                            </x-form.select>
                        </x-form.field>
                    </div>

                    <div class="pt-1">
                        <p class="{{ $clsLabel }} mb-2">Autentikasi</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <x-form.field label="Tipe" name="auth_tipe">
                                <x-form.select name="auth_tipe" wire:model.live="auth_tipe">
                                    @foreach($labelAuth as $nilai => $label)
                                        <option value="{{ $nilai }}">{{ $label }}</option>
                                    @endforeach
                                </x-form.select>
                            </x-form.field>
                            @if(in_array($auth_tipe, ['header', 'query'], true))
                                <x-form.field :label="$auth_tipe === 'query' ? 'Nama Parameter' : 'Nama Header'" name="auth_nama" :required="true">
                                    <x-form.input name="auth_nama" wire:model="auth_nama" :placeholder="$auth_tipe === 'query' ? 'api_key' : 'X-Api-Key'" />
                                </x-form.field>
                            @endif
                            @if($auth_tipe !== 'none')
                                <div class="sm:col-span-2">
                                    <x-form.field
                                        :label="'API Key' . ($editId && ($kunciTersimpan[$editId] ?? false) ? ' (tersimpan — isi untuk mengganti)' : '')"
                                        name="apiKeyBaru"
                                        :hint="$editId && ($kunciMask[$editId] ?? '') !== '' ? $kunciMask[$editId] : null"
                                    >
                                        <x-form.input
                                            name="apiKeyBaru"
                                            type="password"
                                            wire:model="apiKeyBaru"
                                            autocomplete="new-password"
                                            :placeholder="$editId && ($kunciTersimpan[$editId] ?? false) ? 'Kosongkan untuk mempertahankan key lama' : 'Masukkan API key'"
                                            class="font-mono"
                                        />
                                    </x-form.field>
                                </div>
                            @endif
                        </div>
                    </div>

                    <details class="{{ $clsDetail }}">
                        <summary class="{{ $clsLabel }} cursor-pointer">Opsi lanjutan: header tambahan</summary>
                        <div class="mt-3">
                            <x-form.field label="Headers Tambahan (JSON, opsional)" name="headersJson">
                                <x-form.textarea name="headersJson" wire:model="headersJson" rows="2" placeholder='{"Accept":"application/json"}' class="font-mono" />
                            </x-form.field>
                        </div>
                    </details>
                </x-form.card>

                <x-form.card
                    title="Pemetaan Field"
                    subtitle="Petakan respons sumber ke kolom Berita. Dot-path relatif terhadap akar item."
                    icon="braces"
                >
                    @php
                        $fieldMappingUtama = [
                            'mappingJudul' => ['Judul', 'generated_title|title'],
                            'mappingIsi' => ['Isi (HTML)', 'content'],
                            'mappingRingkasan' => ['Ringkasan', 'summary'],
                            'mappingTanggal' => ['Tanggal', 'published_at'],
                            'mappingGambar' => ['Gambar utama', 'image_url'],
                            'mappingUrl' => ['URL artikel', 'source_url'],
                            'mappingKategori' => ['Kategori sumber', 'category'],
                        ];
                        $fieldMappingLanjutan = [
                            'mappingSlug' => ['Slug / ID unik', 'id'],
                            'mappingIsiAlternatif' => ['Isi alternatif (teks)', 'summary'],
                            'mappingGambarCredit' => ['Kredit gambar (opsional)', 'credit|image_credit'],
                            'mappingSumberId' => ['ID sumber', 'id'],
                            'mappingWilayah' => ['Wilayah', 'region'],
                            'mappingTag' => ['Tag (pisah koma)', 'keyword, tags'],
                            'mappingSentimen' => ['Sentimen', 'sentiment'],
                            'mappingSkorSentimen' => ['Skor sentimen (0–1)', 'sentiment_score'],
                            'mappingNamaPenerbit' => ['Penerbit asli', 'author'],
                            'mappingSumberMedia' => ['Nama media sumber', 'source_name'],
                        ];
                    @endphp

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @if($jenis === 'json')
                            <x-form.field
                                :label="$mode === 'keyword_news' ? 'Items Path (respons detail)' : 'Lokasi Daftar Item'"
                                name="itemsPath"
                                hint="Dot-path. Kosong = deteksi otomatis."
                            >
                                <x-form.input name="itemsPath" wire:model="itemsPath" placeholder="data.items atau items" class="font-mono" />
                            </x-form.field>
                        @endif
                        @foreach($fieldMappingUtama as $properti => [$label, $contoh])
                            <x-form.field :label="$label" :name="$properti">
                                <x-form.input :name="$properti" wire:model="{{ $properti }}" :placeholder="$contoh" class="font-mono" />
                            </x-form.field>
                        @endforeach
                        <x-form.field label="Format Tanggal (opsional)" name="formatTanggal" hint="PHP DateTime. Tanggal tanpa zona dianggap WIB.">
                            <x-form.input name="formatTanggal" wire:model="formatTanggal" placeholder="Y-m-d H:i:s" class="font-mono" />
                        </x-form.field>
                        <x-form.field label="Kategori Target" name="kategoriId" hint="Fallback bila Mapping Kategori Sumber tidak cocok.">
                            <x-form.select name="kategoriId" wire:model="kategoriId">
                                <option value="">— Pilih kategori —</option>
                                @foreach($daftarKategori as $kategori)
                                    <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                                @endforeach
                            </x-form.select>
                        </x-form.field>
                        <x-form.field label="Wilayah" name="wilayah">
                            <x-form.input name="wilayah" wire:model="wilayah" placeholder="Jawa Barat" />
                        </x-form.field>
                        <x-form.field label="Penulis Default" name="penulisId">
                            <x-form.select name="penulisId" wire:model="penulisId">
                                <option value="">— Pengguna pertama —</option>
                                @foreach($daftarPenulis as $penulis)
                                    <option value="{{ $penulis->id }}">{{ $penulis->nama_lengkap }}</option>
                                @endforeach
                            </x-form.select>
                        </x-form.field>
                        <x-form.field label="Nama Penerbit (tampil)" name="namaPenerbit">
                            <x-form.input name="namaPenerbit" wire:model="namaPenerbit" placeholder="Redaksi Jabar Istimewa" />
                        </x-form.field>
                    </div>

                    @if($jenis === 'json' && $mode === 'keyword_news')
                        <div class="{{ $hp ? 'rounded-xl border border-gray-200/90 bg-gray-50/40 p-3 space-y-3' : 'rounded-xl border border-violet-200 bg-violet-50/40 p-3 space-y-3' }}">
                            <p class="{{ $clsLabel }}">Alur Parent → Detail</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <x-form.field label="Parent Path" name="parentPath">
                                    <x-form.input name="parentPath" wire:model="parentPath" placeholder="/api/v1/simanis/keywords" class="font-mono" />
                                </x-form.field>
                                <x-form.field label="Parent Items Path" name="parentItemsPath">
                                    <x-form.input name="parentItemsPath" wire:model="parentItemsPath" placeholder="data.items" class="font-mono" />
                                </x-form.field>
                                <x-form.field label="Detail Path (placeholder {id})" name="detailPath">
                                    <x-form.input name="detailPath" wire:model="detailPath" placeholder="/api/v1/simanis/keywords/{id}/news" class="font-mono" />
                                </x-form.field>
                                <x-form.field label="Mode Bulan" name="modeBulan">
                                    <x-form.select name="modeBulan" wire:model.live="modeBulan">
                                        <option value="berjalan">Bulan berjalan</option>
                                        <option value="tetap">Bulan tetap</option>
                                    </x-form.select>
                                </x-form.field>
                                @if($modeBulan === 'tetap')
                                    <x-form.field label="Bulan Tetap (YYYY-MM)" name="bulanTetap" :required="true">
                                        <x-form.input name="bulanTetap" wire:model="bulanTetap" placeholder="2026-11" class="font-mono" />
                                    </x-form.field>
                                @endif
                            </div>
                            <x-form.checkbox
                                type="checkbox"
                                id="bulan-sumber-halaman"
                                name="bulanSumberHalaman"
                                wire:model="bulanSumberHalaman"
                                label="Berhenti saat halaman terakhir (pagination.current_page ≥ last_page)"
                            />
                            <p class="{{ $clsMeta }}">Parameter halaman detail memakai <code class="font-mono">page</code>. Item news otomatis mendapat konteks <code class="font-mono">__parent</code>.</p>
                        </div>
                    @endif

                    <details class="{{ $clsDetail }}">
                        <summary class="{{ $clsLabel }} cursor-pointer">Opsi lanjutan: pemetaan tambahan &amp; paginasi</summary>
                        <div class="mt-3 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                @foreach($fieldMappingLanjutan as $properti => [$label, $contoh])
                                    <x-form.field :label="$label" :name="$properti">
                                        <x-form.input :name="$properti" wire:model="{{ $properti }}" :placeholder="$contoh" class="font-mono" />
                                    </x-form.field>
                                @endforeach
                            </div>
                            @if($jenis === 'json')
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                    @if($mode === 'list')
                                        <x-form.field label="Parameter Halaman" name="pageParam">
                                            <x-form.input name="pageParam" wire:model="pageParam" placeholder="page" class="font-mono" />
                                        </x-form.field>
                                        <x-form.field label="Parameter Jumlah per Halaman" name="perPageParam">
                                            <x-form.input name="perPageParam" wire:model="perPageParam" placeholder="per_page" class="font-mono" />
                                        </x-form.field>
                                        <x-form.field label="Nilai per Halaman" name="nilaiPerPage">
                                            <x-form.input name="nilaiPerPage" wire:model="nilaiPerPage" placeholder="20" class="font-mono" />
                                        </x-form.field>
                                        <x-form.field label="Halaman Awal" name="startPage">
                                            <x-form.input name="startPage" type="number" min="1" wire:model="startPage" />
                                        </x-form.field>
                                        <x-form.field label="Batas Halaman Paginasi" name="maxPage">
                                            <x-form.input name="maxPage" type="number" min="1" max="100" wire:model="maxPage" />
                                        </x-form.field>
                                    @else
                                        <x-form.field label="Batas Keyword per Run" name="batasKeyword">
                                            <x-form.input name="batasKeyword" type="number" min="1" max="20" wire:model="batasKeyword" />
                                        </x-form.field>
                                        <x-form.field label="Maks. Halaman per Keyword" name="maksHalamanPerKeyword">
                                            <x-form.input name="maksHalamanPerKeyword" type="number" min="1" max="5" wire:model="maksHalamanPerKeyword" />
                                        </x-form.field>
                                    @endif
                                </div>
                                @if($mode === 'keyword_news')
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <x-form.field label="Query Parent (JSON, opsional)" name="parentQueryJson">
                                            <x-form.textarea name="parentQueryJson" wire:model="parentQueryJson" rows="2" placeholder='{"status":"processed"}' class="font-mono" />
                                        </x-form.field>
                                        <x-form.field label="Query Detail (JSON, placeholder {bulan} / {per_page})" name="detailQueryJson">
                                            <x-form.textarea name="detailQueryJson" wire:model="detailQueryJson" rows="2" placeholder='{"month":"{bulan}","per_page":"20"}' class="font-mono" />
                                        </x-form.field>
                                    </div>
                                @endif
                                <x-form.field label="Mapping Kategori Sumber (JSON, opsional)" name="mappingKategoriJson" hint="Kunci = kategori sumber, nilai = UUID kategori lokal. Tidak ada kategori otomatis dibuat.">
                                    <x-form.textarea name="mappingKategoriJson" wire:model="mappingKategoriJson" rows="2" placeholder='{"instansi":"&lt;uuid kategori lokal&gt;"}' class="font-mono" />
                                </x-form.field>
                            @endif
                        </div>
                    </details>
                </x-form.card>

                <x-form.card
                    title="Publikasi &amp; Rewrite"
                    subtitle="Sinkronisasi, gaya bahasa, rewrite AI, dan promosi otomatis."
                    icon="send"
                >
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <x-form.field label="Batas per Run" name="batasPerRun" hint="Maksimal artikel baru per sinkron.">
                            <x-form.input name="batasPerRun" type="number" min="1" max="25" wire:model="batasPerRun" />
                        </x-form.field>
                        <x-form.field label="Maks. Halaman" name="maksHalaman">
                            <x-form.input name="maksHalaman" type="number" min="1" max="5" wire:model="maksHalaman" />
                        </x-form.field>
                        <x-form.field label="Interval Otomatis (menit)" name="intervalMenit">
                            <x-form.input name="intervalMenit" type="number" min="5" max="10080" wire:model="intervalMenit" />
                        </x-form.field>
                        <x-form.field label="Batas integrasi otomatis / hari" name="maksPerHari" hint="Maksimal artikel yang masuk otomatis per hari (WIB). Kolom ini tidak membatasi tombol sinkron manual.">
                            <x-form.input name="maksPerHari" type="number" min="1" max="100" wire:model.live="maksPerHari" />
                        </x-form.field>
                        <x-form.field label="Model AI" name="modelAi">
                            <x-form.select name="modelAi" wire:model="modelAi">
                                <option value="">Ikuti model global ({{ $modelGlobal !== '' ? $modelGlobal : 'bawaan' }})</option>
                                @foreach($daftarModel as $kunciModel => $labelModel)
                                    <option value="{{ $kunciModel }}">{{ $labelModel }}</option>
                                @endforeach
                            </x-form.select>
                        </x-form.field>
                        <x-form.field label="Gaya Isi" name="gayaBahasa" :required="true">
                            <x-form.select name="gayaBahasa" wire:model="gayaBahasa">
                                @foreach($daftarGaya as $kunciGaya => $gaya)
                                    <option value="{{ $kunciGaya }}">{{ $gaya['label'] ?? $kunciGaya }}</option>
                                @endforeach
                            </x-form.select>
                        </x-form.field>
                        <x-form.field label="Gaya Judul" name="gayaJudul" hint="Kosong = sama dengan gaya isi.">
                            <x-form.select name="gayaJudul" wire:model="gayaJudul">
                                <option value="">Sama dengan gaya isi</option>
                                @foreach($daftarGaya as $kunciGaya => $gaya)
                                    <option value="{{ $kunciGaya }}">{{ $gaya['label'] ?? $kunciGaya }}</option>
                                @endforeach
                            </x-form.select>
                        </x-form.field>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                        <x-form.checkbox type="checkbox" id="sumber-aktif" name="aktif" wire:model="aktif" label="Sumber aktif" />
                        <x-form.checkbox type="checkbox" id="sumber-sinkron-otomatis" name="sinkronOtomatis" wire:model="sinkronOtomatis" label="Ikut penjadwalan otomatis" />
                        <x-form.checkbox type="checkbox" id="sumber-dedup-url" name="urlArtikelDedup" wire:model="urlArtikelDedup" label="Anti-duplikasi via URL" />
                        <x-form.checkbox type="checkbox" id="sumber-auto-rewrite" name="autoRewrite" wire:model="autoRewrite" label="Rewrite AI otomatis" />
                        <x-form.checkbox type="checkbox" id="sumber-bersih-boilerplate" name="bersihkanBoilerplate" wire:model="bersihkanBoilerplate" label="Bersihkan boilerplate HTML" />
                    </div>

                    <div class="inline-flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg {{ $clsPill }} px-3 py-2 {{ $clsPillText }}">
                        <i data-lucide="calculator" class="w-3.5 h-3.5"></i>
                        Estimasi per run: ±{{ number_format($estimasi['artikel'], 0, ',', '.') }} artikel ({{ number_format($estimasi['kandidat'], 0, ',', '.') }} kandidat) · ±{{ number_format($estimasi['panggilan'], 0, ',', '.') }} panggilan API
                    </div>

                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg {{ $clsPill }} px-3 py-2 {{ $clsPillText }}">
                        <i data-lucide="calendar-clock" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>
                            Promosi otomatis hari ini:
                            <span class="font-semibold">{{ number_format((int) $kuotaForm['terpakai'], 0, ',', '.') }}</span>
                            dari {{ number_format((int) $kuotaForm['batas'], 0, ',', '.') }}
                            • Sisa: <span class="font-semibold">{{ number_format((int) $kuotaForm['sisa'], 0, ',', '.') }}</span>
                        </span>
                        @if(!$kuotaForm['tersedia'])
                            <span class="{{ $clsMeta }}">(belum disimpan — hitungan memakai nilai sumber yang sedang diedit)</span>
                        @elseif($kuotaForm['awal_wib'] !== '')
                            <span class="{{ $clsMeta }}">(dihitung sejak {{ $kuotaForm['awal_wib'] }} WIB)</span>
                        @endif
                        @if($kuotaForm['habis'])
                            <span class="font-semibold text-amber-700">{{ $kuotaForm['pesan'] }}</span>
                        @endif
                    </div>

                    <p class="{{ $clsMeta }} leading-relaxed">
                        Run terjadwal ±{{ number_format((int) $estimasi['run_per_hari'], 0, ',', '.') }}× per hari (interval {{ max(1, (int) $intervalMenit) }} menit)
                        ⇒ potensi ±{{ number_format((int) $estimasi['potensi'], 0, ',', '.') }} artikel.
                        Dengan batas ini efektif ±{{ number_format((int) $estimasi['efektif'], 0, ',', '.') }} artikel per hari, semuanya masuk sebagai <span class="font-semibold">draft</span> tanpa rewrite AI
                        @if((bool) $estimasi['memotong'])
                            — sisanya dipotong kuota harian dan baru diambil besok 00:00 WIB.
                        @else
                            — kuota belum memotong estimasi ini.
                        @endif
                        Artikel yang sudah masuk tidak berkurang bila editor menghapus atau membatalkan terbit.
                    </p>

                    <details class="{{ $clsDetail }}">
                        <summary class="{{ $clsLabel }} cursor-pointer">Opsi lanjutan: pembersih naskah &amp; aturan AI</summary>
                        <p class="{{ $clsMeta }} mt-2 leading-relaxed">Bersihkan boilerplate membuang menu/tanggal/ekor situs lain dan menandai markdown (<code class="font-mono">**tebal**</code>, <code class="font-mono">_miring_</code>) sebelum sanitasi. Rewrite AI hanya berjalan bila sakelar global aktif, maksimal 25 artikel per siklus, isi ≤ 8.000 karakter, dan tanpa media interaktif. Gaya judul dan gaya isi dikirim dalam satu panggilan AI.</p>
                    </details>

                    <div class="pt-1">
                        <p class="{{ $clsLabel }} mb-2">Mode Publikasi</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 p-1 {{ $clsSegmen }}">
                            @foreach($labelPublish as $nilai => $label)
                                <button
                                    type="button"
                                    wire:click="$set('autoPublish', '{{ $nilai }}')"
                                    aria-pressed="{{ $autoPublish === $nilai ? 'true' : 'false' }}"
                                    class="py-1.5 px-2 rounded-lg text-[12.5px] font-semibold transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-600/40 {{ $autoPublish === $nilai ? $clsSegmenAktif : $clsSegmenIdle }}"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                        @error('autoPublish') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        @if($autoPublish === 'terjadwal')
                            <div class="mt-3">
                                <x-form.field label="Jeda Terbit (menit)" name="jadwalOffsetMenit" hint="Dihitung sejak artikel siap (setelah rewrite AI selesai).">
                                    <x-form.input name="jadwalOffsetMenit" type="number" min="0" max="10080" wire:model="jadwalOffsetMenit" />
                                </x-form.field>
                            </div>
                        @else
                            <div class="{{ $hp ? 'mt-3 rounded-xl border border-gray-200/90 bg-gray-50/60 p-3 text-[11px] text-hpanel-muted' : 'mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-[11px] text-slate-500' }} leading-relaxed">
                                @if($autoPublish === 'langsung')
                                    Artikel otomatis dimasukkan ke Berita dan terbit begitu rewrite AI (jika aktif) selesai. Sakelar global auto-publish dan scheduler wajib aktif.
                                @elseif($autoPublish === 'draft')
                                    Artikel otomatis dimasukkan ke Berita sebagai draft setelah rewrite AI selesai; editor menerbitkan manual.
                                @elseif($autoPublish === 'terjadwal')
                                    Artikel otomatis dimasukkan ke Berita sebagai draft dengan jadwal terbit setelah rewrite AI selesai.
                                @else
                                    Artikel tetap berada di tab Penampungan sampai editor memilih Masukkan ke Berita atau Publikasikan.
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="{{ $clsKartuDalam }} p-3">
                        <x-form.checkbox
                            type="toggle"
                            id="sumber-publish-broadcast"
                            name="publishBroadcast"
                            wire:model="publishBroadcast"
                            label="Kirim WhatsApp broadcast saat artikel terbit otomatis"
                            description="Hanya berlaku untuk publikasi otomatis. Broadcast tetap mengikuti sakelar global WhatsApp dan membutuhkan worker antrean aktif."
                        />
                    </div>
                </x-form.card>

                <x-form.action-bar>
                    <x-ui.button type="button" variant="primary" icon="save" wire:click="simpan" loading-target="simpan,simpanDanSinkron">
                        Simpan
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" icon="refresh-cw" wire:click="simpanDanSinkron" loading-target="simpan,simpanDanSinkron">
                        Simpan &amp; Sinkron
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="tutupForm">
                        Batal
                    </x-ui.button>
                </x-form.action-bar>
            </div>
        @endif

{{-- §26.2b (F-1): relasi item penampungan + keyword ikut terhapus (ON DELETE
     CASCADE). Aksi hapus pertama hanya menampilkan dampaknya; sumber hilang
     setelah konfirmasi kedua pada baris yang sama. --}}
@if ($hapusMenungguId !== null)
    <x-ui.alert type="danger" id="konfirmasi-hapus-sumber" role="alert" title="Konfirmasi penghapusan sumber {{ $hapusDampak['nama'] ?? '' }}">
        <p>{{ (int) ($hapusDampak['item'] ?? 0) }} item di tab Penampungan dan
            {{ (int) ($hapusDampak['keyword'] ?? 0) }} keyword sumber ini ikut terhapus permanen dan tidak dapat
            dipulihkan. Artikel Berita yang sudah dipromosikan tetap tersimpan.</p>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <span>Klik <span class="font-semibold">Hapus sumber</span> pada baris yang sama sekali lagi untuk memastikan.</span>
            <button
                type="button"
                wire:click="batalHapus"
                class="px-2.5 py-1 rounded-lg {{ $hp ? 'bg-white border border-gray-200 text-hpanel-text text-[11px] font-semibold' : 'bg-white border border-rose-200 text-rose-700 text-[11px] font-bold' }} cursor-pointer"
            >
                Batal
            </button>
        </div>
    </x-ui.alert>
@endif

<x-table.card padding="p-0">
            <x-table.table
                class="table-fixed min-w-[1060px]"
                loading-target="sinkronSekarang,ujiKoneksi,simpan,simpanDanSinkron,toggleAktif,toggleSinkronOtomatis,hapus,bukaFormTambah,bukaFormEdit"
            >
                <x-table.thead>
                    <x-table.tr>
                        <x-table.th compact class="w-[240px]">Sumber</x-table.th>
                        <x-table.th compact class="w-[130px]">Kategori</x-table.th>
                        <x-table.th compact class="w-[190px]">Status</x-table.th>
                        <x-table.th compact class="w-[170px]">Jadwal Sinkron</x-table.th>
                        <x-table.th compact class="w-[200px]">Promosi &amp; Publikasi</x-table.th>
                        <x-table.th compact class="w-[130px]">Aksi</x-table.th>
                    </x-table.tr>
                </x-table.thead>
                <x-table.tbody>
                    @forelse($daftarSumber as $sumber)
                        <x-table.tr wire:key="sumber-berita-{{ $sumber->id }}" class="align-top">
                            <x-table.td>
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $sumber->jenis === 'rss' ? 'bg-orange-50 text-orange-600' : $clsIkonBlok }}">
                                        <i data-lucide="{{ $sumber->jenis === 'rss' ? 'rss' : 'braces' }}" class="w-4 h-4"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="{{ $clsCell }} truncate">{{ $sumber->nama }}</p>
                                        <p class="{{ $clsMeta }} font-mono truncate" title="{{ $sumber->endpoint }}">{{ $sumber->endpoint }}</p>
                                        @if($sumber->base_url || $sumber->mode === 'keyword_news')
                                            <p class="{{ $clsMuted }} text-[11px] font-mono truncate" title="{{ $sumber->baseUrlEfektif() }}">{{ $sumber->baseUrlEfektif() }}</p>
                                        @endif
                                        <div class="flex flex-wrap items-center gap-1 mt-1">
                                            <x-integrasi.badge variant="neutral" size="xs">{{ $labelJenis[$sumber->jenis] ?? strtoupper($sumber->jenis) }}</x-integrasi.badge>
                                            @if($sumber->memakaiKeywordNews())
                                                <x-integrasi.badge variant="purple" size="xs" icon="workflow">Keyword → News</x-integrasi.badge>
                                            @endif
                                            @if($sumber->auth_tipe !== 'none')
                                                <x-integrasi.badge variant="amber" size="xs" icon="key-round">{{ $labelAuth[$sumber->auth_tipe] ?? $sumber->auth_tipe }}</x-integrasi.badge>
                                            @endif
                                            @if($sumber->auto_rewrite)
                                                <x-integrasi.badge variant="purple" size="xs" icon="sparkles">AI</x-integrasi.badge>
                                            @endif
                                            @if(!$sumber->aktif)
                                                <x-integrasi.badge variant="neutral" size="xs">Nonaktif</x-integrasi.badge>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </x-table.td>
                            <x-table.td>
                                <p class="{{ $clsCellKecil }} break-words">{{ $sumber->kategori?->nama_kategori ?? '—' }}</p>
                                <p class="{{ $clsMeta }}">{{ $sumber->wilayah ?: 'Tanpa wilayah' }}</p>
                            </x-table.td>
                            <x-table.td>
                                <div class="space-y-1">
                                    <x-integrasi.badge :variant="$badgeStatusSumber[$sumber->terakhir_status] ?? 'neutral'" size="xs">{{ $sumber->status_label }}</x-integrasi.badge>
                                    <p class="{{ $clsMeta }}">
                                        {{ $sumber->terakhir_sinkron_at ? $sumber->terakhir_sinkron_at->timezone('Asia/Jakarta')->format('d/m/Y H.i') . ' WIB' : 'Belum pernah' }}
                                    </p>
                                    @if($sumber->terakhir_status !== 'ok' && $sumber->pesan_error)
                                        <p class="text-[11px] text-rose-600 max-w-[240px]">{{ $sumber->pesan_error }}</p>
                                    @endif
                                </div>
                            </x-table.td>
                            <x-table.td>
                                @php $kq = $kuotaSumber[(string) $sumber->id] ?? null; @endphp
                                <p class="{{ $clsCellKecil }}">{{ $sumber->sinkron_otomatis ? 'Otomatis' : 'Manual' }}</p>
                                <p class="{{ $clsMeta }}">tiap {{ number_format(max(1, (int) $sumber->interval_menit), 0, ',', '.') }} menit · maks {{ number_format(max(1, (int) $sumber->batas_per_run), 0, ',', '.') }} artikel/run</p>
                                <p class="{{ $clsMeta }}">
                                    kuota {{ number_format((int) ($sumber->maks_per_hari ?: 10), 0, ',', '.') }}/hari ·
                                    hari ini
                                    <span class="font-semibold {{ $kq !== null && (int) $kq['terpakai'] >= (int) $kq['batas'] ? 'text-amber-700' : '' }}">{{ number_format((int) ($kq['terpakai'] ?? 0), 0, ',', '.') }}</span>
                                </p>
                                <button type="button" wire:click="toggleSinkronOtomatis('{{ $sumber->id }}')" class="{{ $clsLink }} text-[11px] cursor-pointer mt-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-600/40 rounded">
                                    {{ $sumber->sinkron_otomatis ? 'Matikan otomatis' : 'Aktifkan otomatis' }}
                                </button>
                            </x-table.td>
                            <x-table.td>
                                @php $modePub = $sumber->auto_publish ?: 'tidak'; @endphp
                                @if($modePub === 'langsung')
                                    <x-integrasi.badge variant="emerald" size="xs" dot>Terbit otomatis</x-integrasi.badge>
                                @elseif($modePub === 'terjadwal')
                                    <x-integrasi.badge variant="sky" size="xs" dot>Terjadwal +{{ (int) $sumber->jadwal_offset_menit }} mnt</x-integrasi.badge>
                                @elseif($modePub === 'draft')
                                    <x-integrasi.badge variant="sky" size="xs" dot>Masuk draft otomatis</x-integrasi.badge>
                                @else
                                    <x-integrasi.badge variant="neutral" size="xs">Manual (tunggu editor)</x-integrasi.badge>
                                @endif
                                @if($sumber->publish_broadcast && $modePub !== 'tidak')
                                    <p class="{{ $clsMetaTight }}">WA broadcast aktif</p>
                                @endif
                            </x-table.td>
                            <x-table.td>
                                <div
                                    class="relative"
                                    x-data="{ bukaAksi: false, pxAksi: 0, pyAksi: 0 }"
                                >
                                    <button
                                        type="button"
                                        x-ref="pemicuAksi"
                                        @click.stop="bukaAksi = !bukaAksi; if (bukaAksi) { const r = $refs.pemicuAksi.getBoundingClientRect(); pxAksi = Math.max(8, Math.min(window.innerWidth - 200, r.right - 192)); pyAksi = r.bottom + 4; }"
                                        class="{{ $hp ? 'p-2 rounded-lg bg-white hover:bg-gray-50 text-hpanel-text border border-gray-200' : 'p-2 rounded-lg bg-white hover:bg-slate-50 text-slate-600 border border-slate-200' }} transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-600/40"
                                        :aria-expanded="bukaAksi.toString()"
                                        aria-haspopup="menu"
                                        aria-label="Aksi sumber {{ $sumber->nama }}"
                                    >
                                        <i data-lucide="ellipsis-vertical" class="w-4 h-4"></i>
                                    </button>
                                    <template x-teleport="body">
                                        <div
                                            x-show="bukaAksi"
                                            x-cloak
                                            @click.outside="bukaAksi = false"
                                            :style="`left:${pxAksi}px; top:${pyAksi}px`"
                                            class="{{ $clsMenu }}"
                                            role="menu"
                                        >
                                            <button type="button" role="menuitem" wire:click="sinkronSekarang('{{ $sumber->id }}')" @click="bukaAksi = false" class="{{ $clsMenuItem }}">
                                                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Sinkron sekarang
                                            </button>
                                            @if($sumber->memakaiKeywordNews())
                                                <button type="button" role="menuitem" wire:click="sinkronKeyword('{{ $sumber->id }}')" @click="bukaAksi = false" class="{{ $clsMenuItem }}">
                                                    <i data-lucide="search-check" class="w-4 h-4"></i> Sinkron Keyword
                                                </button>
                                            @endif
                                            <button type="button" role="menuitem" wire:click="ujiKoneksi('{{ $sumber->id }}')" @click="bukaAksi = false" class="{{ $clsMenuItem }}">
                                                <i data-lucide="wifi" class="w-4 h-4"></i> Uji koneksi
                                            </button>
                                            <button type="button" role="menuitem" wire:click="bukaFormEdit('{{ $sumber->id }}')" @click="bukaAksi = false" class="{{ $clsMenuItem }}">
                                                <i data-lucide="pencil" class="w-4 h-4"></i> Ubah sumber
                                            </button>
                                            <button type="button" role="menuitem" wire:click="toggleAktif('{{ $sumber->id }}')" @click="bukaAksi = false" class="{{ $clsMenuItem }}">
                                                <i data-lucide="{{ $sumber->aktif ? 'pause' : 'play' }}" class="w-4 h-4"></i> {{ $sumber->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                            <div class="{{ $hp ? 'h-px bg-gray-100 my-1' : 'h-px bg-slate-100 my-1' }}"></div>
                                            <button
                                                type="button"
                                                role="menuitem"
                                                wire:click="hapus('{{ $sumber->id }}')"
                                                wire:confirm="Hapus sumber ini? API key ikut terhapus, dan seluruh item di tab Penampungan serta keyword sumber ini ikut terhapus permanen. Artikel Berita yang sudah dipromosikan tetap tersimpan."
                                                @click="bukaAksi = false"
                                                class="{{ $clsMenuItemDanger }}"
                                            >
                                                <i data-lucide="trash-2" class="w-4 h-4"></i> {{ $hapusMenungguId === $sumber->id ? 'Konfirmasi hapus sumber' : 'Hapus sumber' }}
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </x-table.td>
                        </x-table.tr>
                    @empty
                        <x-table.empty colspan="6" icon="plug" title="Belum ada sumber integrasi" description="Tambahkan endpoint REST API atau feed RSS untuk mulai menarik berita." resetAction="bukaFormTambah" resetText="Tambah Sumber" />
                    @endforelse
                </x-table.tbody>
            </x-table.table>
        </x-table.card>
        </div>
    @endif

    @if($tabAktif === 'log')
        <div id="panel-integrasi-log" role="tabpanel" aria-labelledby="tab-integrasi-log" class="space-y-5">
        @if($jumlahJobs > 0)
            <x-ui.alert type="warning" icon="server-off">
                Antrean job tertunda — {{ $jumlahJobs }} job menunggu. Jalankan
                <code class="px-1.5 py-0.5 rounded {{ $hp ? 'bg-gray-50 border border-gray-200 text-hpanel-text' : 'bg-white border border-amber-200' }} font-mono text-[11px]">php artisan queue:work --tries=1</code>
                di server agar jalur terjadwal (sinkron, publikasi, broadcast) berjalan. Tulis ulang AI dari tab Penampungan tidak menunggu worker: antrinya mengalir di browser selama tab Antrian Rewrite terbuka.
            </x-ui.alert>
        @endif

        <x-table.card padding="p-0">
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b {{ $clsBorder }}">
                <div>
                    <h2 class="{{ $clsSection }}">20 Sinkron Terakhir</h2>
                    <p class="{{ $clsMeta }}">Log diperbarui otomatis selama ada proses berjalan.</p>
                </div>
                <x-ui.button type="button" variant="secondary" size="sm" icon="rotate-cw" wire:click="segarkanLog" loading-target="segarkanLog">
                    Segarkan
                </x-ui.button>
            </div>
            <x-table.table class="table-fixed min-w-[1000px]" loading-target="segarkanLog,bukaDetail,tutupDetail,setTab">
                <x-table.thead>
                    <x-table.tr>
                        <x-table.th compact class="w-[150px]">Waktu</x-table.th>
                        <x-table.th compact class="w-[190px]">Sumber</x-table.th>
                        <x-table.th compact class="w-[190px]">Status</x-table.th>
                        <x-table.th compact class="w-[100px]">Pemicu</x-table.th>
                        <x-table.th compact class="w-[240px]">Hasil</x-table.th>
                        <x-table.th compact class="w-[130px]">Aksi</x-table.th>
                    </x-table.tr>
                </x-table.thead>
                <x-table.tbody>
                    @forelse($daftarBatch as $batch)
                        <x-table.tr wire:key="batch-{{ $batch->id }}" class="align-top">
                            <x-table.td>
                                <p class="{{ $clsCellKecil }}">{{ $batch->dibuat_pada?->timezone('Asia/Jakarta')->format('d/m/Y') }}</p>
                                <p class="{{ $clsMeta }}">{{ $batch->dibuat_pada?->timezone('Asia/Jakarta')->format('H:i:s') }} WIB</p>
                            </x-table.td>
                            <x-table.td>
                                <p class="{{ $clsCell }}">{{ $batch->sumber?->nama ?? '(sumber dihapus)' }}</p>
                                <p class="{{ $clsMeta }}">{{ $batch->sumber?->jenis === 'rss' ? 'RSS' : 'REST JSON' }}</p>
                            </x-table.td>
                            <x-table.td>
                                <div class="space-y-1">
                                    <x-integrasi.badge :variant="$badgeStatusBatch[$batch->status] ?? 'neutral'" size="xs">{{ $batch->status_label }}</x-integrasi.badge>
                                    @if($batch->pesan)
                                        <p class="{{ $clsMeta }} max-w-[220px]">{{ $batch->pesan }}</p>
                                    @endif
                                </div>
                            </x-table.td>
                            <x-table.td>
                                <p class="{{ $clsMeta }} font-medium">{{ $batch->dipicu_oleh === 'cron' ? 'Terjadwal' : 'Manual' }}</p>
                            </x-table.td>
                            <x-table.td>
                                <div class="flex flex-wrap gap-1">
                                    <x-integrasi.badge variant="emerald" size="xs">Impor {{ (int) $batch->diimpor }}</x-integrasi.badge>
                                    <x-integrasi.badge variant="neutral" size="xs">Duplikat {{ (int) $batch->dilewati_duplikat }}</x-integrasi.badge>
                                    <x-integrasi.badge variant="amber" size="xs">Invalid {{ (int) $batch->dilewati_invalid }}</x-integrasi.badge>
                                    <x-integrasi.badge variant="rose" size="xs">Gagal {{ (int) $batch->gagal }}</x-integrasi.badge>
                                    @if((int) $batch->rewrite_dijadwalkan > 0)
                                        <x-integrasi.badge variant="purple" size="xs">AI {{ (int) $batch->rewrite_dijadwalkan }}</x-integrasi.badge>
                                    @endif
                                </div>
                                <p class="{{ $clsMetaTight }}">Ditemukan {{ (int) $batch->total_ditemukan }} item</p>
                            </x-table.td>
                            <x-table.td>
                                <x-ui.button type="button" variant="secondary" size="sm" icon="list" wire:click="bukaDetail('{{ $batch->id }}')">
                                    Detail
                                </x-ui.button>
                            </x-table.td>
                        </x-table.tr>
                    @empty
                        <x-table.empty colspan="6" icon="history" title="Belum ada riwayat sinkron" description="Jalankan sinkron dari tab Sumber untuk melihat log di sini." />
                    @endforelse
                </x-table.tbody>
            </x-table.table>
        </x-table.card>

        @if($detailBatch)
            <div class="{{ $clsKartu }}" wire:key="detail-batch-{{ $detailBatch->id }}">
                <div class="flex flex-wrap items-start justify-between gap-2 px-4 py-3 border-b {{ $clsBorder }}">
                    <div>
                        <h2 class="{{ $clsSection }}">Detail Sinkron · {{ $detailBatch->sumber?->nama ?? '(sumber dihapus)' }}</h2>
                        <p class="{{ $clsMeta }}">
                            {{ $detailBatch->dimulai_pada?->timezone('Asia/Jakarta')->format('d/m/Y H.i:s') }} WIB
                            @if($detailBatch->selesai_pada)
                                · selesai {{ $detailBatch->selesai_pada->timezone('Asia/Jakarta')->format('H:i:s') }} WIB
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="tutupDetail" class="{{ $clsTutup }}" aria-label="Tutup detail">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="p-4 space-y-2 max-h-[420px] overflow-y-auto">
                    @php $entriLog = is_array($detailBatch->log) ? $detailBatch->log : []; @endphp
                    @forelse($entriLog as $indeks => $entri)
                        @php
                            $statusEntri = $entri['status'] ?? 'info';
                            $warnaEntri = match ($statusEntri) {
                                'impor', 'tampung' => 'border-emerald-200 bg-emerald-50/60 text-emerald-800',
                                'duplikat', 'dilewati_duplikat' => $hp ? 'border-gray-200/90 bg-gray-50 text-hpanel-muted' : 'border-slate-200 bg-slate-50 text-slate-700',
                                'invalid' => 'border-amber-200 bg-amber-50/60 text-amber-800',
                                'gagal' => 'border-rose-200 bg-rose-50/60 text-rose-800',
                                'keyword' => 'border-violet-200 bg-violet-50/60 text-violet-800',
                                default => 'border-sky-200 bg-sky-50/60 text-sky-800',
                            };
                        @endphp
                        <div class="rounded-lg border px-3 py-2 text-[11px] {{ $warnaEntri }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-extrabold">{{ $entri['judul'] ?? '(tanpa judul)' }}</span>
                                <span class="uppercase text-[11px] font-bold tracking-wider">{{ $statusEntri }}</span>
                            </div>
                            @if(!empty($entri['alasan']))
                                <p class="mt-0.5">{{ $entri['alasan'] }}</p>
                            @endif
                            @if(!empty($entri['peringatan']) && is_array($entri['peringatan']))
                                <p class="mt-0.5 text-amber-700">Peringatan: {{ implode('; ', $entri['peringatan']) }}</p>
                            @endif
                            @if(in_array($statusEntri, ['impor', 'tampung'], true))
                                @php
                                    $rewriteEntri = $entri['rewrite'] ?? 'nonaktif';
                                    $labelRewrite = match ($rewriteEntri) {
                                        'dijadwalkan' => ['Rewrite dijadwalkan', 'purple'],
                                        'berhasil' => ['Rewrite selesai', 'emerald'],
                                        'dilewati' => ['Rewrite dilewati', 'amber'],
                                        'gagal' => ['Rewrite gagal', 'rose'],
                                        default => ['Rewrite nonaktif', 'neutral'],
                                    };
                                    $statusCaption = $entri['alasan_caption'] ?? null;
                                    $publikasiEntri = $entri['publikasi'] ?? 'tidak';
                                    $jadwalEntri = $entri['jadwal_publikasi'] ?? null;
                                    $mediaEntri = $entri['media_berita_id'] ?? null;
                                @endphp
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if(!empty($entri['bersih']))
                                        <x-integrasi.badge variant="emerald" size="xs" icon="check">Bersih</x-integrasi.badge>
                                    @else
                                        <x-integrasi.badge variant="neutral" size="xs">Tanpa pembersihan</x-integrasi.badge>
                                    @endif
                                    @if(isset($entri['char_sebelum_bersih'], $entri['char_sesudah_bersih']))
                                        <x-integrasi.badge variant="neutral" size="xs" class="font-mono">
                                            {{ (int) $entri['char_sebelum_bersih'] }} → {{ (int) $entri['char_sesudah_bersih'] }} karakter
                                        </x-integrasi.badge>
                                    @endif
                                    <x-integrasi.badge :variant="$labelRewrite[1]" size="xs">{{ $labelRewrite[0] }}</x-integrasi.badge>
                                    @if($jadwalEntri)
                                        <x-integrasi.badge variant="sky" size="xs" icon="clock">
                                            Akan terbit {{ \Illuminate\Support\Carbon::parse($jadwalEntri)->timezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB
                                        </x-integrasi.badge>
                                    @elseif($mediaEntri)
                                        <x-integrasi.badge variant="emerald" size="xs" icon="check">
                                            Sudah masuk Berita
                                        </x-integrasi.badge>
                                    @elseif(in_array($publikasiEntri, ['langsung', 'otomatis'], true))
                                        <x-integrasi.badge variant="emerald" size="xs" icon="zap">
                                            {{ $rewriteEntri === 'dijadwalkan' ? 'Terbit otomatis setelah rewrite' : 'Terbit otomatis saat promosi' }}
                                        </x-integrasi.badge>
                                    @elseif($publikasiEntri === 'draft')
                                        <x-integrasi.badge variant="purple" size="xs" icon="file-text">
                                            Draft otomatis ke Berita
                                        </x-integrasi.badge>
                                    @else
                                        <x-integrasi.badge variant="neutral" size="xs" icon="hand">
                                            Menunggu tindakan editor
                                        </x-integrasi.badge>
                                    @endif
                                </div>
                                @if(!empty($entri['catatan']))
                                    <p class="mt-1">{{ $entri['catatan'] }}</p>
                                @endif
                                @if(!empty($entri['alasan_rewrite']))
                                    <p class="mt-1">Alasan rewrite: {{ $entri['alasan_rewrite'] }}</p>
                                @endif
                                @if(!empty($statusCaption))
                                    <p class="mt-1 text-[11px] opacity-80">
                                        Caption gambar:
                                        @switch($statusCaption)
                                            @case('diisi') terisi dari atribusi sumber. @break
                                            @case('dilewati: sudah terisi') dilewati karena sudah diisi editor. @break
                                            @case('dilewati: kolom caption belum tersedia') belum ditulis — kolom caption belum tersedia. @break
                                            @default tidak tersedia dari sumber.
                                        @endswitch
                                    </p>
                                @endif
                            @endif
                            @if($statusEntri === 'keyword')
                                @php $daftarKeyword = is_array($entri['keywords'] ?? null) ? $entri['keywords'] : []; @endphp
                                @if($daftarKeyword !== [])
                                    <div class="mt-1.5 rounded-md border {{ $clsMiniBorder }} overflow-hidden">
                                        <table class="w-full text-[12.5px]">
                                            <thead class="{{ $clsMiniHead }}">
                                                <tr>
                                                    <th class="text-left font-bold px-2 py-1">ID</th>
                                                    <th class="text-left font-bold px-2 py-1">Keyword</th>
                                                    <th class="text-left font-bold px-2 py-1">Kategori</th>
                                                    <th class="text-right font-bold px-2 py-1">Kandidat</th>
                                                    <th class="text-left font-bold px-2 py-1">Terakhir diambil</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($daftarKeyword as $keyword)
                                                    <tr class="border-t {{ $clsMiniRow }}">
                                                        <td class="px-2 py-1 font-mono">{{ $keyword['id'] ?? '—' }}</td>
                                                        <td class="px-2 py-1 font-semibold">{{ $keyword['label'] ?? '—' }}</td>
                                                        <td class="px-2 py-1">{{ ($keyword['category'] ?? '') !== '' ? $keyword['category'] : '—' }}</td>
                                                        <td class="px-2 py-1 text-right">{{ (int) ($keyword['jumlah_kandidat'] ?? 0) }}</td>
                                                        <td class="px-2 py-1">{{ !empty($keyword['last_grabbed_at']) ? \Illuminate\Support\Carbon::parse($keyword['last_grabbed_at'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') . ' WIB' : '—' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            @endif
                        </div>
                    @empty
                        <p class="{{ $clsMeta }}">Tidak ada entri log terperinci.</p>
                    @endforelse
                </div>
            </div>
        @endif
        </div>
    @endif

    @if($tabAktif === 'penampungan')
        <div id="panel-integrasi-penampungan" role="tabpanel" aria-labelledby="tab-integrasi-penampungan" class="space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
            <x-table.stats-card
                title="Menunggu"
                :value="$statItem['menunggu']"
                unit="item"
                subtitle="Belum masuk Berita"
                icon="inbox"
                color="amber"
                :active="$filterStatusItem === 'menunggu'"
                loading-target="filterStatusItem,resetFilterItem"
                wire:click="$set('filterStatusItem', 'menunggu')"
            />
            <x-table.stats-card
                title="Draft"
                :value="$statItem['draft']"
                unit="item"
                subtitle="Sudah masuk Berita"
                icon="file-text"
                color="cyan"
                :active="$filterStatusItem === 'draft'"
                loading-target="filterStatusItem,resetFilterItem"
                wire:click="$set('filterStatusItem', 'draft')"
            />
            <x-table.stats-card
                title="Terbit"
                :value="$statItem['terbit']"
                unit="item"
                subtitle="Sudah tayang"
                icon="check-circle-2"
                color="emerald"
                :active="$filterStatusItem === 'terbit'"
                loading-target="filterStatusItem,resetFilterItem"
                wire:click="$set('filterStatusItem', 'terbit')"
            />
            <x-table.stats-card
                title="Ditolak"
                :value="$statItem['ditolak']"
                unit="item"
                subtitle="Tidak dipromosikan"
                icon="ban"
                color="slate"
                :active="$filterStatusItem === 'ditolak'"
                loading-target="filterStatusItem,resetFilterItem"
                wire:click="$set('filterStatusItem', 'ditolak')"
            />
        </div>

        <div class="{{ $hp ? 'p-3 rounded-xl bg-white border border-gray-200/90 text-[12px] text-hpanel-muted flex items-start gap-2.5' : 'p-3 rounded-xl bg-white border border-slate-200 text-[11.5px] text-slate-600 flex items-start gap-2.5' }}">
            <i data-lucide="info" class="w-4 h-4 mt-0.5 shrink-0 {{ $hp ? 'text-hpanel-purple' : 'text-sky-600' }}"></i>
            <div class="leading-relaxed">
                Hasil sinkron tidak langsung masuk Berita. Tinjau naskah, opsional <strong>Tulis ulang AI</strong> lewat menu <strong>⋯</strong>, lalu <strong>Masukkan ke Berita</strong> (draft) atau <strong>Publikasikan</strong>.
                @if($adaRewriteAktif)
                    <span class="block mt-1">
                        @if($dataAntrean['dijeda'] ?? false)
                            <span class="font-semibold">Rewrite AI dijeda.</span>
                            Antrian berhenti sampai tombol Lanjutkan ditekan —
                        @else
                            <span class="font-semibold">Rewrite AI sedang berjalan.</span>
                            Antrean diproses otomatis satu item per permintaan selama halaman ini terbuka —
                        @endif
                        <button type="button" wire:click="setTab('antrian')" class="font-semibold underline cursor-pointer">buka Antrian Rewrite</button>.
                    </span>
                @endif
                @if($ringkasanRewrite)
                    <span class="block mt-1">
                        <span class="font-semibold">Antrean {{ substr($ringkasanRewrite['batch_id'], 0, 8) }}:</span>
                        {{ $ringkasanRewrite['selesai'] }} dari {{ $ringkasanRewrite['total'] }} selesai
                        · gagal {{ $ringkasanRewrite['gagal'] }}
                        @if($ringkasanRewrite['usd'] !== null)
                            · estimasi biaya ${{ number_format((float) $ringkasanRewrite['usd'], 4) }}{{ ($ringkasanRewrite['maksimum'] ?? false) ? ' (maksimum, model cadangan aktif)' : '' }}
                        @endif
                        @if($ringkasanRewrite['dijeda'])
                            · <span class="font-semibold">dijeda</span>
                        @elseif($ringkasanRewrite['aktif'])
                            · <span class="font-semibold">berjalan</span>
                        @endif
                    </span>
                @endif
            </div>
        </div>

        <x-table.filter-bar search-placeholder="Cari judul atau media sumber..." search-model="cariItem">
            <x-slot:actions>
                <div class="flex items-center {{ $clsGap }} w-full lg:w-auto flex-wrap">
                    <select wire:model.live="filterSumberItem" class="{{ $selectKelasItem }} transition-all cursor-pointer" aria-label="Filter sumber penampungan">
                        <option value="Semua">Semua Sumber</option>
                        @foreach($daftarSumber as $sumber)
                            <option value="{{ $sumber->id }}">{{ $sumber->nama }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="filterStatusItem" class="{{ $selectKelasItem }} transition-all cursor-pointer" aria-label="Filter status penampungan">
                        <option value="Semua">Semua Status</option>
                        <option value="menunggu">Menunggu</option>
                        <option value="draft">Draft</option>
                        <option value="terbit">Terbit</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                    <label class="inline-flex items-center gap-1 shrink-0 {{ $clsMeta }} font-medium">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                        <span>Bulan</span>
                        <input type="month" wire:model.live="filterBulanItem" class="{{ $hp ? 'h-8 px-2 rounded-lg bg-white border border-gray-200/90 text-hpanel-text text-[12.5px] font-medium focus:outline-none focus:border-hpanel-purple' : 'h-10 px-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-[12.5px] font-semibold focus:outline-none focus:ring-2 focus:ring-sky-600/20 focus:border-sky-600' }}" aria-label="Filter bulan penampungan">
                    </label>
                    @if($filterSumberItem !== 'Semua' || $filterStatusItem !== 'Semua' || $filterBulanItem !== '' || $cariItem !== '')
                        <button type="button" wire:click="resetFilterItem" class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-600 border border-gray-200 hover:border-rose-200 text-[12.5px] font-medium' : 'h-10 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-[12.5px] font-bold' }} transition-all flex items-center gap-1.5 cursor-pointer shrink-0">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>Reset</span>
                        </button>
                    @endif
                </div>
            </x-slot:actions>
        </x-table.filter-bar>

        <x-table.bulk-bar :count="count($pilihItem)" label="item dipilih" reset-action="kosongkanPilihan">
            <x-ui.button type="button" variant="secondary" size="sm" icon="inbox" wire:click="promosikanTerpilih(false)" loading-target="promosikanTerpilih" title="Maksimal {{ \App\Livewire\Backend\Berita\BeritaIntegrasi::MAKS_PROMOSI_TERPILIH }} item per aksi — sisanya ulangi aksi ini">
                Masukkan Terpilih
            </x-ui.button>
            <x-ui.button type="button" variant="secondary" size="sm" icon="send" wire:click="promosikanTerpilih(true)" loading-target="promosikanTerpilih" title="Maksimal {{ \App\Livewire\Backend\Berita\BeritaIntegrasi::MAKS_PROMOSI_TERPILIH }} item per aksi; broadcast WhatsApp hanya dikirim untuk satu item">
                Publikasikan Terpilih
            </x-ui.button>
            <x-ui.button type="button" variant="secondary" size="sm" icon="tags" wire:click="bukaAturKategori" loading-target="bukaAturKategori" title="Tetapkan satu kategori untuk item terpilih (maksimal {{ \App\Livewire\Backend\Berita\BeritaIntegrasi::MAKS_PILIHAN_ITEM }} item, tanpa AI dan tanpa publikasi)">
                Atur Kategori
            </x-ui.button>
            <x-ui.button type="button" variant="secondary" size="sm" icon="sparkles" wire:click="siapkanBulkRewrite" loading-target="siapkanBulkRewrite" title="Tulis ulang AI gaya jurnalistik untuk item terpilih (maksimal {{ \App\Livewire\Backend\Berita\BeritaIntegrasi::MAKS_PILIHAN_ITEM }} item; biaya ditampilkan sebelum dijalankan)">
                Tulis Ulang AI
            </x-ui.button>
            <x-ui.button type="button" variant="danger" size="sm" icon="ban" wire:click="tolakTerpilih" wire:confirm="Tolak semua item terpilih? Item yang ditolak tidak akan masuk ke Berita." loading-target="tolakTerpilih">
                Tolak Terpilih
            </x-ui.button>
        </x-table.bulk-bar>

        @if($konfirmasiRewrite !== [])
            <div class="{{ $hp ? 'bg-white rounded-2xl border border-gray-200/90 p-3.5' : 'bg-white rounded-xl border border-slate-200 p-3.5' }} space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="{{ $clsSection }}">Pratinjau Tulis Ulang AI</p>
                        <p class="{{ $clsMeta }}">Gaya jurnalistik. Biaya dihitung sebelum dijalankan; tidak ada panggilan AI pada tahap ini.</p>
                    </div>
                    <x-integrasi.badge variant="purple" size="xs" icon="sparkles">{{ $konfirmasiRewrite['jumlah'] }} item layak</x-integrasi.badge>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
                    <div>
                        <p class="{{ $clsLabel }} mb-1">Model AI aksi</p>
                        <div class="flex items-center gap-1.5">
                            <select wire:model.live="modelAksiRewrite" class="{{ $selectKelasItem }} w-full" aria-label="Model AI untuk aksi tulis ulang">
                                <option value="" @selected($modelAksiRewrite === '')>Ikuti sumber/global ({{ $modelGlobalLabel }})</option>
                                @foreach($katalogModelAksi['grup'] as $labelGrup => $opsiModel)
                                    <optgroup label="{{ $labelGrup }}">
                                        @foreach($opsiModel as $idModel => $namaModel)
                                            <option value="{{ $idModel }}" @selected($modelAksiRewrite === (string) $idModel)>{{ $namaModel }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <x-ui.button type="button" variant="outline" size="sm" icon="refresh-cw" wire:click="muatUlangKatalogModel" loading-target="muatUlangKatalogModel" title="Ambil daftar model terbaru dari OpenRouter (satu permintaan, hanya atas klik ini)">
                                Muat Ulang
                            </x-ui.button>
                        </div>
                        @if($katalogModelAksi['offline'])
                            <p class="{{ $clsMetaTight }}">Daftar model offline — daftar lengkap dari OpenRouter belum dimuat. Sekarang memakai {{ count(\App\Services\OpenRouterService::DAFTAR_MODEL_BAWAAN) }} model pilihan + model tersimpan. Klik Muat Ulang untuk mengambil daftar lengkap.</p>
                        @else
                            <p class="{{ $clsMetaTight }}">{{ count($katalogModelAksi['grup']['Katalog Live'] ?? []) }} model dari katalog tersimpan; ketik untuk mencari.</p>
                        @endif
                    </div>
                    <div>
                        <p class="{{ $clsLabel }} mb-1">Model cadangan</p>
                        <label class="inline-flex items-start gap-2 cursor-pointer {{ $clsMeta }}">
                            <input type="checkbox" wire:model.live="izinkanCadanganRewrite" class="mt-0.5 rounded border-gray-300 {{ $clsCheckbox }}">
                            <span>Aktifkan model cadangan bila model utama gagal (maksimal {{ $konfirmasiRewrite['panggilan'] }} panggilan{{ $konfirmasiRewrite['cadangan'] ? ' untuk '.$konfirmasiRewrite['jumlah'].' item' : '' }}).</span>
                        </label>
                        <p class="{{ $clsMetaTight }}">Bawaan nonaktif agar tagihan tidak berlipat tanpa persetujuan.</p>
                    </div>
                    <div>
                        <p class="{{ $clsLabel }} mb-1">Estimasi biaya</p>
                        @if($konfirmasiRewrite['harga_tersedia'] && $konfirmasiRewrite['usd'] !== null)
                            <p class="{{ $clsCell }}">${{ number_format((float) $konfirmasiRewrite['usd'], 4) }} <span class="{{ $clsMeta }}">({{ number_format($konfirmasiRewrite['prompt_token']) }} + {{ number_format($konfirmasiRewrite['completion_token']) }} token)</span></p>
                            <p class="{{ $clsMetaTight }}">{{ $konfirmasiRewrite['maksimum'] ? 'perkiraan maksimum (model cadangan aktif)' : 'perkiraan sekali pakai per item (model cadangan nonaktif)' }}</p>
                        @else
                            <p class="{{ $clsCell }}">Harga model tidak tersedia</p>
                            <p class="{{ $clsMeta }}">{{ number_format($konfirmasiRewrite['prompt_token']) }} + {{ number_format($konfirmasiRewrite['completion_token']) }} token</p>
                        @endif
                        @php $modelTerpakai = array_values(array_filter(array_map('strval', (array) ($konfirmasiRewrite['model_terpakai'] ?? [])))); @endphp
                        <p class="{{ $clsMetaTight }}">Sisa plafon harian {{ $konfirmasiRewrite['sisa_harian'] }} dari {{ $konfirmasiRewrite['plafon_harian'] }} item. Model: <span class="font-mono">{{ $konfirmasiRewrite['model'] }}</span>@if(count($modelTerpakai) > 1) · estimasi dijumlahkan dari {{ count($modelTerpakai) }} model sesuai sumber @endif.</p>
                    </div>
                </div>

                @if(($konfirmasiRewrite['dilewati'] ?? []) !== [])
                    <p class="{{ $clsMeta }}">Dilewati: @foreach($konfirmasiRewrite['dilewati'] as $alasanKunci => $jumlahLewat){{ $jumlahLewat }} {{ $labelAlasanRewrite[$alasanKunci] ?? $alasanKunci }}{{ ! $loop->last ? ', ' : '.' }}@endforeach</p>
                @endif

                <div class="flex items-center gap-1.5">
                    <x-ui.button type="button" variant="primary" size="sm" icon="play" wire:click="jalankanBulkRewrite" loading-target="jalankanBulkRewrite">
                        Jalankan Tulis Ulang ({{ $konfirmasiRewrite['jumlah'] }})
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="batalBulkRewrite" loading-target="batalBulkRewrite">
                        Batal
                    </x-ui.button>
                </div>
            </div>
        @endif

        @if($aturKategoriTerbuka)
            <div class="{{ $hp ? 'bg-white rounded-2xl border border-gray-200/90 p-3.5' : 'bg-white rounded-xl border border-slate-200 p-3.5' }} space-y-3">
                <div>
                    <p class="{{ $clsSection }}">Atur Kategori Massal</p>
                    <p class="{{ $clsMeta }}">Satu kategori untuk item terpilih yang masih berstatus menunggu dan belum masuk Berita. Tanpa AI, tanpa publikasi.</p>
                </div>
                <div class="flex flex-wrap items-end gap-2">
                    <div class="min-w-[220px]">
                        <select wire:model="kategoriMassal" class="{{ $selectKelasItem }} w-full" aria-label="Kategori untuk item terpilih">
                            <option value="">— Pilih kategori —</option>
                            @foreach($daftarKategori as $kategori)
                                <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                            @endforeach
                        </select>
                        @error('kategoriMassal') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <x-ui.button type="button" variant="primary" size="sm" icon="check" wire:click="aturKategoriMassal" loading-target="aturKategoriMassal">
                        Simpan Kategori
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="batalAturKategori" loading-target="batalAturKategori">
                        Batal
                    </x-ui.button>
                </div>
            </div>
        @endif

        <x-table.card padding="p-0">
            <x-table.table
                class="table-fixed min-w-[1120px]"
                loading-target="cariItem,filterSumberItem,filterStatusItem,filterBulanItem,resetFilterItem,promosikanTerpilih,tolakTerpilih,pilihSemuaItem,kosongkanPilihan,siapkanBulkRewrite,muatUlangKatalogModel,jalankanBulkRewrite,batalBulkRewrite,bukaAturKategori,aturKategoriMassal,batalAturKategori,simpanKategoriItem,tulisUlangItem,lihatNaskah,mintaPromosi,tolakItem"
            >
                <x-table.thead>
                    <x-table.tr>
                        <x-table.th compact class="w-[40px]">
                            <input
                                type="checkbox"
                                @checked(count($pilihItem) > 0)
                                wire:click="{{ count($pilihItem) > 0 ? 'kosongkanPilihan' : 'pilihSemuaItem' }}"
                                class="rounded border-gray-300 {{ $clsCheckbox }} cursor-pointer"
                                aria-label="Pilih atau batalkan semua item di halaman ini"
                            >
                        </x-table.th>
                        <x-table.th compact class="w-[300px]">Artikel</x-table.th>
                        <x-table.th compact class="w-[170px]">Sumber</x-table.th>
                        <x-table.th compact class="w-[160px]">Kategori</x-table.th>
                        <x-table.th compact class="w-[160px]">Kondisi</x-table.th>
                        <x-table.th compact class="w-[130px]">Status</x-table.th>
                        <x-table.th compact class="w-[150px]">Aksi</x-table.th>
                    </x-table.tr>
                </x-table.thead>
                <x-table.tbody>
                    @forelse($daftarItem as $item)
                        @php
                            $antreanStatus = $antreanPeta[(string) $item->id] ?? null;
                            $rewriteInfo = $labelRewriteItem[$item->status_rewrite] ?? ['Nonaktif', 'neutral'];
                            $hintAntrean = [
                                'menunggu' => 'Menunggu giliran di tab Antrian Rewrite.',
                                'memproses' => 'Sedang ditulis ulang di tab Antrian Rewrite.',
                                'berhasil' => 'Tulis ulang selesai.',
                                'gagal' => 'Tulis ulang gagal.',
                                'dilewati' => 'Dilewati dari antrean.',
                            ][$antreanStatus] ?? null;
                            $hintRewrite = $item->alasan_rewrite
                                ?: $hintAntrean
                                ?: ($item->status_rewrite === 'dijadwalkan' ? 'Menunggu giliran di tab Antrian Rewrite.' : null);
                        @endphp
                        <x-table.tr wire:key="item-sinkron-{{ $item->id }}" class="align-top">
                            <x-table.td>
                                <input type="checkbox" wire:model.live="pilihItem" value="{{ $item->id }}" class="rounded border-gray-300 {{ $clsCheckbox }}" aria-label="Pilih item {{ $item->judul_tampil }}">
                            </x-table.td>
                            <x-table.td>
                                <div class="max-w-full min-w-0">
                                    <p class="{{ $clsCell }} leading-snug break-words">{{ $item->judul_tampil }}</p>
                                    <div class="flex flex-wrap items-center gap-1 mt-1">
                                        @if($item->rewriteBerhasil())
                                            <x-integrasi.badge variant="emerald" size="xs" icon="sparkles">AI</x-integrasi.badge>
                                        @endif
                                        @if($item->url_sumber)
                                            <a href="{{ $item->url_sumber }}" target="_blank" rel="noopener noreferrer" class="{{ $clsLink }} text-[11px] inline-flex items-center gap-1">
                                                <i data-lucide="external-link" class="w-3 h-3"></i> Naskah sumber
                                            </a>
                                        @endif
                                    </div>
                                    <p class="{{ $clsMeta }} mt-1 truncate" title="{{ strip_tags($item->isi_tampil) }}">{{ \Illuminate\Support\Str::limit(strip_tags($item->isi_tampil), 120) }}</p>
                                </div>
                            </x-table.td>
                            <x-table.td>
                                <p class="{{ $clsCellKecil }} break-words">{{ $item->sumber?->nama ?? ($item->sumber_nama ?: 'sumber dihapus') }}</p>
                                <p class="{{ $clsMeta }}">{{ $item->tanggal_sumber?->timezone('Asia/Jakarta')->format('d/m/Y H.i') ?? '—' }} WIB</p>
                            </x-table.td>
                            <x-table.td>
                                <div class="flex items-center gap-1">
                                    <select
                                        wire:change="simpanKategoriItem('{{ $item->id }}', $event.target.value)"
                                        class="{{ $selectKelasItem }} w-full min-w-0"
                                        aria-label="Kategori item {{ $item->judul_tampil }}"
                                        title="{{ $item->kategori_id === null ? 'Kategori belum dipilih.' : 'Kategori item' }}"
                                        @disabled(! $item->bisaDipromosikan())
                                    >
                                        <option value="">— Pilih kategori —</option>
                                        @foreach($daftarKategori as $kategori)
                                            <option value="{{ $kategori->id }}" @selected($item->kategori_id === $kategori->id)>{{ $kategori->nama_kategori }}</option>
                                        @endforeach
                                    </select>
                                    @if($item->kategori_id === null)
                                        <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-amber-500 shrink-0" title="Kategori belum dipilih."></i>
                                    @endif
                                </div>
                            </x-table.td>
                            <x-table.td>
                                <div class="flex flex-wrap items-center gap-1">
                                    @if($item->bersih)
                                        <x-integrasi.badge variant="emerald" size="xs" icon="check">Bersih</x-integrasi.badge>
                                    @else
                                        <x-integrasi.badge variant="neutral" size="xs">Tanpa pembersihan</x-integrasi.badge>
                                    @endif
                                    <x-integrasi.badge :variant="$rewriteInfo[1]" size="xs" :title="$hintRewrite">{{ $rewriteInfo[0] }}</x-integrasi.badge>
                                </div>
                                <p class="{{ $clsMeta }} mt-1 font-mono">{{ (int) $item->char_sebelum_bersih }}→{{ (int) $item->char_sesudah_bersih }}</p>
                                @if($item->alasan_rewrite)
                                    <p class="text-[11px] text-rose-600 mt-0.5 truncate" title="{{ $item->alasan_rewrite }}">{{ $item->alasan_rewrite }}</p>
                                @endif
                            </x-table.td>
                            <x-table.td>
                                <div class="space-y-1">
                                    <x-integrasi.badge :variant="$badgeStatusItem[$item->status] ?? 'neutral'" size="xs">{{ $labelStatusItem[$item->status] ?? $item->status_label }}</x-integrasi.badge>
                                    @if($item->sudahDipromosikan() && $item->media_berita_id)
                                        <a href="{{ route('admin.berita.edit', $item->media_berita_id) }}" class="{{ $clsLink }} block">Buka di Berita</a>
                                    @endif
                                    <p class="{{ $clsMuted }} text-[11px]">{{ $item->dibuat_pada?->timezone('Asia/Jakarta')->format('d/m/Y H.i') }}</p>
                                </div>
                            </x-table.td>
                            <x-table.td>
                                <div class="flex items-center gap-1.5">
                                    @if($item->bisaDipromosikan())
                                        <x-ui.button type="button" variant="primary" size="sm" icon="inbox" wire:click="mintaPromosi('{{ $item->id }}')" loading-target="mintaPromosi('{{ $item->id }}')">
                                            Masukkan ke Berita
                                        </x-ui.button>
                                    @endif
                                    <div class="relative" x-data="{ bukaAksi: false, pxAksi: 0, pyAksi: 0 }">
                                        <button
                                            type="button"
                                            x-ref="pemicuAksi"
                                            @click.stop="bukaAksi = !bukaAksi; if (bukaAksi) { const r = $refs.pemicuAksi.getBoundingClientRect(); pxAksi = Math.max(8, Math.min(window.innerWidth - 200, r.right - 192)); pyAksi = r.bottom + 4; }"
                                            class="{{ $hp ? 'p-2 rounded-lg bg-white hover:bg-gray-50 text-hpanel-text border border-gray-200' : 'p-2 rounded-lg bg-white hover:bg-slate-50 text-slate-600 border border-slate-200' }} transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-600/40"
                                            :aria-expanded="bukaAksi.toString()"
                                            aria-haspopup="menu"
                                            aria-label="Aksi lain item {{ $item->judul_tampil }}"
                                        >
                                            <i data-lucide="ellipsis-vertical" class="w-4 h-4"></i>
                                        </button>
                                        <template x-teleport="body">
                                            <div
                                                x-show="bukaAksi"
                                                x-cloak
                                                @click.outside="bukaAksi = false"
                                                :style="`left:${pxAksi}px; top:${pyAksi}px`"
                                                class="{{ $clsMenu }}"
                                                role="menu"
                                            >
                                                @if($item->bisaDipromosikan())
                                                    <button type="button" role="menuitem" wire:click="mintaPromosi('{{ $item->id }}', 'terbit')" @click="bukaAksi = false" class="{{ $clsMenuItem }}">
                                                        <i data-lucide="send" class="w-4 h-4"></i> Publikasikan
                                                    </button>
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        wire:click="tulisUlangItem('{{ $item->id }}')"
                                                        @click="bukaAksi = false"
                                                        class="{{ $clsMenuItem }}"
                                                        @disabled($item->status_rewrite === 'dijadwalkan')
                                                        title="Model: {{ $modelAksiRewrite !== '' ? $modelAksiRewrite : 'ikuti sumber/global ('.$modelGlobalLabel.')' }}{{ $item->status_rewrite === 'dijadwalkan' ? ' — sudah di antrean' : '' }}{{ ! $integrasiAktif ? ' — sakelar integrasi global nonaktif; rewrite manual tetap berjalan.' : '' }}"
                                                    >
                                                        <i data-lucide="sparkles" class="w-4 h-4"></i> Tulis Ulang AI
                                                    </button>
                                                    <div class="{{ $hp ? 'h-px bg-gray-100 my-1' : 'h-px bg-slate-100 my-1' }}"></div>
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        wire:click="tolakItem('{{ $item->id }}')"
                                                        wire:confirm="Tolak item ini? Item tidak akan masuk ke Berita."
                                                        @click="bukaAksi = false"
                                                        class="{{ $clsMenuItemDanger }}"
                                                    >
                                                        <i data-lucide="ban" class="w-4 h-4"></i> Tolak
                                                    </button>
                                                @endif
                                                <button type="button" role="menuitem" wire:click="lihatNaskah('{{ $item->id }}')" @click="bukaAksi = false" class="{{ $clsMenuItem }}">
                                                    <i data-lucide="eye" class="w-4 h-4"></i> {{ $naskahItemId === $item->id ? 'Tutup Naskah' : 'Lihat Naskah' }}
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </x-table.td>
                        </x-table.tr>
                        @if($promosiItemId === $item->id || $naskahItemId === $item->id)
                            <x-table.tr wire:key="item-sinkron-panel-{{ $item->id }}" class="align-top">
                                <x-table.td colspan="7" compact>
                                    @if($promosiItemId === $item->id)
                                        <div class="rounded-lg border {{ $hp ? 'border-amber-200 bg-amber-50/60' : 'border-amber-200 bg-amber-50' }} p-2.5 space-y-2">
                                            <p class="{{ $clsLabel }}">Pilih kategori berita untuk promosi ini.</p>
                                            <select wire:model="kategoriPromosi" class="{{ $selectKelasItem }} w-full" aria-label="Kategori promosi item">
                                                <option value="">— Pilih kategori —</option>
                                                @foreach($daftarKategori as $kategori)
                                                    <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                                                @endforeach
                                            </select>
                                            @error('promosi') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                            <p class="{{ $clsMeta }}">Kategori fallback: {{ $kategoriCadangan !== '' ? $kategoriCadangan : 'belum diatur (wajib pilih saat promosi)' }}.</p>
                                            <div class="flex items-center gap-1.5">
                                                <x-ui.button type="button" variant="primary" size="sm" icon="check" wire:click="konfirmasiPromosi" loading-target="konfirmasiPromosi">
                                                    {{ $promosiMode === 'terbit' ? 'Publikasikan' : 'Simpan sebagai Draft' }}
                                                </x-ui.button>
                                                <x-ui.button type="button" variant="secondary" size="sm" wire:click="batalkanPromosi">
                                                    Batal
                                                </x-ui.button>
                                            </div>
                                        </div>
                                    @endif
                                    @if($naskahItemId === $item->id)
                                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-2">
                                            <div class="rounded-lg border {{ $hp ? 'border-gray-200 bg-gray-50/60' : 'border-slate-200 bg-slate-50' }} p-2.5">
                                                <p class="{{ $clsSection }}">Naskah Asli</p>
                                                <p class="{{ $clsCell }} mt-1">{{ $item->judul_asli }}</p>
                                                <p class="{{ $clsMeta }} mt-1.5">{{ $item->ringkasan ?: 'Tanpa ringkasan.' }}</p>
                                                <div class="mt-2 max-h-56 overflow-y-auto text-[11px] leading-relaxed {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{!! $item->isi_asli !!}</div>
                                            </div>
                                            <div class="rounded-lg border {{ $hp ? 'border-emerald-200 bg-emerald-50/40' : 'border-emerald-200 bg-emerald-50/50' }} p-2.5">
                                                <p class="text-[13px] font-semibold text-emerald-700">Naskah Hasil Rewrite</p>
                                                @if($item->isi_hasil)
                                                    <p class="{{ $clsCell }} mt-1">{{ $item->judul_hasil }}</p>
                                                    <div class="mt-2 max-h-56 overflow-y-auto text-[11px] leading-relaxed {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{!! $item->isi_hasil !!}</div>
                                                @else
                                                    <p class="{{ $clsMetaTight }}">
                                                        {{ $item->status_rewrite === 'dijadwalkan' ? 'Antrean di tab Antrian Rewrite; hasil muncul setelah selesai.' : 'Belum ada hasil rewrite; naskah asli yang akan dipakai saat promosi.' }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </x-table.td>
                            </x-table.tr>
                        @endif
                    @empty
                        <x-table.empty colspan="7" icon="inbox" title="Penampungan kosong" description="Jalankan sinkron dari tab Sumber. Hasil tarikan akan muncul di sini sebelum masuk ke Berita." />
                    @endforelse
                </x-table.tbody>
            </x-table.table>
        </x-table.card>
        </div>
    @endif

    @if($tabAktif === 'antrian')
        @php
            $batchAntrean = $dataAntrean['batch'];
            $konfigurasiAntrean = $dataAntrean['konfigurasi'];
            $labelAntrean = [
                'menunggu' => ['Menunggu', 'sky'],
                'memproses' => ['Diproses', 'amber'],
                'berhasil' => ['Selesai', 'emerald'],
                'gagal' => ['Gagal', 'rose'],
                'dilewati' => ['Dilewati', 'neutral'],
                'hilang' => ['Hilang', 'rose'],
            ];
            $berhasilAntrean = (int) ($batchAntrean?->berhasil ?? 0);
            $gagalAntrean = (int) ($batchAntrean?->gagal ?? 0);
            $totalAntrean = (int) ($batchAntrean?->total ?? 0);
            $diprosesAntrean = min((int) ($batchAntrean?->diproses ?? 0), $totalAntrean);
        @endphp
        <div id="panel-integrasi-antrian" role="tabpanel" aria-labelledby="tab-integrasi-antrian" class="space-y-5">
            <div class="{{ $clsKartu }} p-3.5 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="{{ $clsSection }}">Antrian tulis ulang AI</h2>
                        <p class="{{ $clsMeta }}">Diproses satu item per permintaan browser selama tab ini terbuka; tidak memerlukan worker antrean. Menutup tab menghentikan antrian, dan tombol Jeda menahan antrian pada kursor terakhir tanpa melepaskan item.</p>
                    </div>
                    @if($batchAntrean)
                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-integrasi.badge :variant="$badgeStatusBatch[$batchAntrean->status] ?? 'neutral'" size="xs">{{ $batchAntrean->status_label }}</x-integrasi.badge>
                            <x-integrasi.badge variant="neutral" size="xs" class="font-mono">#{{ substr((string) $batchAntrean->id, 0, 8) }}</x-integrasi.badge>
                        </div>
                    @endif
                </div>

                @if($batchAntrean)
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
                        <div class="{{ $clsBlok }}">
                            <p class="{{ $clsMeta }}">Progres</p>
                            <p class="{{ $clsCell }}">{{ $diprosesAntrean }} dari {{ $totalAntrean }} item</p>
                        </div>
                        <div class="{{ $clsBlok }}">
                            <p class="{{ $clsMeta }}">Berhasil</p>
                            <p class="{{ $clsCell }}">{{ $berhasilAntrean }} item</p>
                        </div>
                        <div class="{{ $clsBlok }}">
                            <p class="{{ $clsMeta }}">Gagal</p>
                            <p class="{{ $clsCell }}">{{ $gagalAntrean }} item</p>
                        </div>
                        <div class="{{ $clsBlok }}">
                            <p class="{{ $clsMeta }}">Estimasi biaya</p>
                            <p class="{{ $clsCell }}">
                                @if(($konfigurasiAntrean['estimasi_usd'] ?? null) !== null)
                                    ${{ number_format((float) $konfigurasiAntrean['estimasi_usd'], 4) }}
                                @else
                                    —
                                @endif
                            </p>
                            @if(($konfigurasiAntrean['estimasi_usd'] ?? null) !== null)
                                <p class="{{ $clsMetaTight }}">
                                    {{ ($konfigurasiAntrean['maksimum'] ?? false)
                                        ? 'perkiraan maksimum (model cadangan aktif)'
                                        : 'perkiraan sekali pakai per item (model cadangan nonaktif)' }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($dataAntrean['aktif'])
                            @if($dataAntrean['dijeda'])
                                <x-ui.button type="button" variant="primary" size="sm" icon="play" wire:click="lanjutkanAntrean('{{ $batchAntrean->id }}')" loading-target="lanjutkanAntrean">
                                    Lanjutkan
                                </x-ui.button>
                            @else
                                <x-ui.button type="button" variant="secondary" size="sm" icon="pause" wire:click="jedaAntrean" loading-target="jedaAntrean">
                                    Jeda
                                </x-ui.button>
                            @endif
                            <x-ui.button type="button" variant="danger" size="sm" icon="square" wire:click="batalkanAntrean('{{ $batchAntrean->id }}')" wire:confirm="Batalkan antrean ini? Item yang belum ditulis ulang dilepas dan tetap tersedia di Penampungan." loading-target="batalkanAntrean">
                                Batalkan
                            </x-ui.button>
                        @else
                            <p class="{{ $clsMeta }}">{{ $batchAntrean->pesan ?: 'Batch ini sudah selesai.' }}</p>
                        @endif
                        @if($dataAntrean['aktif'] && ! $dataAntrean['dijeda'])
                            <span class="{{ $clsMeta }}">Menyegarkan otomatis tiap 3 detik.</span>
                        @elseif($dataAntrean['dijeda'])
                            <span class="{{ $clsMeta }} font-semibold">Antrean dijeda — klik Lanjutkan untuk melanjutkan.</span>
                        @endif
                    </div>

                    @if($konfigurasiAntrean !== [])
                        @php $modelTerpakaiAntrean = array_values(array_filter(array_map('strval', (array) ($konfigurasiAntrean['model_terpakai'] ?? [])))); $modelUtamaAntrean = trim((string) ($konfigurasiAntrean['model'] ?? '')); @endphp
                        <p class="{{ $clsMeta }}">Model: <span class="font-mono">{{ $modelUtamaAntrean !== '' ? $modelUtamaAntrean : 'ikuti sumber/global' }}</span>@if(count($modelTerpakaiAntrean) > 1) · estimasi dijumlahkan dari {{ count($modelTerpakaiAntrean) }} model sesuai sumber masing-masing @endif · Cadangan: {{ ($konfigurasiAntrean['cadangan'] ?? false) ? 'diaktifkan (maksimal 2 panggilan per item)' : 'nonaktif' }} · {{ (int) ($konfigurasiAntrean['karakter'] ?? 0) }} karakter dikirim.</p>
                    @endif
                @else
                    <p class="{{ $clsMeta }}">Belum ada antrean tulis ulang. Pilih item di tab Penampungan lalu jalankan <strong>Tulis Ulang AI</strong>.</p>
                @endif
            </div>

            @if($batchAntrean)
                <x-table.card padding="p-0">
                    <x-table.table class="table-fixed min-w-[900px]">
                        <x-table.thead>
                            <x-table.tr>
                                <x-table.th compact class="w-[300px]">Item</x-table.th>
                                <x-table.th compact class="w-[120px]">Status</x-table.th>
                                <x-table.th compact class="w-[180px]">Model</x-table.th>
                                <x-table.th compact class="w-[100px]">Permintaan</x-table.th>
                                <x-table.th compact class="w-[90px]">Durasi</x-table.th>
                                <x-table.th compact>Catatan</x-table.th>
                            </x-table.tr>
                        </x-table.thead>
                        <x-table.tbody>
                            @forelse($dataAntrean['baris'] as $barisAntrean)
                                @php
                                    $infoAntrean = $labelAntrean[$barisAntrean['status']] ?? ['Tidak diketahui', 'neutral'];
                                @endphp
                                <x-table.tr wire:key="antrean-item-{{ $barisAntrean['item_id'] }}" class="align-top">
                                    <x-table.td>
                                        <p class="{{ $clsCellKecil }} leading-snug break-words">{{ $barisAntrean['judul'] }}</p>
                                    </x-table.td>
                                    <x-table.td>
                                        <x-integrasi.badge :variant="$infoAntrean[1]" size="xs">{{ $infoAntrean[0] }}</x-integrasi.badge>
                                    </x-table.td>
                                    <x-table.td>
                                        <p class="{{ $clsMeta }} font-mono break-all">{{ $barisAntrean['model'] !== '' ? $barisAntrean['model'] : '—' }}</p>
                                        @if($barisAntrean['fallback'])
                                            <x-integrasi.badge variant="amber" size="xs">Model cadangan</x-integrasi.badge>
                                        @endif
                                    </x-table.td>
                                    <x-table.td>
                                        <p class="{{ $clsMeta }}">{{ (int) $barisAntrean['jumlah_permintaan'] }}×</p>
                                    </x-table.td>
                                    <x-table.td>
                                        <p class="{{ $clsMeta }}">{{ $barisAntrean['durasi'] !== null ? $barisAntrean['durasi'] . ' dtk' : '—' }}</p>
                                    </x-table.td>
                                    <x-table.td>
                                        <p class="{{ $clsMeta }} break-words">{{ $barisAntrean['pesan'] !== '' ? $barisAntrean['pesan'] : '—' }}</p>
                                    </x-table.td>
                                </x-table.tr>
                            @empty
                                <x-table.empty colspan="6" icon="list-restart" title="Belum ada item pada batch ini" description="Batch dibuat tanpa item yang lolos pratinjau." />
                            @endforelse
                        </x-table.tbody>
                    </x-table.table>
                </x-table.card>
            @endif
        </div>
    @endif

    @php
        $sumberKeywordList = $daftarSumber->filter(fn ($s) => $s->memakaiKeywordNews());
        $barisPertama = count($daftarKeywordHalaman) > 0 ? (($halamanKeyword - 1) * 25) + 1 : 0;
        $barisTerakhir = count($daftarKeywordHalaman) > 0 ? (($halamanKeyword - 1) * 25) + count($daftarKeywordHalaman) : 0;
    @endphp

    @if($tabAktif === 'keyword')
        <div id="panel-integrasi-keyword" role="tabpanel" aria-labelledby="tab-integrasi-keyword" class="space-y-5">
        <div class="{{ $clsKartu }}">
            <div class="flex flex-wrap items-start justify-between gap-3 px-4 py-3 border-b {{ $clsBorder }}">
                <div class="min-w-0">
                    <h2 class="{{ $clsSection }}">Keyword integrasi otomatis</h2>
                    <p class="{{ $clsMeta }} mt-0.5">
                        Pilih keyword mana yang diaktifkan untuk integrasi post berita otomatis. Kolom yang sama dipakai tombol Sinkron di halaman ini dan run terjadwal.
                        @if($keywordSumber)
                            Sumber aktif: <span class="font-semibold">{{ $keywordSumber->nama }}</span>.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    @if($sumberKeywordList->count() > 1)
                        <select wire:model.live="keywordSumberId" class="{{ $selectKelasItem }} transition-all cursor-pointer" aria-label="Pilih sumber keyword">
                            @foreach($sumberKeywordList as $sumber)
                                <option value="{{ $sumber->id }}">{{ $sumber->nama }}</option>
                            @endforeach
                        </select>
                    @endif
                    <x-ui.button type="button" variant="secondary" size="sm" icon="search-check" wire:click="sinkronKeywordAktif" loading-target="sinkronKeywordAktif" title="Ambil ulang daftar keyword dari endpoint parent sumber. Tidak menarik berita dan tidak memanggil AI.">
                        <span wire:loading.remove wire:target="sinkronKeywordAktif">Sinkron Keyword</span>
                        <span wire:loading wire:target="sinkronKeywordAktif">Mengambil daftar keyword…</span>
                    </x-ui.button>
                </div>
            </div>

            <div class="px-4 py-2.5 space-y-2">
                @if($pesanKeywordError !== '')
                    <x-ui.alert type="danger">{{ $pesanKeywordError }}</x-ui.alert>
                @endif
                @if($pesanKeywordInfo !== '')
                    <x-ui.alert type="info">{{ $pesanKeywordInfo }}</x-ui.alert>
                @endif

                @if($jumlahKeywordTotal > 0 && $jumlahKeywordDipilih === 0)
                    <x-ui.alert type="warning" title="Belum ada keyword aktif">
                        Sinkron manual maupun terjadwal tidak akan mengambil berita apa pun — tidak ada pengambilan otomatis seluruh keyword. Centang minimal satu keyword di daftar bawah.
                    </x-ui.alert>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <x-integrasi.badge variant="{{ $jumlahKeywordDipilih > 0 ? 'sky' : 'slate' }}" size="xs" icon="check-square">{{ number_format($jumlahKeywordDipilih, 0, ',', '.') }} diaktifkan dari {{ number_format($jumlahKeywordTotal, 0, ',', '.') }}</x-integrasi.badge>
                    <span class="{{ $clsMeta }}">Dipakai sinkron manual &amp; terjadwal — dipotong maksimal {{ number_format((int) ($kuotaKeyword['batas'] ?? $kuotaForm['batas']), 0, ',', '.') }} artikel per hari.</span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 mt-1 border-t {{ $hp ? 'border-gray-100' : 'border-slate-100' }}">
                    <p class="{{ $clsMeta }}">Centang keyword yang diaktifkan. Run terjadwal memakai daftar ini dan dibatasi kuota harian sumber; batas ambil per run tetap {{ number_format($batasKeywordPerRun, 0, ',', '.') }} keyword.</p>
                    <x-ui.button
                        type="button"
                        variant="primary"
                        size="sm"
                        icon="download"
                        wire:click="sinkronKeywordTerpilih"
                        loading-target="sinkronKeywordTerpilih"
                        :disabled="$jumlahKeywordDipilih === 0"
                        class="w-full sm:w-auto justify-center shrink-0"
                    >
                        Sinkron berita keyword aktif ({{ number_format($jumlahKeywordDipilih, 0, ',', '.') }})
                    </x-ui.button>
                </div>
            </div>
        </div>

        <x-table.filter-bar search-placeholder="Cari label, kategori, atau id keyword..." search-model="cariKeyword">
            <x-slot:actions>
                <div class="flex items-center {{ $clsGap }} w-full lg:w-auto flex-wrap">
                    <select wire:model.live="filterKategoriKeyword" class="{{ $selectKelasItem }} transition-all cursor-pointer" aria-label="Filter kategori keyword">
                        <option value="Semua">Semua Kategori</option>
                        @foreach($daftarKategoriKeyword as $kategori)
                            <option value="{{ $kategori }}">{{ $kategori }}</option>
                        @endforeach
                    </select>
                    <x-ui.button type="button" variant="secondary" size="sm" icon="check-square" wire:click="pilihSemuaKeyword" title="Aktifkan seluruh keyword pada hasil filter saat ini untuk integrasi otomatis">
                        Aktifkan hasil filter
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" icon="square" wire:click="kosongkanPilihanKeyword" title="Nonaktifkan seluruh keyword pada hasil filter saat ini">
                        Nonaktifkan semua
                    </x-ui.button>
                </div>
            </x-slot:actions>
        </x-table.filter-bar>

        <x-table.card padding="p-0">
            <x-table.table
                class="table-fixed min-w-[1180px]"
                loading-target="cekJumlahBerita,toggleKeyword,pilihSemuaKeyword,kosongkanPilihan,cariKeyword,filterKategoriKeyword,halamanKeywordSebelumnya,halamanKeywordBerikutnya,sinkronKeywordAktif,sinkronKeywordTerpilih"
            >
                <x-table.thead>
                    <x-table.tr>
                        <x-table.th compact class="w-[100px]">Aktif</x-table.th>
                        <x-table.th compact class="w-[210px]">Label</x-table.th>
                        <x-table.th compact class="w-[150px]">Kategori</x-table.th>
                        <x-table.th compact class="w-[200px]">ID</x-table.th>
                        <x-table.th compact class="w-[155px]">Terakhir diambil (WIB)</x-table.th>
                        <x-table.th compact align="right" class="w-[95px]">Kandidat terakhir</x-table.th>
                        <x-table.th compact align="center" class="w-[122px]">Di penampungan</x-table.th>
                        <x-table.th compact class="w-[148px]">Aksi</x-table.th>
                    </x-table.tr>
                </x-table.thead>
                <x-table.tbody>
                    @forelse($daftarKeywordHalaman as $kw)
                        <x-table.tr wire:key="keyword-tab-{{ $kw['keyword_id'] }}" :selected="$kw['dipilih']">
                            <x-table.td>
                                <div class="flex flex-col items-start gap-1 min-w-0">
                                    <input
                                        type="checkbox"
                                        wire:click="toggleKeyword('{{ $kw['keyword_id'] }}')"
                                        @checked($kw['dipilih'])
                                        class="w-4 h-4 rounded border-gray-300 {{ $clsCheckbox }} cursor-pointer"
                                        aria-label="Aktifkan keyword {{ $kw['label'] !== '' ? $kw['label'] : $kw['keyword_id'] }} untuk integrasi otomatis"
                                        title="Diaktifkan untuk integrasi otomatis — dipakai sinkron manual &amp; terjadwal"
                                    >
                                    <x-integrasi.badge :variant="$kw['dipilih'] ? 'emerald' : 'neutral'" size="xs">
                                        {{ $kw['dipilih'] ? 'Aktif' : 'Nonaktif' }}
                                    </x-integrasi.badge>
                                </div>
                            </x-table.td>
                            <x-table.td>
                                <span class="{{ $clsCell }}">{{ $kw['label'] !== '' ? $kw['label'] : '—' }}</span>
                            </x-table.td>
                            <x-table.td>
                                @if($kw['category'] !== '')
                                    <x-integrasi.badge variant="neutral" size="xs">{{ $kw['category'] }}</x-integrasi.badge>
                                @else
                                    <span class="{{ $clsMuted }}">—</span>
                                @endif
                            </x-table.td>
                            <x-table.td>
                                <span class="inline-flex items-center gap-1 font-mono text-[11px] {{ $clsMuted }} min-w-0 max-w-full">
                                    <span class="truncate" title="{{ $kw['keyword_id'] }}">{{ $kw['keyword_id'] }}</span>
                                    <button
                                        type="button"
                                        x-on:click="navigator.clipboard && navigator.clipboard.writeText('{{ $kw['keyword_id'] }}')"
                                        class="{{ $clsMuted }} hover:text-sky-700 cursor-pointer shrink-0"
                                        title="Salin ID"
                                        aria-label="Salin ID {{ $kw['keyword_id'] }}"
                                    >
                                        <i data-lucide="copy" class="w-3 h-3"></i>
                                    </button>
                                </span>
                            </x-table.td>
                            <x-table.td>
                                <span class="whitespace-nowrap {{ $clsMeta }}">
                                    {{ $kw['last_grabbed_at'] ? \Illuminate\Support\Carbon::parse($kw['last_grabbed_at'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') . ' WIB' : '—' }}
                                </span>
                            </x-table.td>
                            <x-table.td align="right">
                                @if($kw['kandidat_terakhir'] !== null)
                                    <x-integrasi.badge variant="neutral" size="xs">{{ number_format((int) $kw['kandidat_terakhir'], 0, ',', '.') }}</x-integrasi.badge>
                                @else
                                    <span class="{{ $clsMuted }}">—</span>
                                @endif
                            </x-table.td>
                            <x-table.td align="center">
                                <x-integrasi.badge :variant="(int) $kw['di_penampungan'] > 0 ? 'emerald' : 'neutral'" size="xs">
                                    {{ number_format((int) $kw['di_penampungan'], 0, ',', '.') }}
                                </x-integrasi.badge>
                            </x-table.td>
                            <x-table.td>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="cekJumlahBerita('{{ $kw['keyword_id'] }}')"
                                        wire:loading.attr="disabled"
                                        wire:target="cekJumlahBerita('{{ $kw['keyword_id'] }}')"
                                        class="{{ $hp ? 'h-7 px-2 rounded-lg bg-white hover:bg-gray-50 text-hpanel-text border border-gray-200 text-[12.5px] font-medium' : 'h-8 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-[12.5px] font-bold' }} transition-all inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-60"
                                    >
                                        <span wire:loading.remove wire:target="cekJumlahBerita('{{ $kw['keyword_id'] }}')" class="inline-flex items-center gap-1.5">
                                            <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                                            Cek jumlah berita
                                        </span>
                                        <span wire:loading wire:target="cekJumlahBerita('{{ $kw['keyword_id'] }}')" class="inline-flex items-center gap-1.5">
                                            <svg class="animate-spin h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            Menghitung…
                                        </span>
                                    </button>
                                    @if($kw['jumlah_berita'] !== null)
                                        <span class="{{ $clsMeta }} font-semibold" title="Hasil cek terakhir (GET per_page=1, tanpa AI)">
                                            {{ number_format((int) $kw['jumlah_berita'], 0, ',', '.') }} berita
                                            @if($kw['cek_pada'])
                                                · {{ \Illuminate\Support\Carbon::parse($kw['cek_pada'])->timezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB
                                            @endif
                                        </span>
                                    @endif
                                </div>
                            </x-table.td>
                        </x-table.tr>
                    @empty
                        <x-table.empty
                            colspan="8"
                            icon="list-checks"
                            title="Daftar keyword belum tersedia"
                            description="Klik Sinkron Keyword untuk mengambil daftar keyword dari endpoint parent sumber. Tidak ada panggilan AI pada langkah ini, dan tanpa keyword aktif tidak ada berita yang diambil."
                            resetAction="sinkronKeywordAktif"
                            resetText="Sinkron Keyword"
                        />
                    @endforelse
                </x-table.tbody>
            </x-table.table>
        </x-table.card>

        <div class="{{ $clsKartu }} flex flex-wrap items-center justify-between gap-2 px-3 py-2">
            <div class="{{ $clsMeta }} font-semibold">
                @if($jumlahKeywordTotal > 0)
                    Menampilkan {{ $barisPertama }}–{{ $barisTerakhir }} dari {{ count($daftarKeywordTampil) }} hasil
                    · halaman {{ $halamanKeyword }} / {{ $jumlahHalamanKeyword }}
                @else
                    Belum ada keyword pada sumber ini.
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <x-ui.button type="button" variant="secondary" size="sm" icon="chevron-left" wire:click="halamanKeywordSebelumnya" :disabled="$halamanKeyword <= 1">
                    Sebelumnya
                </x-ui.button>
                <x-ui.button type="button" variant="secondary" size="sm" icon="chevron-right" wire:click="halamanKeywordBerikutnya" :disabled="$halamanKeyword >= $jumlahHalamanKeyword">
                    Berikutnya
                </x-ui.button>
            </div>
        </div>
        </div>
    @endif

    @if($tabAktif === 'jadwal')
        <div id="panel-integrasi-jadwal" role="tabpanel" aria-labelledby="tab-integrasi-jadwal" class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            <div class="lg:col-span-2 space-y-4">
                <x-form.card
                    title="Penjadwalan Sinkron"
                    subtitle="Scheduler Laravel memeriksa sumber yang jatuh tempo setiap menit."
                    icon="clock"
                >
                    <div class="space-y-3">
                        <div class="{{ $clsBlok }}">
                            <x-form.checkbox
                                type="toggle"
                                id="integrasi-aktif"
                                name="integrasiAktif"
                                wire:model="integrasiAktif"
                                label="Aktifkan integrasi berita otomatis"
                                description="Memengaruhi sinkron terjadwal dan rewrite AI. Sinkron manual tetap bisa dijalankan."
                            />
                        </div>
                        <div class="{{ $clsBlok }}">
                            <x-form.checkbox
                                type="toggle"
                                id="auto-rewrite-global"
                                name="autoRewriteGlobal"
                                wire:model="autoRewriteGlobal"
                                label="Izinkan rewrite AI otomatis"
                                description="Sakelar induk. Sumber tetap harus mengaktifkan rewrite AI sendiri."
                            />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-form.field label="Interval Bawaan (menit)" name="intervalGlobal" hint="Dipakai untuk sumber baru; tiap sumber tetap punya interval sendiri.">
                                <x-form.input name="intervalGlobal" type="number" min="5" max="10080" wire:model="intervalGlobal" />
                            </x-form.field>
                            <x-form.field label="Batas Bawaan per Run" name="batasGlobal" hint="Dipakai saat menambah sumber baru.">
                                <x-form.input name="batasGlobal" type="number" min="1" max="25" wire:model="batasGlobal" />
                            </x-form.field>
                            <x-form.field label="Batas Bawaan Integrasi Otomatis / hari" name="maksPerHariGlobal" hint="Cadangan global (bawaan 10). Dipakai hanya bila kolom per sumber kosong; sumber yang mengisi angkanya sendiri tetap menang. Menahan run terjadwal supaya tidak membanjiri penampungan dan tidak memicu rewrite AI massal.">
                                <x-form.input name="maksPerHariGlobal" type="number" min="1" max="100" wire:model="maksPerHariGlobal" />
                            </x-form.field>
                            <x-form.field label="Plafon Rewrite AI Otomatis per Run" name="autoRewriteMaks" hint="Maksimal item yang dijadwalkan rewrite AI per sinkron (bawaan 3). Melindungi tagihan OpenRouter saat cron berjalan.">
                                <x-form.input name="autoRewriteMaks" type="number" min="1" max="25" wire:model="autoRewriteMaks" />
                            </x-form.field>
                            <x-form.field label="Plafon Rewrite Harian (item)" name="rewriteMaksPerHariGlobal" hint="Batas kumulatif item yang boleh dijadwalkan tulis ulang dari halaman Penampungan dalam sehari (bawaan 100). Dihitung ulang tiap tengah malam WIB; tersimpan sebagai pengaturan situs sehingga bisa diubah tanpa kode.">
                                <x-form.input name="rewriteMaksPerHariGlobal" type="number" min="1" max="1000" wire:model="rewriteMaksPerHariGlobal" />
                            </x-form.field>
                            <div class="sm:col-span-2">
                                <x-form.field label="Base URL Sumber Eksternal" name="baseUrlGlobal" hint="Dipakai saat sumber tidak mengisi Base URL sendiri. Endpoint relatif digabung ke sini lalu tetap melewati validasi SSRF.">
                                    <x-form.input name="baseUrlGlobal" wire:model="baseUrlGlobal" placeholder="https://app.infomugi.com" class="font-mono" />
                                </x-form.field>
                            </div>
                        </div>
                    </div>
                </x-form.card>

                <x-form.card
                    title="Prompt Rewrite AI &amp; Nama Media"
                    subtitle="Prompt tulis ulang bisa disesuaikan; nama media dan domain sumber dibuang dari hasil rewrite."
                    icon="wand-sparkles"
                >
                    <div class="space-y-3">
                        <div class="{{ $clsBlok }}">
                            <x-form.checkbox
                                type="toggle"
                                id="hapus-media-aktif"
                                name="hapusMediaAktif"
                                wire:model="hapusMediaAktif"
                                label="Buang nama media &amp; domain sumber dari hasil rewrite"
                                description="Bawaan aktif. Domain sumber terdeteksi otomatis dari naskah asli dan tautannya; nama portal yang tidak bermotif domain ditambahkan di kolom bawah."
                            />
                        </div>

                        <x-form.field
                            label="Prompt Rewrite"
                            name="promptRewrite"
                            :hint="'Kosong = prompt bawaan (' . number_format(mb_strlen($promptBawaan), 0, ',', '.') . ' karakter). Aturan tanpa nama media/domain dan kontrak token/JSON selalu ditempel setelah prompt ini, jadi format balasan tidak bisa rusak.'"
                        >
                            <x-form.textarea
                                name="promptRewrite"
                                wire:model="promptRewrite"
                                rows="7"
                                class="font-mono text-[12px]"
                                maxlength="6000"
                                :placeholder="$promptBawaan"
                            />
                            @error('promptRewrite') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            <div class="flex flex-wrap items-center gap-2 mt-2">
                                <x-ui.button type="button" variant="outline" size="sm" icon="file-text" wire:click="muatPromptBawaan" loading-target="muatPromptBawaan">
                                    Muat prompt bawaan
                                </x-ui.button>
                                <x-ui.button type="button" variant="outline" size="sm" icon="rotate-ccw" wire:click="pakaiPromptBawaan" loading-target="pakaiPromptBawaan">
                                    Pakai prompt bawaan
                                </x-ui.button>
                                <span class="{{ $clsMeta }}">
                                    {{ number_format(mb_strlen(trim($promptRewrite)), 0, ',', '.') }} / 6.000 karakter
                                    @if(trim($promptRewrite) === '')
                                        · saat ini memakai bawaan
                                    @else
                                        · saat ini memakai prompt kustom
                                    @endif
                                </span>
                            </div>
                        </x-form.field>

                        <x-form.field
                            label="Nama Media / Domain Tambahan"
                            name="hapusMediaDaftar"
                            :hint="'Satu baris satu istilah. Domain (contoh: antaranews.com) ikut memotong subdomain dan URL lengkap; nama portal tulis dua kata (contoh: Antara News) agar kata umum tidak terpotong. Maksimal ' . \App\Livewire\Backend\Berita\BeritaIntegrasi::MAKS_ISTILAH_MEDIA . ' istilah.'"
                        >
                            <x-form.textarea
                                name="hapusMediaDaftar"
                                wire:model="hapusMediaDaftar"
                                rows="3"
                                class="font-mono text-[12px]"
                                maxlength="2000"
                                placeholder="antaranews.com&#10;Detik Jabar"
                            />
                            @error('hapusMediaDaftar') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </x-form.field>

                        <div class="{{ $clsBlok }}">
                            <p class="{{ $clsLabel }} mb-1.5">Istilah yang dibuang dari hasil rewrite</p>
                            @php $istilahTampil = array_slice(array_values(array_unique(array_merge($jejakManual, $jejakOtomatis))), 0, 40); @endphp
                            @if($istilahTampil === [])
                                <p class="{{ $clsMeta }}">
                                    Belum ada. Domain sumber terdeteksi otomatis saat rewrite berjalan (dari tautan dan teks naskah asli) selama sakelar di atas aktif.
                                </p>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    @foreach($istilahTampil as $istilah)
                                        <x-integrasi.badge :variant="in_array($istilah, $jejakManual, true) ? 'sky' : 'neutral'" size="xs">{{ $istilah }}</x-integrasi.badge>
                                    @endforeach
                                </div>
                                @php $sisaIstilah = count(array_unique(array_merge($jejakManual, $jejakOtomatis))) - count($istilahTampil); @endphp
                                @if($sisaIstilah > 0)
                                    <p class="{{ $clsMeta }} mt-1.5">{{ $sisaIstilah }} istilah lain tidak ditampilkan di sini.</p>
                                @endif
                                <p class="{{ $clsMeta }} mt-1.5">
                                    Biru = dari kolom daftar tambahan. Abu-abu = nama/hostname sumber terdaftar yang ikut disaring otomatis.
                                </p>
                            @endif
                            @if(! $hapusMediaAktif)
                                <p class="text-[11px] font-semibold text-amber-700 mt-1.5">Sakelar mati — tidak ada nama media atau domain yang dibuang dari hasil rewrite.</p>
                            @endif
                        </div>

                        <details class="{{ $clsDetail }}">
                            <summary class="{{ $clsLabel }} cursor-pointer">Pratinjau prompt yang dikirim ke AI</summary>
                            @if(trim($promptPratinjau) === '')
                                <p class="{{ $clsMeta }} mt-2">Pratinjau belum tersedia (pengaturan belum terbaca).</p>
                            @else
                                <pre class="mt-2 max-h-[320px] overflow-auto text-[11px] leading-relaxed font-mono whitespace-pre-wrap break-words p-2 rounded-lg bg-white/70 {{ $clsMeta }}">{{ $promptPratinjau }}</pre>
                            @endif
                        </details>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <x-ui.button type="button" variant="primary" icon="save" wire:click="simpanPengaturan" loading-target="simpanPengaturan">
                                Simpan Prompt &amp; Penyaring
                            </x-ui.button>
                        </div>
                    </div>
                </x-form.card>

                <x-form.card
                    title="Publikasi Otomatis"
                    subtitle="Bawaan untuk sumber baru; tiap sumber dapat menimpa pengaturan ini di formulirnya."
                    icon="send"
                >
                    <div class="space-y-3">
                        <div class="{{ $clsBlok }}">
                            <x-form.checkbox
                                type="toggle"
                                id="auto-publish-global"
                                name="autoPublishGlobal"
                                wire:model="autoPublishGlobal"
                                label="Sakelar induk publikasi otomatis"
                                description="Bila mati, seluruh jadwal auto-publish diabaikan dan artikel hanya terbit manual."
                            />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="{{ $hp ? 'block text-[13px] font-semibold text-hpanel-text mb-1.5' : 'block text-[11px] font-bold text-slate-600 mb-1.5' }}">Mode Bawaan</label>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5 p-1 {{ $clsSegmen }}">
                                    @foreach($labelPublish as $nilai => $label)
                                        <button
                                            type="button"
                                            wire:click="$set('autoPublishDefault', '{{ $nilai }}')"
                                            class="py-1.5 px-2 rounded-lg text-[12.5px] font-semibold transition-colors cursor-pointer {{ $autoPublishDefault === $nilai ? $clsSegmenAktif : $clsSegmenIdle }}"
                                        >
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                                @error('autoPublishDefault') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <x-form.field label="Jeda Terbit Bawaan (menit)" name="jadwalOffsetDefault" hint="Dipakai untuk mode Terjadwal pada sumber baru.">
                                <x-form.input name="jadwalOffsetDefault" type="number" min="0" max="10080" wire:model="jadwalOffsetDefault" />
                            </x-form.field>
                        </div>
                        <div class="{{ $clsBlok }}">
                            <x-form.checkbox
                                type="toggle"
                                id="publish-broadcast-default"
                                name="publishBroadcastDefault"
                                wire:model="publishBroadcastDefault"
                                label="Kirim WhatsApp broadcast untuk publikasi otomatis"
                                description="Bawaan sumber baru. Broadcast tetap mengikuti sakelar global WhatsApp dan membutuhkan worker antrean."
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2">
                        <x-ui.button type="button" variant="primary" icon="save" wire:click="simpanPengaturan" loading-target="simpanPengaturan">
                            Simpan Pengaturan
                        </x-ui.button>
                        <x-ui.button type="button" variant="secondary" icon="play" wire:click="jalankanSinkronTerjadwal" loading-target="jalankanSinkronTerjadwal">
                            Jalankan Sinkron Terjadwal
                        </x-ui.button>
                    </div>
                </x-form.card>

                <x-form.card
                    title="Kategori Fallback Promosi"
                    subtitle="Dipakai hanya saat mempromosikan item penampungan yang belum memiliki kategori."
                    icon="tags"
                >
                    <x-form.field
                        label="Kategori Fallback"
                        name="kategoriFallback"
                        hint="Bawaan: Berita Utama. Kosongkan untuk mewajibkan pilihan kategori di dialog promosi. Sistem tidak pernah membuat kategori baru."
                    >
                        <x-form.select name="kategoriFallback" wire:model="kategoriFallback">
                            <option value="">— Tanpa fallback (wajib pilih saat promosi) —</option>
                            @foreach($daftarKategori as $kategori)
                                <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                            @endforeach
                        </x-form.select>
                    </x-form.field>
                </x-form.card>

                <x-form.card
                    title="Kuota Integrasi Otomatis Hari Ini"
                    subtitle="Hitungan artikel yang sudah masuk otomatis sejak 00:00 WIB. Angka tidak berkurang bila artikel dihapus atau dibatalkan terbit oleh editor."
                    icon="calendar-clock"
                >
                    @php $sumberJadwal = $daftarSumber->where('sinkron_otomatis', true); @endphp
                    @if($sumberJadwal->isEmpty())
                        <p class="{{ $clsMeta }}">Belum ada sumber yang diikutkan penjadwalan otomatis.</p>
                    @else
                        <div class="overflow-x-auto -mx-1">
                            <table class="w-full min-w-[520px] text-left">
                                <thead>
                                    <tr class="{{ $hp ? 'text-[11px] font-medium text-hpanel-muted' : 'text-[10px] font-bold uppercase tracking-wider text-slate-500' }}">
                                        <th class="px-1 py-1.5 font-inherit">Sumber</th>
                                        <th class="px-1 py-1.5 font-inherit text-right">Batas / hari</th>
                                        <th class="px-1 py-1.5 font-inherit text-right">Masuk hari ini</th>
                                        <th class="px-1 py-1.5 font-inherit text-right">Sisa</th>
                                        <th class="px-1 py-1.5 font-inherit">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sumberJadwal as $sumber)
                                        @php
                                            $kq = $kuotaSumber[(string) $sumber->id] ?? null;
                                            $batas = (int) ($kq['batas'] ?? max(1, min(100, (int) ($sumber->maks_per_hari ?: 10))));
                                            $pakai = (int) ($kq['terpakai'] ?? 0);
                                            $habisKuota = $pakai >= $batas;
                                        @endphp
                                        <tr class="border-t {{ $hp ? 'border-gray-100' : 'border-slate-100' }}">
                                            <td class="px-1 py-1.5 {{ $clsCell }}">
                                                <span class="block truncate max-w-[220px]" title="{{ $sumber->nama }}">{{ $sumber->nama }}</span>
                                                <span class="{{ $clsMeta }} block">tiap {{ number_format(max(1, (int) $sumber->interval_menit), 0, ',', '.') }} menit</span>
                                            </td>
                                            <td class="px-1 py-1.5 text-right {{ $clsCell }} whitespace-nowrap">{{ number_format($batas, 0, ',', '.') }}</td>
                                            <td class="px-1 py-1.5 text-right {{ $clsCell }} whitespace-nowrap font-semibold">{{ number_format($pakai, 0, ',', '.') }}</td>
                                            <td class="px-1 py-1.5 text-right {{ $clsCell }} whitespace-nowrap">{{ number_format(max(0, $batas - $pakai), 0, ',', '.') }}</td>
                                            <td class="px-1 py-1.5">
                                                <x-integrasi.badge :variant="$habisKuota ? 'amber' : 'emerald'" size="xs" dot>{{ $habisKuota ? 'Kuota tercapai' : 'Sisa ambil' }}</x-integrasi.badge>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="{{ $clsMeta }} mt-2">Run terjadwal berhenti menambah artikel saat angkanya mencapai batas, lalu lanjut lagi 00:00 WIB. Hasil selalu draft — tanpa penayangan otomatis dan tanpa rewrite AI.</p>
                    @endif
                </x-form.card>

                <div class="{{ $hp ? 'rounded-xl border border-gray-200/90 bg-white p-4' : 'rounded-xl border border-sky-200 bg-sky-50/60 p-4' }}">
                    <p class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-purple' : 'text-[13px] font-bold text-sky-700' }}">Catatan Operasional Simanis (Infomugi)</p>
                    <ul class="mt-1.5 space-y-1 text-[11px] {{ $hp ? 'text-hpanel-muted' : 'text-slate-600' }} list-disc pl-4">
                        <li>Contoh sumber aktif: ±76 keyword dari <code class="font-mono">/api/v1/simanis/keywords</code>.</li>
                        <li>Preset default: batas keyword 5 × per_page 20 × maks 1 halaman = maksimal ±100 kandidat artikel per run (6 panggilan API: 1 parent + 5 detail).</li>
                        <li>Urutan batas: hanya keyword berstatus aktif yang diambil, lalu <strong>Batas per Run</strong> membatasi artikel <em>baru</em> yang disimpan; duplikat tidak dihitung.</li>
                        <li><strong>Batas integrasi otomatis / hari</strong> memotong total promosi run terjadwal per hari (WIB). Tombol sinkron editor tidak dibatasi angka ini.</li>
                        <li>Run terjadwal tidak memakai rewrite AI (0 panggilan berbayar); biaya AI hanya muncul saat editor menjalankan rewrite manual.</li>
                        <li>Artikel yang masih menunggu rewrite AI tidak akan diterbitkan otomatis sebelum rewrite selesai.</li>
                    </ul>
                </div>
            </div>

            <div class="space-y-3">
                <x-ui.stat-card title="Status Integrasi" :value="$integrasiAktif ? 'Aktif' : 'Nonaktif'" icon="power" :description="'Sakelar global sinkron terjadwal.'" :badge-type="$integrasiAktif ? 'emerald' : 'rose'" :badge="$integrasiAktif ? 'Aktif' : 'Mati'" />
                <x-ui.stat-card title="Auto-publish" :value="$autoPublishGlobal ? 'Aktif' : 'Nonaktif'" icon="send" :description="'Sakelar induk publikasi otomatis.'" :badge-type="$autoPublishGlobal ? 'emerald' : 'rose'" :badge="$autoPublishGlobal ? 'Aktif' : 'Mati'" />
                <x-ui.stat-card title="Menunggu Jadwal" :value="$jumlahJatuhTempo . ' sumber'" icon="alarm-clock" description="Aktif + otomatis + jatuh tempo." />
                @php
                    $antrianJadwalAktif = (bool) ($dataAntrean['aktif'] ?? false);
                    $antrianJadwalDijeda = (bool) ($dataAntrean['dijeda'] ?? false);
                    $batchJadwal = $dataAntrean['batch'] ?? null;
                    $labelAntrianJadwal = $antrianJadwalDijeda ? 'Dijeda' : ($antrianJadwalAktif ? 'Berjalan' : 'Tidak berjalan');
                @endphp
                <x-ui.stat-card title="Antrian Rewrite" :value="$labelAntrianJadwal" icon="list-checks" description="Digerakkan browser: satu item per permintaan selama tab Antrian Rewrite terbuka." :badge-type="$antrianJadwalDijeda ? 'indigo' : ($antrianJadwalAktif ? 'amber' : 'neutral')" :badge="$batchJadwal ? (min((int) $batchJadwal->diproses, (int) $batchJadwal->total).' dari '.(int) $batchJadwal->total.' item') : '0 item'" />
                <div class="bg-slate-900 rounded-xl p-4 text-slate-200">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Cara Kerja Antrian</p>
                    <div class="mt-2 space-y-1.5 text-[12px] leading-relaxed text-slate-300">
                        <p>Tulis ulang AI dari Penampungan diproses browser: satu item per permintaan selama tab <strong class="text-slate-100">Antrian Rewrite</strong> terbuka dan disegarkan tiap 3 detik.</p>
                        <p>Menutup tab menghentikan antrian tanpa menghapus item. Lanjutkan lewat tombol <strong class="text-slate-100">Lanjutkan</strong> selama statusnya <strong class="text-slate-100">Dijeda</strong>; <strong class="text-slate-100">Batalkan</strong> melepas seluruh item yang belum selesai kembali ke Penampungan.</p>
                        <p>Antrian ini tidak memakai <code class="font-mono">queue:work</code>. Yang bergantung pada worker hanya jalur terjadwal (<code class="font-mono">berita:sinkron</code>, <code class="font-mono">berita:terbitkan</code>) dan broadcast WhatsApp.</p>
                    </div>
                    <div class="mt-2 font-mono text-[12.5px] leading-relaxed">
                        <p><span class="text-emerald-400">*</span> * * * * cd /path/app &amp;&amp; php artisan schedule:run</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal lama "sinkron-keyword" dihapus pada FR-19: pemilih keyword kini tab tersendiri. --}}
</div>