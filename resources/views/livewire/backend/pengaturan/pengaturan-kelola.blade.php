@php
    $hp = \App\Support\TemaPanel::hostinger();
    // Tab yang memakai lebar penuh (tanpa kolom preview kanan).
    $tabLebar = ['landing', 'beranda', 'sisi', 'rilis', 'seo', 'pwa', 'analytics'];

    // Pratinjau varian ikon otomatis (rute /icon/*). Didefinisikan di tingkat akar
    // karena variabel yang dibuat di dalam slot komponen Blade tidak selalu terlihat
    // oleh loop di slot yang sama.
    $pratinjauIkon = [
        'size16' => ['label' => '16px', 'sisi' => 16],
        'size32' => ['label' => '32px', 'sisi' => 32],
        'size180' => ['label' => '180px', 'sisi' => 40],
        'size192' => ['label' => '192px', 'sisi' => 40],
        'size512' => ['label' => '512px', 'sisi' => 40],
        'maskable192' => ['label' => 'Maskable 192', 'sisi' => 40],
        'maskable512' => ['label' => 'Maskable 512', 'sisi' => 40],
    ];

    /*
     * FASE 6 — klasifikasi navigasi menjadi tiga tingkat:
     *   baris 1: GRUP fungsi (turunan dari tab aktif, bukan state baru)
     *   baris 2: TAB di dalam grup aktif
     *   baris 3: SUB-TAB (Alpine klien) hanya untuk tab yang kartunya berkelompok
     *
     * Peta ini HANYA mengatur tampilan. Kunci pengaturan, prop Livewire, dan
     * `simpan()` tidak berubah: panel konten tetap dijaga `@if($tabAktif === '...')`
     * di bagian bawah, jadi memindahkan tab antar grup tidak memindahkan field.
     * Daftar `tab` wajib identik dengan PengaturanKelola::TAB_SAH.
     */
    $ikonTab = [
        'umum' => 'globe', 'branding' => 'palette', 'kontak' => 'phone-call', 'sosmed' => 'share-2',
        'landing' => 'layout', 'beranda' => 'video', 'sisi' => 'panel-right', 'rilis' => 'git-branch',
        'seo' => 'search', 'pwa' => 'smartphone', 'analytics' => 'bar-chart-3',
        'penyimpanan' => 'hard-drive', 'whatsapp' => 'message-square', 'ai' => 'sparkles',
    ];

    $grupNav = [
        'identitas' => [
            'label' => 'Identitas & Kontak',
            'icon' => 'building-2',
            'tabs' => [
                'umum' => 'Profil & Umum',
                'branding' => 'Logo, Ikon & Tema',
                'kontak' => 'Kontak & Sekretariat',
                'sosmed' => 'Media Sosial & Tautan',
            ],
        ],
        'halaman' => [
            'label' => 'Halaman & Konten',
            'icon' => 'layout-template',
            'tabs' => [
                'landing' => 'Landing Page',
                'beranda' => 'Blok Beranda',
                'sisi' => 'Widget Sidebar',
                'rilis' => 'Rilis & Versi',
            ],
        ],
        'jangkauan' => [
            'label' => 'SEO, PWA & Analytics',
            'icon' => 'search-check',
            'tabs' => [
                'seo' => 'SEO & Meta',
                'pwa' => 'PWA / Aplikasi',
                'analytics' => 'Google Analytics',
            ],
        ],
        'integrasi' => [
            'label' => 'Integrasi Teknis',
            'icon' => 'plug-zap',
            'tabs' => [
                'penyimpanan' => 'Penyimpanan S3/MinIO',
                'whatsapp' => 'WhatsApp Gateway & QR',
                'ai' => 'Integrasi AI',
            ],
        ],
    ];

    // Sub-tab per tab. Kunci dalam = nilai `sub` Alpine, dipakai kembali oleh
    // `x-show` pada pembungkus kartu di tiap panel.
    $subNav = [
        'branding' => ['logo' => 'Logo & Ikon', 'tema' => 'Tema Panel'],
        'penyimpanan' => ['disk' => 'Profil Disk', 'kredensial' => 'Kredensial & Uji'],
        'whatsapp' => ['konek' => 'Portal & QR', 'api' => 'Server, Webhook & Uji'],
        'seo' => ['meta' => 'Meta & Gambar OG', 'verifikasi' => 'Verifikasi Mesin Cari', 'gerbang' => 'Indeks, Sitemap & Feed'],
        'pwa' => ['dasar' => 'Master & Identitas', 'tampilan' => 'Warna & Ikon Aplikasi'],
    ];

    // Pencarian hanya bisa menyaring kartu yang benar-benar ada di DOM (panel aktif),
    // jadi kata kunci di bawah dipakai untuk menawarkan lompat ke tab pemiliknya.
    // Ini indeks tab, bukan pencarian teks lengkap ke seluruh field.
    $kamusTab = [
        'umum' => ['nama situs', 'tagline', 'profil institusi', 'deskripsi situs', 'alamat kantor', 'singkatan'],
        'branding' => ['logo', 'favicon', 'ikon', 'apple touch', 'maskable', 'varian ikon', 'tema', 'warna', 'hostinger', 'tata letak panel'],
        'kontak' => ['telepon', 'telp', 'email', 'helpdesk', 'sekretariat', 'jam layanan', 'nomor resmi'],
        'sosmed' => ['instagram', 'facebook', 'youtube', 'tiktok', 'twitter', 'tautan afiliasi'],
        'landing' => ['landing', 'html', 'halaman depan', 'mode beranda'],
        'beranda' => ['blok', 'spotlight', 'shorts', 'video beranda', 'skema zona', 'iklan'],
        'sisi' => ['sidebar', 'widget', 'strip terkini', 'panel kanan'],
        'rilis' => ['rilis', 'versi', 'changelog', 'build'],
        'seo' => ['seo', 'meta', 'judul bawaan', 'og:image', 'open graph', 'sitemap', 'robots', 'noindex', 'feed', 'rss', 'verifikasi', 'json-ld', 'penerbit'],
        'pwa' => ['pwa', 'manifest', 'service worker', 'offline', 'pasang aplikasi', 'install', 'theme-color', 'cache', 'ikon aplikasi'],
        'analytics' => ['analytics', 'gtag', 'ga4', 'measurement id', 'privasi', 'pengiriman data'],
        'penyimpanan' => ['s3', 'minio', 'wasabi', 'r2', 'ionos', 'supabase', 'disk', 'bucket', 'endpoint', 'access key', 'secret', 'profil penyimpanan'],
        'whatsapp' => ['whatsapp', 'evolution', 'webhook', 'qr', 'gateway', 'instance', 'token', 'bot', 'siaran', 'broadcast', 'kirim pesan'],
        'ai' => ['ai', 'openrouter', 'model', 'prompt', 'tag ai', 'rewrite', 'uji model'],
    ];

    $grupAktif = 'identitas';
    foreach ($grupNav as $grupKey => $cfgGrup) {
        if (array_key_exists($tabAktif, $cfgGrup['tabs'])) {
            $grupAktif = $grupKey;
            break;
        }
    }

    $indeksCari = [];
    foreach ($grupNav as $cfgGrup) {
        foreach ($cfgGrup['tabs'] as $tabKey => $tabLabel) {
            $indeksCari[$tabKey] = ['label' => $tabLabel, 'kata' => $kamusTab[$tabKey] ?? []];
        }
    }
@endphp

{{-- Fase 6: `cari` hidup di AKAR komponen supaya tidak hilang saat Livewire menukar
     panel tab, dan tetap terbaca oleh pill sub-tab (scope Alpine anak mewarisi induk).
     Penyaringan kartu dibatasi ke `[data-panel-utama]` agar kolom kanan (status &
     pratinjau) tidak ikut disembunyikan. --}}
<div
    class="space-y-6"
    x-data="{
        cari: '',
        cocok: 0,
        kamus: @js($indeksCari),
        tabAktifDom() {
            var el = this.$root.querySelector('[data-tab-aktif]');

            return el ? el.getAttribute('data-tab-aktif') : '';
        },
        saring() {
            var q = (this.cari || '').trim().toLowerCase();
            var jumlah = 0;

            this.$root.querySelectorAll('[data-panel-utama] [data-kartu-form]').forEach(function (kartu) {
                if (q === '' || (kartu.innerText || '').toLowerCase().indexOf(q) !== -1) {
                    kartu.style.display = '';
                    if (q !== '') { jumlah++; }
                } else {
                    kartu.style.display = 'none';
                }
            });

            this.cocok = jumlah;
        },
        bersihkan() {
            this.cari = '';
            this.saring();
        },
        tercantum(tab) {
            var q = (this.cari || '').trim().toLowerCase();
            var entri = this.kamus[tab];

            if (q === '' || !entri || tab === this.tabAktifDom()) { return false; }

            return (entri.kata || []).some((kata) => kata.indexOf(q) !== -1 || q.indexOf(kata) !== -1);
        }
    }"
    x-init="$watch('cari', () => saring()); window.addEventListener('livewire:update', () => { if (cari !== '') { $nextTick(() => saring()); } })"
>

    <!-- FLASH NOTIFICATION -->
    @if(session()->has('pesan'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0' }}">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </div>
                <span>{{ session('pesan') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-emerald-500 hover:text-emerald-800 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- 1. HEADER BANNER -->
    <x-form.header
        title="Pengaturan & Konfigurasi Portal"
        subtitle="Kelola identitas resmi, informasi kontak, media sosial, aset branding, serta seluruh konten landing page frontend."
        badge="Konfigurasi CMS Global"
        icon="settings"
    >
        <x-slot:actions>
            @if($tabAktif !== 'rilis')
            <x-form.button 
                type="button" 
                variant="primary" 
                size="default" 
                icon="save" 
                loading-target="simpan"
                wire:click="simpan"
            >
                Simpan Semua Pengaturan
            </x-form.button>
            @endif
        </x-slot:actions>
    </x-form.header>

    <!-- 2. NAVIGASI: GRUP FUNGSI -> TAB -> (SUB-TAB DI DALAM PANEL) -->
    <div class="{{ $hp ? 'bg-white p-1 rounded-xl border border-gray-200/90 shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'bg-white p-1.5 rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-xs' }}">
        <!-- Baris 1: kelompok fungsi. Grup BUKAN state baru: klik grup membuka tab
             pertamanya, sehingga `wire:snapshot` tidak ikut bertambah. -->
        <div class="{{ $hp ? 'flex items-center gap-0.5 overflow-x-auto scrollbar-none pb-1.5 mb-1.5 border-b border-gray-100' : 'flex items-center gap-1 overflow-x-auto scrollbar-none pb-2 mb-2 border-b border-slate-100' }}">
            @foreach($grupNav as $grupKey => $cfgGrup)
                @php $grupOn = $grupAktif === $grupKey; $tabGrup = array_key_first($cfgGrup['tabs']); @endphp
                <button type="button" wire:click="setTab('{{ $tabGrup }}')" class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[11.5px] font-semibold transition-colors flex items-center gap-1.5 cursor-pointer shrink-0 whitespace-nowrap border-b-2 ' . ($grupOn ? 'text-hpanel-purple border-hpanel-purple' : 'text-gray-400 border-transparent hover:text-hpanel-text') : 'px-3 py-1.5 rounded-xl text-[11px] font-black uppercase tracking-wide transition-colors flex items-center gap-1.5 cursor-pointer shrink-0 whitespace-nowrap border-b-2 ' . ($grupOn ? 'text-slate-900 border-slate-900' : 'text-slate-400 border-transparent hover:text-slate-700') }}">
                    <i data-lucide="{{ $cfgGrup['icon'] }}" class="w-3.5 h-3.5 {{ $grupOn ? ($hp ? 'text-hpanel-purple' : 'text-slate-900') : ($hp ? 'text-gray-300' : 'text-slate-300') }}"></i>
                    <span>{{ $cfgGrup['label'] }}</span>
                </button>
            @endforeach
        </div>

        <!-- Baris 2: tab di dalam grup aktif -->
        <div class="flex items-center gap-1 overflow-x-auto scrollbar-none">
            @php
                // Bentuk $tabs dipertahankan (label + icon) supaya markup tombol tab
                // di bawah tidak perlu diubah dan gaya kedua tema tetap sama.
                $tabs = [];
                foreach ($grupNav[$grupAktif]['tabs'] as $kTab => $lTab) {
                    $tabs[$kTab] = ['label' => $lTab, 'icon' => $ikonTab[$kTab] ?? 'settings'];
                }
            @endphp

            @foreach($tabs as $tabKey => $tabCfg)
                <button 
                    type="button" 
                    wire:click="setTab('{{ $tabKey }}')"
                    @if($tabAktif === $tabKey) data-tab-aktif="{{ $tabKey }}" @endif
                    class="{{ $hp ? 'px-3 py-1.5 rounded-lg text-[12.5px] font-semibold transition-colors flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap ' . ($tabAktif === $tabKey ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'text-gray-500 hover:text-hpanel-text hover:bg-gray-50') : 'px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl text-xs font-bold uppercase tracking-wider transition-all flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap ' . ($tabAktif === $tabKey ? 'shadow-sm font-black' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80') }}"
                    @if(!$hp) style="{{ $tabAktif === $tabKey ? 'background-color: var(--cms-primary); color: #ffffff;' : '' }}" @endif
                >
                    <i data-lucide="{{ $tabCfg['icon'] }}" class="w-4 h-4 {{ $hp ? ($tabAktif === $tabKey ? 'text-hpanel-purple' : 'text-gray-400') : ($tabAktif === $tabKey ? 'text-white' : 'text-slate-400') }}"></i>
                    <span>{{ $tabCfg['label'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Baris 3: pencarian. Kartu disaring pada panel aktif saja; chip "Buka:"
             adalah lompat tab berbasis $kamusTab (indeks tab, bukan full-text). --}}
        <div class="{{ $hp ? 'pt-1.5 mt-1.5 border-t border-gray-100 flex flex-wrap items-center gap-x-2 gap-y-1.5' : 'pt-2 mt-2 border-t border-slate-100 flex flex-wrap items-center gap-x-2.5 gap-y-1.5' }}">
            <div class="relative flex-1 min-w-[190px] max-w-xs">
                <i data-lucide="search" class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                <input
                    type="search"
                    x-model.debounce.200ms="cari"
                    placeholder="Cari pengaturan di tab ini"
                    class="{{ $hp ? 'w-full h-9 pl-9 pr-3 text-[13px] bg-white border border-gray-200 hover:border-gray-300 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/20 rounded-lg outline-none transition-colors placeholder:text-gray-400' : 'w-full h-9 pl-9 pr-3 text-[13px] bg-white border border-slate-200 hover:border-slate-300 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 rounded-xl outline-none transition-all placeholder:text-slate-400' }}"
                >
            </div>
            <span x-show="cari !== ''" x-cloak class="{{ $hp ? 'text-[11.5px] text-gray-500' : 'text-[11px] font-semibold text-slate-500' }}">
                <span x-text="cocok"></span> kartu cocok
            </span>
            <button x-show="cari !== ''" x-cloak type="button" x-on:click="bersihkan()" class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-purple hover:underline' : 'text-[11px] font-bold uppercase tracking-wide text-slate-500 hover:text-slate-800' }}">
                Bersihkan
            </button>
            @foreach($indeksCari as $tabKey => $entri)
                @continue($tabKey === $tabAktif)
                <button
                    type="button"
                    wire:click="setTab('{{ $tabKey }}')"
                    x-show="tercantum('{{ $tabKey }}')"
                    x-cloak
                    class="{{ $hp ? 'text-[11.5px] font-medium text-hpanel-purple bg-hpanel-purpleLight border border-hpanel-purple/20 rounded-lg px-2 py-1 whitespace-nowrap' : 'text-[11px] font-bold uppercase tracking-wide text-slate-600 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1 whitespace-nowrap hover:bg-slate-100' }}"
                >Buka: {{ $entri['label'] }}</button>
            @endforeach
        </div>
    </div>

    <!-- 3. FORM BODY -->
    <form wire:submit.prevent="simpan" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <!-- Left Column: Active Tab Inputs (8 cols, atau 12 cols untuk landing/beranda/rilis) -->
            <div data-panel-utama class="{{ in_array($tabAktif, $tabLebar) ? 'lg:col-span-12' : 'lg:col-span-8' }} space-y-6">

                <!-- TAB 1: PROFIL & INFORMASI UMUM -->
                @if($tabAktif === 'umum')
                    <x-form.card 
                        title="Identitas & Profil Situs" 
                        subtitle="Informasi dasar institusi yang muncul pada judul browser, header, dan meta deskripsi pencarian."
                        icon="globe"
                    >
                        <!-- Nama Situs -->
                        <x-form.field label="Nama Portal / Situs" name="nama_situs" :required="true">
                            <x-form.input 
                                name="nama_situs" 
                                wire:model.live.debounce.300ms="nama_situs" 
                                placeholder="Contoh: Starterkit CMS" 
                                icon="globe"
                            />
                        </x-form.field>

                        <!-- Tagline / Slogan -->
                        <x-form.field label="Tagline / Slogan Resmi" name="tagline_situs">
                            <x-form.input 
                                name="tagline_situs" 
                                wire:model.live.debounce.300ms="tagline_situs" 
                                placeholder="Contoh: Modern, Fast, and Scalable Web Portal" 
                                icon="award"
                            />
                        </x-form.field>

                        <!-- Deskripsi Situs -->
                        <x-form.field label="Deskripsi Profil Organisasi" name="deskripsi_situs" hint="Ditampilkan di footer dan meta tag search engine">
                            <x-form.textarea 
                                name="deskripsi_situs" 
                                wire:model.live.debounce.300ms="deskripsi_situs" 
                                placeholder="Tuliskan deskripsi singkat mengenai portal situs ini..." 
                                rows="3"
                            />
                        </x-form.field>

                        <!-- Alamat Kantor -->
                        <x-form.field label="Alamat Sekretariat Lengkap" name="alamat_kantor">
                            <x-form.textarea 
                                name="alamat_kantor" 
                                wire:model.live.debounce.300ms="alamat_kantor" 
                                placeholder="Contoh: Jl. Pajajaran No. 123, Bandung, Jawa Barat 40171" 
                                rows="2"
                            />
                        </x-form.field>

                        <!-- Pengaturan Status Akses Frontend Website (Show On/Off) -->
                        <div class="{{ $hp ? 'pt-4 border-t border-gray-100' : 'pt-4 border-t border-slate-100' }}">
                            <div class="{{ $hp ? 'p-4 rounded-xl bg-gray-50 border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4' : 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4' }}">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="globe" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple' : 'w-4 h-4' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                        <span class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-bold text-slate-800' }}">Tampilkan Website Frontend (Portal Publik)</span>
                                        @if($tampilkan_frontend)
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700' }}">Aktif (On)</span>
                                        @else
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-rose-50 text-hpanel-red border border-rose-100' : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700' }}">Nonaktif (Off - Langsung Login)</span>
                                        @endif
                                    </div>
                                    <p class="{{ $hp ? 'text-[11.5px] text-gray-500 leading-relaxed max-w-xl' : 'text-[11px] text-slate-500 leading-relaxed max-w-xl' }}">
                                        Jika diaktifkan, halaman portal publik (beranda, berita, galeri, dll.) dapat diakses publik. Jika dinonaktifkan (Off), setiap pengunjung yang membuka situs akan otomatis diarahkan (redirect) ke halaman login panel admin.
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <x-form.checkbox 
                                        type="toggle"
                                        id="tampilkan_frontend"
                                        name="tampilkan_frontend"
                                        wire:model.live="tampilkan_frontend"
                                        color="blue"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Pengaturan Registrasi Pengguna Publik -->
                        <div class="{{ $hp ? 'pt-4 border-t border-gray-100' : 'pt-4 border-t border-slate-100' }}">
                            <div class="{{ $hp ? 'p-4 rounded-xl bg-gray-50 border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4' : 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4' }}">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="user-plus" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple' : 'w-4 h-4' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                        <span class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-bold text-slate-800' }}">Pendaftaran Akun Baru (Frontend)</span>
                                        @if($izinkan_registrasi)
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700' }}">Aktif</span>
                                        @else
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-rose-50 text-hpanel-red border border-rose-100' : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700' }}">Dinonaktifkan</span>
                                        @endif
                                    </div>
                                    <p class="{{ $hp ? 'text-[11.5px] text-gray-500 leading-relaxed max-w-xl' : 'text-[11px] text-slate-500 leading-relaxed max-w-xl' }}">
                                        Aktifkan untuk mengizinkan pengguna publik mendaftarkan akun baru melalui halaman login / formulir pendaftaran. Jika dinonaktifkan, formulir pendaftaran akan ditutup dan tautan pendaftaran disembunyikan.
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <x-form.checkbox 
                                        type="toggle"
                                        id="izinkan_registrasi"
                                        name="izinkan_registrasi"
                                        wire:model.live="izinkan_registrasi"
                                        color="blue"
                                    />
                                </div>
                            </div>
                        </div>
                    </x-form.card>
                @endif

                <!-- TAB 2: HALAMAN DEPAN (NEWS PAGE / LANDING PAGE HTML) -->
                @if($tabAktif === 'landing')

                    <!-- Mode Halaman Depan -->
                    <x-form.card
                        title="Mode Halaman Depan"
                        subtitle="Pilih tampilan beranda: portal berita bawaan (News Page) atau halaman landing kustom dari HTML."
                        icon="layout"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <label class="cursor-pointer block">
                                <input type="radio" name="mode_halaman_depan" value="news" wire:model.live="mode_halaman_depan" class="peer sr-only">
                                <div class="{{ $hp ? 'rounded-xl border border-gray-200/90 bg-white p-4 transition hover:border-gray-300' : 'rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-slate-300' }} peer-checked:border-emerald-500 peer-checked:ring-2 peer-checked:ring-emerald-500/15">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="newspaper" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : 'text-emerald-600' }}"></i>
                                        <span class="text-[13.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">News Page</span>
                                    </div>
                                    <p class="mt-1 text-[12px] leading-relaxed {{ $hp ? 'text-hpanel-muted' : 'text-slate-500' }}">
                                        Beranda portal berita bawaan: headline, kategori, wilayah, video, dan feed warta.
                                    </p>
                                </div>
                            </label>

                            <label class="cursor-pointer block">
                                <input type="radio" name="mode_halaman_depan" value="landing" wire:model.live="mode_halaman_depan" class="peer sr-only">
                                <div class="{{ $hp ? 'rounded-xl border border-gray-200/90 bg-white p-4 transition hover:border-gray-300' : 'rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-slate-300' }} peer-checked:border-emerald-500 peer-checked:ring-2 peer-checked:ring-emerald-500/15">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="code-2" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : 'text-emerald-600' }}"></i>
                                        <span class="text-[13.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Landing Page</span>
                                    </div>
                                    <p class="mt-1 text-[12px] leading-relaxed {{ $hp ? 'text-hpanel-muted' : 'text-slate-500' }}">
                                        Beranda menampilkan halaman murni dari kode HTML yang Anda tempel di bawah.
                                    </p>
                                </div>
                            </label>
                        </div>

                        <div class="mt-3 rounded-xl border px-3.5 py-2.5 text-[12px] leading-relaxed {{ $mode_halaman_depan === 'landing' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-slate-200 bg-slate-50 text-slate-600' }}">
                            @if($mode_halaman_depan === 'landing')
                                Mode <strong>Landing Page</strong> aktif. Beranda akan menampilkan HTML kustom. Jika HTML masih kosong, portal berita tetap ditampilkan.
                            @else
                                Mode <strong>News Page</strong> aktif. Beranda menampilkan portal berita. HTML landing tetap tersimpan namun belum ditampilkan.
                            @endif
                        </div>
                    </x-form.card>

                    <!-- HTML Landing Page -->
                    <x-form.card
                        title="HTML Landing Page"
                        subtitle="Tempel kode HTML lengkap di sini. Satu kolom ini cukup untuk membuat satu landing page."
                        icon="code-2"
                    >
                        <x-form.field label="Kode HTML" name="landing_html" hint="Boleh fragmen HTML atau dokumen HTML penuh (DOCTYPE, html, head, body, style, script).">
                            <textarea
                                id="landing_html"
                                name="landing_html"
                                rows="26"
                                wire:model="landing_html"
                                spellcheck="false"
                                placeholder="<!-- Tempel kode HTML landing page di sini -->"
                                class="w-full font-mono text-[12.5px] leading-relaxed rounded-xl px-3.5 py-3 focus:outline-none transition-all resize-y {{ $hp ? 'bg-white border border-gray-200/90 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'bg-white border border-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/15' }}"
                            ></textarea>
                        </x-form.field>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <span class="text-[11.5px] {{ $hp ? 'text-hpanel-muted' : 'text-slate-500' }}">
                                {{ number_format(strlen($landing_html)) }} karakter
                            </span>
                            <a href="{{ route('beranda') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-[12px] font-semibold {{ $hp ? 'text-hpanel-purple hover:text-hpanel-purple/80' : 'text-emerald-600 hover:text-emerald-700' }}">
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                Buka Halaman Depan
                            </a>
                        </div>
                    </x-form.card>

                @endif

                <!-- TAB: BLOK VIDEO BERANDA (ON/OFF PER BLOK) -->
                @if($tabAktif === 'beranda')
                    <x-form.card
                        title="Blok Video Beranda"
                        subtitle="Nyalakan atau matikan blok video pada halaman depan portal. Pengaturan ini hanya memengaruhi tampilan beranda."
                        icon="video"
                    >
                        <!-- Blok Sorotan Istimewa (Hero ISTIMEWA+ & Playlist) -->
                        <div class="{{ $hp ? 'pt-4 border-t border-gray-100' : 'pt-4 border-t border-slate-100' }}">
                            <div class="{{ $hp ? 'p-4 rounded-xl bg-gray-50 border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4' : 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4' }}">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="star" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple' : 'w-4 h-4' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                        <span class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-bold text-slate-800' }}">Blok Sorotan Istimewa (ISTIMEWA+)</span>
                                        @if($beranda_blok_spotlight_aktif)
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700' }}">Aktif (On)</span>
                                        @else
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-rose-50 text-hpanel-red border border-rose-100' : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700' }}">Nonaktif (Off)</span>
                                        @endif
                                    </div>
                                    <p class="{{ $hp ? 'text-[11.5px] text-gray-500 leading-relaxed max-w-xl' : 'text-[11px] text-slate-500 leading-relaxed max-w-xl' }}">
                                        Menampilkan hero video ISTIMEWA+ beserta Playlist Sorotan di beranda. Jika dinonaktifkan (Off), seluruh blok hilang dari halaman depan. Data video, halaman listing video, dan sinkronisasi YouTube/TikTok tetap berjalan seperti biasa.
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <x-form.checkbox 
                                        type="toggle"
                                        id="beranda_blok_spotlight_aktif"
                                        name="beranda_blok_spotlight_aktif"
                                        wire:model.live="beranda_blok_spotlight_aktif"
                                        color="blue"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Blok Jabar Shorts (Carousel 9:16) -->
                        <div class="{{ $hp ? 'pt-4 border-t border-gray-100' : 'pt-4 border-t border-slate-100' }}">
                            <div class="{{ $hp ? 'p-4 rounded-xl bg-gray-50 border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4' : 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4' }}">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="clapperboard" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple' : 'w-4 h-4' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                        <span class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-bold text-slate-800' }}">Blok Jabar Shorts (Carousel 9:16)</span>
                                        @if($beranda_blok_shorts_aktif)
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700' }}">Aktif (On)</span>
                                        @else
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-rose-50 text-hpanel-red border border-rose-100' : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700' }}">Nonaktif (Off)</span>
                                        @endif
                                    </div>
                                    <p class="{{ $hp ? 'text-[11.5px] text-gray-500 leading-relaxed max-w-xl' : 'text-[11px] text-slate-500 leading-relaxed max-w-xl' }}">
                                        Menampilkan carousel video pendek "Jabar Shorts" di beranda. Jika dinonaktifkan (Off), seluruh blok hilang dari halaman depan. Data video, halaman listing video, dan sinkronisasi YouTube/TikTok tetap berjalan seperti biasa.
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <x-form.checkbox 
                                        type="toggle"
                                        id="beranda_blok_shorts_aktif"
                                        name="beranda_blok_shorts_aktif"
                                        wire:model.live="beranda_blok_shorts_aktif"
                                        color="blue"
                                    />
                                </div>
                            </div>
                        </div>
                    </x-form.card>

                    <x-form.card
                        title="Skema Zona Beranda"
                        subtitle="Posisi blok video dan kotak iklan pada halaman depan, mengikuti urutan render nyata."
                        icon="layout-template"
                    >
                        @php
                            $petaBeranda = \App\Support\PetaSlotIklan::halaman('beranda');
                            $petaStatusSlot = \App\Support\PetaSlotIklan::statusSlot();
                            $petaMasterIklan = app(\App\Services\IklanService::class)->masterAktif();
                        @endphp
                        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted leading-relaxed' : 'text-[11px] text-slate-500 leading-snug' }}">
                            Status blok video mengikuti nilai toggle saat ini (termasuk perubahan yang belum disimpan). Status kotak iklan dibaca dari data tersimpan; kelola di menu <span class="font-bold">Iklan → Slot &amp; Pengaturan</span>.
                        </p>
                        <x-ui.peta-slot
                            :halaman="$petaBeranda"
                            :slot-map="$petaStatusSlot"
                            :master-aktif="$petaMasterIklan"
                            :sorotan="['spotlight', 'shorts']"
                            :status-blok="['spotlight' => (bool) $beranda_blok_spotlight_aktif, 'shorts' => (bool) $beranda_blok_shorts_aktif]"
                        />
                    </x-form.card>
                @endif

                <!-- TAB: SAKLAR TICKER & WIDGET SIDEBAR PORTAL -->
                @if($tabAktif === 'sisi')
                    @php
                        // Kelas chrome salinan pola tab "Blok Beranda" supaya konsisten di
                        // kedua tema panel (basic / hostinger).
                        $saklarKotak = $hp
                            ? 'p-4 rounded-xl bg-gray-50 border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4'
                            : 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4';
                        $saklarJudul = $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-bold text-slate-800';
                        $saklarDesc = $hp ? 'text-[11.5px] text-gray-500 leading-relaxed max-w-xl' : 'text-[11px] text-slate-500 leading-relaxed max-w-xl';
                        $saklarBadgeOn = $hp
                            ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20'
                            : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700';
                        $saklarBadgeOff = $hp
                            ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-rose-50 text-hpanel-red border border-rose-100'
                            : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700';
                        $saklarCatatan = $hp
                            ? 'mt-4 pt-4 border-t border-gray-100 flex items-start gap-2.5 text-[11.5px] text-gray-500 leading-relaxed'
                            : 'mt-4 pt-4 border-t border-slate-100 flex items-start gap-2.5 text-[11px] text-slate-500 leading-relaxed';

                        // Nama kunci diambil dari konstanta kelas support (satu sumber kebenaran
                        // dengan properti Livewire, aturan validasi, dan peta simpan()).
                        $saklarWidget = [
                            ['kunci' => \App\Support\BlokTampilan::TICKER, 'nilai' => $tampilan_ticker_terkini_aktif, 'ikon' => 'megaphone',
                                'judul' => 'Strip Berita Terkini (Badge TERKINI + Ticker)',
                                'desc' => 'Menampilkan badge TERKINI beserta running text di baris paling atas portal: beranda, /berita, kanal kategori, halaman tag, dan halaman detail berita. Saat Nonaktif (Off), hanya strip itu yang hilang — tanggal, tombol Cuaca, dan tombol mode gelap tetap tampil. Halaman /lapor, /galeri, /unduhan, dan /kontak memakai layout tanpa baris atas sehingga tidak terpengaruh.'],
                            ['kunci' => \App\Support\BlokSisi::TRENDING, 'nilai' => $sisi_widget_trending_aktif, 'ikon' => 'trending-up',
                                'judul' => 'Widget Topik Trending',
                                'desc' => 'Satu saklar untuk seluruh varian serumpun: blok Topik Trending di sidebar /berita, strip topik di beranda, dan kartu Topik Populer pada halaman detail berita. Data tag, halaman /berita/tag/*, dan proses penandaan tag otomatis tetap berjalan.'],
                            ['kunci' => \App\Support\BlokSisi::TERPOPULER, 'nilai' => $sisi_widget_terpopuler_aktif, 'ikon' => 'flame',
                                'judul' => 'Widget Terpopuler',
                                'desc' => 'Menyangkut kartu Terpopuler di sidebar /berita, panel Terpopuler di samping hero beranda, dan blok Populer pada sidebar halaman detail. Saat Nonaktif (Off), kolom konten mengambil lebar penuh dan tombol Populer di navigasi bawah layar ikut disembunyikan agar tidak menjadi tombol mati. Pencatatan serta penghitungan jumlah dilihat tetap berjalan.'],
                            ['kunci' => \App\Support\BlokSisi::WILAYAH, 'nilai' => $sisi_widget_wilayah_aktif, 'ikon' => 'map',
                                'judul' => 'Widget Kanal Wilayah',
                                'desc' => 'Menyembunyikan kartu Kanal Wilayah di sidebar /berita dan blok pilihan wilayah di beranda. Filter wilayah pada halaman, daftar Jaringan Wilayah di footer, serta data wilayah tiap artikel tidak berubah.'],
                            ['kunci' => \App\Support\BlokSisi::LAPOR, 'nilai' => $sisi_widget_lapor_aktif, 'ikon' => 'send',
                                'judul' => 'Kartu Ajakan Lapor (Beranda)',
                                'desc' => 'Hanya menyembunyikan kartu ajakan Lapor Aduan Warga di sidebar beranda. Tombol Lapor di header, tautan di footer, halaman /lapor, dan bot WhatsApp tetap berfungsi seperti biasa.'],
                        ];
                    @endphp

                    <x-form.card
                        title="Widget &amp; Tampilan Sidebar Portal"
                        subtitle="Nyalakan atau matikan strip terkini dan kartu widget pada sisi portal. Pengaturan ini hanya memengaruhi tampilan."
                        icon="panel-right"
                    >
                        <div class="mt-1 space-y-3.5">
                            @foreach($saklarWidget as $saklar)
                                <div class="{{ $saklarKotak }}" wire:key="saklar-sisi-{{ $saklar['kunci'] }}">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="{{ $saklar['ikon'] }}" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple' : 'w-4 h-4' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                            <span class="{{ $saklarJudul }}">{{ $saklar['judul'] }}</span>
                                            @if($saklar['nilai'])
                                                <span class="{{ $saklarBadgeOn }}">Aktif (On)</span>
                                            @else
                                                <span class="{{ $saklarBadgeOff }}">Nonaktif (Off)</span>
                                            @endif
                                        </div>
                                        <p class="{{ $saklarDesc }}">{{ $saklar['desc'] }}</p>
                                    </div>
                                    <div class="shrink-0">
                                        <x-form.checkbox
                                            type="toggle"
                                            id="{{ $saklar['kunci'] }}"
                                            name="{{ $saklar['kunci'] }}"
                                            wire:model.live="{{ $saklar['kunci'] }}"
                                            color="blue"
                                        />
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="{{ $saklarCatatan }}">
                            <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <p>Saklar ini murni mengurasi tampilan. Data, CRUD, sinkronisasi, dan statistik tetap berjalan; widget yang dimatikan dapat dinyalakan kembali kapan saja. Perubahan tampil di halaman publik setelah <span class="{{ $hp ? 'font-medium text-hpanel-text' : 'font-bold text-slate-700' }}">Simpan</span>.</p>
                        </div>
                    </x-form.card>
                @endif

                <!-- TAB 3: KONTAK & SEKRETARIAT -->
                @if($tabAktif === 'kontak')
                    <x-form.card 
                        title="Kontak Resmi & Unit Layanan" 
                        subtitle="Informasi korespondensi resmi, alamat email helpdesk, dan saluran komunikasi publik."
                        icon="phone-call"
                    >
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-form.field label="Alamat Email Resmi" name="email_kontak">
                                <x-form.input 
                                    name="email_kontak" 
                                    wire:model.live.debounce.300ms="email_kontak" 
                                    placeholder="sekretariat@organisasi.id" 
                                    icon="mail"
                                />
                            </x-form.field>

                            <x-form.field label="Nomor Telepon Kantor" name="nomor_telepon">
                                <x-form.input 
                                    name="nomor_telepon" 
                                    wire:model.live.debounce.300ms="nomor_telepon" 
                                    placeholder="022-8587xxxx" 
                                    icon="phone"
                                />
                            </x-form.field>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-form.field label="Nomor WhatsApp Helpdesk" name="nomor_whatsapp">
                                <x-form.input 
                                    name="nomor_whatsapp" 
                                    wire:model.live.debounce.300ms="nomor_whatsapp" 
                                    placeholder="081234567890" 
                                    icon="message-circle"
                                />
                            </x-form.field>

                            <x-form.field label="Jam Layanan Kantor" name="jam_operasional">
                                <x-form.input 
                                    name="jam_operasional" 
                                    wire:model="jam_operasional" 
                                    placeholder="Senin - Jumat: 08.00 - 16.00 WIB" 
                                    icon="clock"
                                />
                            </x-form.field>
                        </div>
                    </x-form.card>
                @endif

                <!-- TAB 4: MEDIA SOSIAL -->
                @if($tabAktif === 'sosmed')
                    <x-form.card 
                        title="Media Sosial & Portal Afiliasi" 
                        subtitle="Tautan akun media sosial resmi untuk publikasi kegiatan dan keterhubungan publik."
                        icon="share-2"
                    >
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-form.field label="Instagram URL" name="instagram">
                                <x-form.input 
                                    name="instagram" 
                                    wire:model.live.debounce.300ms="instagram" 
                                    placeholder="https://instagram.com/username" 
                                    icon="instagram"
                                />
                            </x-form.field>

                            <x-form.field label="Facebook Fanpage URL" name="facebook">
                                <x-form.input 
                                    name="facebook" 
                                    wire:model.live.debounce.300ms="facebook" 
                                    placeholder="https://facebook.com/fanpage" 
                                    icon="facebook"
                                />
                            </x-form.field>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-form.field label="YouTube Channel URL" name="youtube">
                                <x-form.input 
                                    name="youtube" 
                                    wire:model.live.debounce.300ms="youtube" 
                                    placeholder="https://youtube.com/@channel" 
                                    icon="video"
                                />
                            </x-form.field>

                            <x-form.field label="TikTok Account URL" name="tiktok">
                                <x-form.input 
                                    name="tiktok" 
                                    wire:model.live.debounce.300ms="tiktok" 
                                    placeholder="https://tiktok.com/@username" 
                                    icon="play"
                                />
                            </x-form.field>
                        </div>
                    </x-form.card>
                @endif

                <!-- TAB 5: LOGO & BRANDING -->
                @if($tabAktif === 'branding')
                    {{-- Sub-tab branding: [logo] 4 kartu aset ikonik, [tema] 2 kartu
                         preferensi panel admin. `sub` hanya ada di Alpine. --}}
                    <div x-data="{ sub: 'logo' }" class="space-y-5">
                        <x-form.subtab :items="$subNav['branding']" />

                        <div x-show="sub === 'logo' || cari !== ''" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <x-form.card 
                            title="Logo Utama Portal" 
                            subtitle="Format PNG transparan atau WEBP / SVG."
                            icon="image"
                        >
                            <x-form.image-upload
                                :upload="$uploadLogo"
                                :saved-path="$logo_path"
                                :url-tersimpan="\App\Support\SeoSitus::logoUrl()"
                                name="uploadLogo"
                                input-id="uploadLogoUtama"
                                accept="image/png,image/jpeg,image/webp,image/svg+xml,.png,.jpg,.jpeg,.webp,.svg"
                                empty-title="Unggah Logo Utama Portal"
                                empty-subtitle="Format PNG, SVG, WEBP (Maksimal 5MB)"
                                aspect-ratio="h-32 sm:h-36"
                                object-fit="object-contain p-2"
                            />
                        </x-form.card>

                        <x-form.card 
                            title="Favicon Web Icon" 
                            subtitle="Ikon kecil tab browser (ICO/PNG 32x32)."
                            icon="layout"
                        >
                            <x-form.image-upload
                                :upload="$uploadFavicon"
                                :saved-path="$favicon_path"
                                :url-tersimpan="\App\Support\SeoSitus::faviconAsetUrl()"
                                name="uploadFavicon"
                                input-id="uploadFaviconSitus"
                                accept="image/x-icon,image/vnd.microsoft.icon,image/ico,image/png,image/jpeg,image/webp,.ico,.png,.jpg,.jpeg,.webp"
                                empty-title="Unggah Favicon Situs"
                                empty-subtitle="Format ICO, PNG 32x32 (Maksimal 2MB)"
                                aspect-ratio="h-32 sm:h-36"
                                object-fit="object-contain p-2"
                            />
                        </x-form.card>

                        <x-form.card 
                            title="Apple Touch Icon" 
                            subtitle="Ikon 180x180 untuk layar utama iPhone/iPad. Kosongkan untuk memakai favicon."
                            icon="apple"
                        >
                            <x-form.image-upload
                                :upload="$uploadAppleIcon"
                                :saved-path="$apple_touch_icon_path"
                                :url-tersimpan="$apple_touch_icon_path ? \App\Support\SeoSitus::iconUrl('size180') : null"
                                name="uploadAppleIcon"
                                input-id="uploadAppleIconSitus"
                                accept="image/png,image/jpeg,image/webp,image/svg+xml,.png,.jpg,.jpeg,.webp,.svg"
                                empty-title="Unggah Apple Touch Icon"
                                empty-subtitle="Format PNG 180x180 (Maksimal 2MB)"
                                aspect-ratio="h-32 sm:h-36"
                                object-fit="object-contain p-2"
                            />
                        </x-form.card>

                        <x-form.card 
                            title="Varian Ikon Otomatis" 
                            subtitle="Dilayani rute /icon/* dari favicon aktif — URL tetap, bukan signed URL yang kadaluarsa."
                            icon="layout-grid"
                        >
                            <div class="flex flex-wrap items-end gap-4">
                                @foreach($pratinjauIkon as $varian => $cfgIkon)
                                    <div class="flex flex-col items-center gap-1.5" wire:key="pratinjau-ikon-{{ $varian }}">
                                        <img src="{{ url('/icon/' . $varian) }}" alt="Ikon {{ $cfgIkon['label'] }}"
                                             class="border rounded-lg bg-white p-0.5"
                                             style="width: {{ $cfgIkon['sisi'] }}px; height: {{ $cfgIkon['sisi'] }}px;"
                                             loading="lazy">
                                        <span class="{{ $hp ? 'text-[10.5px] text-gray-500' : 'text-[10px] font-bold uppercase tracking-wide text-slate-500' }}">{{ $cfgIkon['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <p class="{{ $hp ? 'text-[11.5px] text-gray-500 leading-relaxed mt-4' : 'text-[11px] text-slate-500 leading-relaxed mt-4' }}">
                                Favicon dan ikon situs memakai cache-buster <span class="font-mono">?v={{ \App\Support\SeoSitus::versiIkon() }}</span>; nilainya diturunkan dari stempel perubahan dan path keenam aset branding, sehingga ikut naik setiap kali konfigurasi branding/SEO/PWA/analytics benar-benar berubah — browser klien pun menyegar ikon.
                            </p>
                        </x-form.card>
                    </div>

                    <div x-show="sub === 'tema' || cari !== ''" x-cloak class="space-y-6">
                    <!-- Warna Tema Admin Panel -->
                    <x-form.card 
                        title="Warna Tema Default Admin Panel" 
                        subtitle="Tentukan skema warna aksen untuk tema Basic maupun Hostinger. Tema Hostinger memakai Ungu Hostinger sebagai default dan tetap bisa diganti."
                        icon="palette"
                    >
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">
                                @foreach($opsiWarnaTema as $keyWarna => $optWarna)
                                    <label 
                                        wire:key="opt-warna-{{ $keyWarna }}"
                                        class="{{ $hp ? 'relative flex flex-col p-4 rounded-xl border transition-colors cursor-pointer select-none group ' . ($warna_tema_admin === $keyWarna ? 'border-hpanel-purple bg-hpanel-purpleLight/30 ring-2 ring-hpanel-purple/10' : 'border-gray-200/90 hover:border-gray-300 bg-white') : 'relative flex flex-col p-4 rounded-2xl border-2 transition-all cursor-pointer select-none group ' . ($warna_tema_admin === $keyWarna ? 'border-slate-900 bg-slate-50/80 shadow-md ring-2 ring-slate-900/10' : 'border-slate-200/90 hover:border-slate-300 bg-white hover:bg-slate-50/50 shadow-2xs') }}"
                                    >
                                        <input 
                                            type="radio" 
                                            name="warna_tema_admin" 
                                            value="{{ $keyWarna }}" 
                                            wire:model.live="warna_tema_admin" 
                                            class="sr-only"
                                        >

                                        <!-- Header Color Pill & Radio Indicator -->
                                        <div class="flex items-center justify-between gap-2 mb-3">
                                            <div class="flex items-center gap-2">
                                                <span class="w-6 h-6 rounded-xl shadow-xs border border-white/40 ring-1 ring-black/10 shrink-0" style="background-color: {{ $optWarna['kode'] }};"></span>
                                                <span class="w-3 h-3 rounded-full shadow-2xs shrink-0" style="background-color: {{ $optWarna['aksen'] }};"></span>
                                            </div>

                                            <div class="{{ $hp ? 'w-5 h-5 rounded-full border-2 flex items-center justify-center transition-colors ' . ($warna_tema_admin === $keyWarna ? 'border-hpanel-purple bg-hpanel-purple text-white' : 'border-gray-300 group-hover:border-gray-400') : 'w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all ' . ($warna_tema_admin === $keyWarna ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 group-hover:border-slate-400') }}">
                                                @if($warna_tema_admin === $keyWarna)
                                                    <i data-lucide="check" class="w-3 h-3 text-white"></i>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Color Information -->
                                        <div>
                                            <div class="{{ $hp ? 'text-[12.5px] font-semibold text-hpanel-text tracking-tight' : 'text-xs font-black text-slate-800 tracking-tight group-hover:text-slate-950' }}">
                                                {{ $optWarna['label'] }}
                                            </div>
                                            <div class="{{ $hp ? 'text-[11.5px] text-gray-500 mt-1 leading-relaxed' : 'text-[11px] text-slate-500 mt-1 leading-relaxed' }}">
                                                {{ $optWarna['desc'] }}
                                            </div>
                                        </div>

                                        <!-- Mini Palette Preview Bar -->
                                        <div class="{{ $hp ? 'mt-3 pt-2.5 border-t border-gray-100 flex items-center gap-1.5' : 'mt-3 pt-2.5 border-t border-slate-100 flex items-center gap-1.5' }}">
                                            <div class="h-1.5 flex-1 rounded-full" style="background-color: {{ $optWarna['kode'] }};"></div>
                                            <div class="h-1.5 flex-1 rounded-full" style="background-color: {{ $optWarna['aksen'] }};"></div>
                                            <div class="h-1.5 w-6 rounded-full opacity-30" style="background-color: {{ $optWarna['kode'] }};"></div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            <p class="{{ $hp ? 'text-[11.5px] text-gray-500 flex items-center gap-1.5 mt-2' : 'text-[11px] text-slate-500 flex items-center gap-1.5 mt-2' }}">
                                <i data-lucide="info" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0' : 'w-3.5 h-3.5 text-slate-400 shrink-0' }}"></i>
                                <span>Pilihan warna diterapkan global ke sidebar, topbar, mobile drawer, aksen navigasi, tombol aksi, dan halaman autentikasi — termasuk pada tema Hostinger.</span>
                            </p>
                        </div>
                    </x-form.card>

                    <!-- Tema Layout Admin Panel -->
                    <x-form.card 
                        title="Tema Layout Admin Panel" 
                        subtitle="Pilih struktur tata letak panel admin yang digunakan seluruh pengguna."
                        icon="layout-template"
                    >
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
                                @foreach($opsiTemaLayout as $keyTema => $optTema)
                                    <label 
                                        wire:key="opt-tema-{{ $keyTema }}"
                                        class="{{ $hp ? 'relative flex flex-col rounded-xl border transition-colors cursor-pointer select-none group overflow-hidden ' . ($tema_layout_admin === $keyTema ? 'border-hpanel-purple bg-hpanel-purpleLight/30 ring-2 ring-hpanel-purple/10' : 'border-gray-200/90 hover:border-gray-300 bg-white') : 'relative flex flex-col rounded-2xl border-2 transition-all cursor-pointer select-none group overflow-hidden ' . ($tema_layout_admin === $keyTema ? 'border-slate-900 bg-slate-50/80 shadow-md ring-2 ring-slate-900/10' : 'border-slate-200/90 hover:border-slate-300 bg-white hover:bg-slate-50/50 shadow-2xs') }}"
                                    >
                                        <input 
                                            type="radio" 
                                            name="tema_layout_admin" 
                                            value="{{ $keyTema }}" 
                                            wire:model.live="tema_layout_admin" 
                                            class="sr-only"
                                        >

                                        <!-- Miniatur Pratinjau Layout -->
                                        <div class="p-3 pb-0">
                                            <div class="rounded-xl border border-slate-200/80 bg-white overflow-hidden">
                                                @if(($optTema['preview'] ?? 'basic') === 'hostinger')
                                                    <div class="h-28 p-1 flex flex-col" style="background-color: #141028;">
                                                        <div class="h-2.5 shrink-0 flex items-center gap-1 px-1">
                                                            <span class="h-1.5 w-1.5 rounded-full bg-white/70"></span>
                                                            <span class="h-1.5 w-6 rounded-full bg-[#3E2D84]"></span>
                                                        </div>
                                                        <div class="flex flex-1 min-h-0 rounded-md overflow-hidden" style="background-color: #F8F9FB;">
                                                            <div class="w-14 shrink-0 p-1.5 flex flex-col gap-1 border-r border-slate-200/80" style="background-color: #F2F3F6;">
                                                                <span class="h-2 rounded bg-white border border-slate-200/80 shadow-2xs"></span>
                                                                <span class="h-1.5 w-3/4 rounded bg-slate-300/80"></span>
                                                                <span class="h-1.5 w-full rounded bg-slate-300/80"></span>
                                                                <span class="h-1.5 w-2/3 rounded bg-slate-300/80"></span>
                                                            </div>
                                                            <div class="flex-1 p-2 flex flex-col gap-1.5">
                                                                <span class="h-2 w-1/3 rounded bg-slate-300"></span>
                                                                <div class="grid grid-cols-2 gap-1.5">
                                                                    <span class="h-6 rounded border border-slate-200/80 bg-white shadow-2xs"></span>
                                                                    <span class="h-6 rounded border border-slate-200/80 bg-white shadow-2xs"></span>
                                                                </div>
                                                                <span class="h-6 w-full rounded border border-slate-200/80 bg-white shadow-2xs"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="flex h-28">
                                                        <div class="w-16 shrink-0 p-2 flex flex-col gap-1.5" style="background: linear-gradient(to bottom, #0F142E, #151D44, #0A0D20);">
                                                            <span class="h-2 w-2 rounded bg-white/70"></span>
                                                            <span class="h-1.5 w-full rounded bg-white/20"></span>
                                                            <span class="h-1.5 w-full rounded" style="background-color: var(--cms-primary);"></span>
                                                            <span class="h-1.5 w-3/4 rounded bg-white/15"></span>
                                                            <span class="h-1.5 w-full rounded bg-white/15"></span>
                                                            <span class="mt-auto h-1.5 w-full rounded bg-white/20"></span>
                                                        </div>
                                                        <div class="flex-1 p-2 flex flex-col gap-1.5">
                                                            <div class="flex items-center justify-between">
                                                                <span class="h-2 w-1/3 rounded bg-slate-300"></span>
                                                                <span class="h-2 w-2 rounded-full bg-slate-200"></span>
                                                            </div>
                                                            <span class="h-5 w-full rounded-md border border-slate-200/80 bg-slate-50"></span>
                                                            <div class="grid grid-cols-3 gap-1.5">
                                                                <span class="h-6 rounded border border-slate-200/80 bg-slate-50"></span>
                                                                <span class="h-6 rounded border border-slate-200/80 bg-slate-50"></span>
                                                                <span class="h-6 rounded border border-slate-200/80 bg-slate-50"></span>
                                                            </div>
                                                            <span class="h-2 w-2/3 rounded bg-slate-200"></span>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Informasi Tema -->
                                        <div class="p-4 space-y-2">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="{{ $hp ? 'text-[12.5px] font-semibold text-hpanel-text tracking-tight' : 'text-xs font-black text-slate-800 tracking-tight group-hover:text-slate-950' }}">
                                                            {{ $optTema['label'] }}
                                                        </span>
                                                        @if(!empty($optTema['versi']))
                                                            <span class="{{ $hp ? 'px-1.5 py-0.5 rounded-md text-[9px] font-semibold uppercase tracking-wider border border-gray-200 bg-gray-50 text-gray-500' : 'px-1.5 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider border border-slate-200 bg-slate-50 text-slate-500' }}">
                                                                {{ $optTema['versi'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="{{ $hp ? 'text-[11.5px] text-gray-500 mt-1 leading-relaxed' : 'text-[11px] text-slate-500 mt-1 leading-relaxed' }}">
                                                        {{ $optTema['desc'] }}
                                                    </p>
                                                </div>

                                                <div class="{{ $hp ? 'w-5 h-5 rounded-full border-2 flex items-center justify-center transition-colors shrink-0 ' . ($tema_layout_admin === $keyTema ? 'border-hpanel-purple bg-hpanel-purple text-white' : 'border-gray-300 group-hover:border-gray-400') : 'w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all shrink-0 ' . ($tema_layout_admin === $keyTema ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 group-hover:border-slate-400') }}">
                                                    @if($tema_layout_admin === $keyTema)
                                                        <i data-lucide="check" class="w-3 h-3 text-white"></i>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            <p class="{{ $hp ? 'text-[11.5px] text-gray-500 flex items-center gap-1.5 mt-2' : 'text-[11px] text-slate-500 flex items-center gap-1.5 mt-2' }}">
                                <i data-lucide="info" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0' : 'w-3.5 h-3.5 text-slate-400 shrink-0' }}"></i>
                                <span>Tema layout berlaku global untuk seluruh pengguna panel admin. Pengaturan ini terpisah dari warna tema dan diterapkan saat halaman admin berikutnya dimuat.</span>
                            </p>
                        </div>
                    </x-form.card>
                    </div>
                    </div>
                @endif

                <!-- TAB: PENYIMPANAN S3 / MINIO DINAMIS -->
                @if($tabAktif === 'penyimpanan')
                    @php
                        $inputCls = $hp
                            ? 'w-full h-10 px-3.5 bg-white hover:border-gray-300 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text placeholder:text-gray-400 border border-gray-200/90 rounded-xl text-[13.5px] font-medium transition-all'
                            : 'w-full h-10 px-3.5 bg-white hover:border-gray-300 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/10 focus:outline-none text-gray-900 font-medium placeholder:font-normal placeholder:text-gray-400 border border-gray-200 rounded-xl text-[13.5px] transition-all';
                        $selectCls = $hp
                            ? 'w-full h-10 px-3 bg-white hover:border-gray-300 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text border border-gray-200/90 rounded-xl text-[13.5px] cursor-pointer transition-all'
                            : 'w-full h-10 px-3 bg-white hover:border-gray-300 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/10 focus:outline-none text-gray-900 font-medium border border-gray-200 rounded-xl text-[13.5px] cursor-pointer transition-all';
                        $btnUjiCls = $hp
                            ? 'inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border border-hpanel-purple/30 bg-hpanel-purpleLight hover:bg-hpanel-purple/15 text-hpanel-purple text-[12px] font-semibold transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed'
                            : 'inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';
                        $inputIkonCls = $inputCls . ' pl-10';
                        $btnHapusCls = $hp
                            ? 'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-[12px] font-medium text-hpanel-red hover:bg-white transition-colors cursor-pointer disabled:opacity-50'
                            : 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:text-rose-700 hover:bg-white transition-all cursor-pointer disabled:opacity-50';
                        $aktifS3 = \App\Support\PenyimpananSitus::adalahS3($storage_disk_aktif);
                        $labelDiskAktif = $daftarDiskStorage[$storage_disk_aktif] ?? ucfirst($storage_disk_aktif);
                        $descDiskAktif = $opsiLabelDisk[$storage_disk_aktif]['desc'] ?? '';
                    @endphp

                    <div x-data="{ sub: 'disk' }" class="space-y-5">
                        <x-form.subtab :items="$subNav['penyimpanan']" />

                    <div class="space-y-6">
                        <div x-show="sub === 'disk' || cari !== ''" x-cloak class="space-y-6">

                        @if($storage_uji_message !== '')
                            <div class="{{ $hp
                                ? 'p-3.5 rounded-xl bg-white border text-[13px] font-medium flex items-center justify-between gap-3 shadow-[0_1px_2px_rgba(0,0,0,0.02)] ' . ($storage_uji_status === 'success' ? 'border-hpanel-green/30 text-hpanel-text' : 'border-hpanel-red/30 text-hpanel-text')
                                : 'p-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-xs ' . ($storage_uji_status === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-rose-50 border border-rose-200 text-rose-800') }}">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="{{ $hp
                                        ? 'w-7 h-7 rounded-lg flex items-center justify-center shrink-0 ' . ($storage_uji_status === 'success' ? 'bg-hpanel-green/10 text-hpanel-green' : 'bg-hpanel-red/10 text-hpanel-red')
                                        : 'w-7 h-7 rounded-lg flex items-center justify-center shrink-0 text-white ' . ($storage_uji_status === 'success' ? 'bg-emerald-600' : 'bg-rose-500') }}">
                                        <i data-lucide="{{ $storage_uji_status === 'success' ? 'check-circle-2' : 'alert-triangle' }}" class="w-4 h-4"></i>
                                    </div>
                                    <span class="leading-relaxed break-words">{{ $storage_uji_message }}</span>
                                </div>
                                <button type="button" wire:click="$set('storage_uji_message', '')" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer shrink-0' : 'opacity-70 hover:opacity-100 p-1.5 rounded-lg transition-opacity cursor-pointer shrink-0' }}">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        @endif

                        <x-form.card
                            title="Profil Disk Penyimpanan"
                            subtitle="Determinan disk mana yang dipakai seluruh upload portal tanpa menyentuh .env."
                            icon="hard-drive"
                        >
                            <x-form.field
                                label="Disk Penyimpanan Aktif"
                                name="storage_disk_aktif"
                                :required="true"
                                :hint="$descDiskAktif"
                            >
                                <select
                                    id="storage_disk_aktif"
                                    name="storage_disk_aktif"
                                    wire:model="storage_disk_aktif"
                                    class="{{ $selectCls }}"
                                >
                                    @foreach($daftarDiskStorage as $keyDisk => $labelDisk)
                                        <option value="{{ $keyDisk }}">{{ $labelDisk }} ({{ $keyDisk }})</option>
                                    @endforeach
                                </select>
                            </x-form.field>

                            <div class="{{ $hp ? 'grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1' : 'grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1' }}">
                                <div class="{{ $hp ? 'px-3 py-2.5 rounded-xl bg-gray-50 border border-gray-100' : 'px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70' }}">
                                    <p class="{{ $hp ? 'text-[10px] font-medium uppercase tracking-wider text-gray-400' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400' }}">Driver</p>
                                    <code class="{{ $hp ? 'text-[12px] font-mono text-hpanel-text' : 'text-[11.5px] font-mono font-bold text-slate-700' }}">{{ $nilaiAktifDisk['driver'] ?: '-' }}</code>
                                </div>
                                <div class="{{ $hp ? 'px-3 py-2.5 rounded-xl bg-gray-50 border border-gray-100' : 'px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70' }}">
                                    <p class="{{ $hp ? 'text-[10px] font-medium uppercase tracking-wider text-gray-400' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400' }}">Bucket aktif</p>
                                    <code class="{{ $hp ? 'text-[12px] font-mono text-hpanel-text break-all' : 'text-[11.5px] font-mono font-bold text-slate-700 break-all' }}">{{ $nilaiAktifDisk['bucket'] ?: 'tidak memakai bucket' }}</code>
                                </div>
                                <div class="{{ $hp ? 'px-3 py-2.5 rounded-xl bg-gray-50 border border-gray-100' : 'px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70' }}">
                                    <p class="{{ $hp ? 'text-[10px] font-medium uppercase tracking-wider text-gray-400' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400' }}">Privasi objek</p>
                                    <code class="{{ $hp ? 'text-[12px] font-mono text-hpanel-text' : 'text-[11.5px] font-mono font-bold text-slate-700' }}">{{ $nilaiAktifDisk['visibility'] }}</code>
                                </div>
                            </div>

                            @if(!$aktifS3)
                                <p class="{{ $hp ? 'text-[11.5px] text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2.5 flex items-start gap-2' : 'text-[11px] text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2.5 flex items-start gap-2 font-semibold' }}">
                                    <i data-lucide="info" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                                    <span>Disk <code class="font-mono">{{ $storage_disk_aktif }}</code> adalah disk lokal, sehingga kredensial S3 di bawah tidak dipakai. Berkas disimpan di folder <code class="font-mono">storage/app</code> server.</span>
                                </p>
                            @endif
                        </x-form.card>
                        </div>

                        @if($aktifS3)
                        <div x-show="sub === 'kredensial' || cari !== ''" x-cloak class="space-y-6">
                            <x-form.card
                                title="Kredensial S3-Compatible"
                                subtitle="MinIO, Wasabi, Cloudflare R2, IONOS, atau Supabase Storage."
                                icon="key-round"
                            >
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="{{ $hp ? 'text-[12px] font-medium text-gray-500' : 'text-[11px] font-bold uppercase tracking-wider text-slate-500' }}">
                                            Status Access Key ID
                                        </span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if($storage_key_tersimpan)
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                                    <span>{{ $storage_key_topeng ?: 'Access key tersedia' }}</span>
                                                </span>
                                                <button type="button" wire:click="hapusKredensial('storage_key')" class="{{ $btnHapusCls }}">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    <span>Hapus key</span>
                                                </button>
                                            @else
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                                    <span>Access key belum diisi (ikuti .env)</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="{{ $hp ? 'text-[12px] font-medium text-gray-500' : 'text-[11px] font-bold uppercase tracking-wider text-slate-500' }}">
                                            Status Secret Key
                                        </span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if($storage_secret_tersimpan)
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                                    <span>Secret key tersedia</span>
                                                </span>
                                                <button type="button" wire:click="hapusKredensial('storage_secret')" class="{{ $btnHapusCls }}">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    <span>Hapus secret</span>
                                                </button>
                                            @else
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                                    <span>Secret key belum diisi</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <x-form.field
                                        label="Endpoint / API Base URL"
                                        name="storage_endpoint"
                                        icon="globe"
                                        hint="URL API S3 (tempat request PutObject/GetObject dikirim). Kosong = ikuti .env."
                                    >
                                        <input type="text" id="storage_endpoint" name="storage_endpoint" wire:model="storage_endpoint" autocomplete="off" spellcheck="false"
                                            placeholder="{{ $nilaiAktifDisk['endpoint'] ?: 'https://endpoint-provider-s3' }}" class="{{ $inputIkonCls }}">
                                    </x-form.field>

                                    <x-form.field
                                        label="Public Base URL"
                                        name="storage_url"
                                        icon="link"
                                        hint="Base URL untuk akses langsung/CDN. Kosong = ikuti .env."
                                    >
                                        <input type="text" id="storage_url" name="storage_url" wire:model="storage_url" autocomplete="off" spellcheck="false"
                                            placeholder="{{ $nilaiAktifDisk['url'] ?: 'https://cdn.domain-anda.id' }}" class="{{ $inputIkonCls }}">
                                    </x-form.field>

                                    <x-form.field
                                        label="Nama Bucket"
                                        name="storage_bucket"
                                        icon="database"
                                        hint="Bucket tujuan berkas. Kosong = ikuti .env."
                                    >
                                        <input type="text" id="storage_bucket" name="storage_bucket" wire:model="storage_bucket" autocomplete="off" spellcheck="false"
                                            placeholder="{{ $nilaiAktifDisk['bucket'] ?: 'nama-bucket' }}" class="{{ $inputIkonCls }}">
                                    </x-form.field>

                                    <x-form.field
                                        label="Region"
                                        name="storage_region"
                                        icon="map-pin"
                                        hint="MinIO umumnya menerima us-east-1. Kosong = ikuti .env."
                                    >
                                        <input type="text" id="storage_region" name="storage_region" wire:model="storage_region" autocomplete="off" spellcheck="false"
                                            placeholder="{{ $nilaiAktifDisk['region'] ?: 'us-east-1' }}" class="{{ $inputIkonCls }}">
                                    </x-form.field>

                                    <x-form.field
                                        label="Access Key ID"
                                        name="storage_key"
                                        icon="user-key"
                                        hint="Nilai tersimpan tidak ditampilkan lagi. Kosong = pertahankan yang ada; tempel nilai baru untuk menimpa, atau gunakan “Hapus key” untuk kembali mengikuti .env."
                                    >
                                        <input type="password" id="storage_key" name="storage_key" wire:model="storage_key" autocomplete="new-password" spellcheck="false"
                                            placeholder="{{ $storage_key_topeng ?: 'Access key provider' }}" class="{{ $inputIkonCls }}">
                                    </x-form.field>

                                    <x-form.field
                                        label="Secret Access Key"
                                        name="storage_secret"
                                        icon="lock"
                                        hint="Kosong saat menyimpan untuk mempertahankan secret yang sudah ada."
                                    >
                                        <input type="password" id="storage_secret" name="storage_secret" wire:model="storage_secret" autocomplete="new-password" spellcheck="false"
                                            placeholder="{{ $storage_secret_tersimpan ? 'Tersimpan — kosongkan untuk mempertahankan' : 'Tempel secret access key...' }}" class="{{ $inputIkonCls }}">
                                    </x-form.field>

                                    <x-form.field
                                        label="Path-Style Endpoint"
                                        name="storage_path_style"
                                        hint="Aktif untuk MinIO self-hosted; nonaktif untuk AWS S3. Pilih “Ikuti .env” bila ragu."
                                    >
                                        <select id="storage_path_style" name="storage_path_style" wire:model="storage_path_style" class="{{ $selectCls }}">
                                            <option value="">Ikuti .env (kini: {{ $nilaiAktifDisk['path_style'] ? 'aktif' : 'nonaktif' }})</option>
                                            <option value="1">Aktif — path-style</option>
                                            <option value="0">Nonaktif — virtual-hosted style</option>
                                        </select>
                                    </x-form.field>

                                    <x-form.field
                                        label="Privasi Objek Baru"
                                        name="storage_visibility"
                                        hint="private = berkas hanya lewat signed URL; public = URL langsung."
                                    >
                                        <select id="storage_visibility" name="storage_visibility" wire:model="storage_visibility" class="{{ $selectCls }}">
                                            <option value="">Ikuti .env (kini: {{ $nilaiAktifDisk['visibility'] }})</option>
                                            <option value="private">Private (signed URL)</option>
                                            <option value="public">Public (URL langsung)</option>
                                        </select>
                                    </x-form.field>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="{{ $hp ? 'text-[11px] font-medium text-gray-400' : 'text-[10px] font-bold uppercase tracking-wider text-slate-400' }}">Target uji koneksi</p>
                                        <code class="{{ $hp ? 'inline-block mt-0.5 px-2 py-0.5 rounded-md bg-gray-50 border border-gray-200 text-[11.5px] font-mono text-hpanel-text break-all' : 'inline-block mt-0.5 px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200 text-[11.5px] font-mono font-semibold text-slate-700 break-all' }}">{{ $labelDiskAktif }} → {{ $nilaiAktifDisk['endpoint'] ?: 'tanpa endpoint' }}</code>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="ujiKoneksiStorage"
                                        wire:loading.attr="disabled"
                                        wire:target="ujiKoneksiStorage"
                                        class="{{ $btnUjiCls }}"
                                        title="Tulis, baca, dan hapus objek uji kecil memakai nilai pada form ini"
                                    >
                                        <i data-lucide="plug-zap" class="w-3.5 h-3.5" wire:loading.remove wire:target="ujiKoneksiStorage"></i>
                                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="ujiKoneksiStorage"></i>
                                        <span wire:loading.remove wire:target="ujiKoneksiStorage">Uji Koneksi</span>
                                        <span wire:loading wire:target="ujiKoneksiStorage">Menguji...</span>
                                    </button>
                                </div>

                                <p class="{{ $hp ? 'text-[11.5px] text-gray-500 flex items-start gap-1.5 pt-1 border-t border-gray-100' : 'text-[11px] text-slate-500 flex items-start gap-1.5 pt-1 border-t border-slate-100' }}">
                                    <i data-lucide="info" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0 mt-0.5' : 'w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5' }}"></i>
                                    <span>Uji koneksi memakai nilai yang sedang diketik tanpa menyimpannya. Berkas lama tetap terbaca selama bucket lamanya masih bisa diakses; ganti disk hanya mengubah upload berikutnya.</span>
                                </p>
                            </x-form.card>
                        </div>
                        @endif

                    </div>
                    </div>
                @endif

                <!-- TAB 6: WHATSAPP GATEWAY & QR CODE (EVOLUTION API) -->
                @if($tabAktif === 'whatsapp')
                    {{-- Sub-tab whatsapp: [konek] status + QR + aksi sesi,
                         [api] parameter Evolution, webhook, dan uji kirim. --}}
                    <div x-data="{ sub: 'konek' }" class="space-y-5">
                        <x-form.subtab :items="$subNav['whatsapp']" />

                    <div class="space-y-6">
                        <div x-show="sub === 'konek' || cari !== ''" x-cloak class="space-y-6">

                        <!-- STATUS TOAST BANNER -->
                        @if(session()->has('wa_test_success'))
                            <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2' }}">
                                <div class="flex items-center gap-3">
                                    <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs' }}">
                                        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                    </div>
                                    <span>{{ session('wa_test_success') }}</span>
                                </div>
                                <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-emerald-600 hover:text-emerald-900 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        @endif

                        @if(session()->has('wa_test_error'))
                            <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-800 text-xs sm:text-sm font-semibold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2' }}">
                                <div class="flex items-center gap-3">
                                    <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-red/10 text-hpanel-red flex items-center justify-center shrink-0' : 'w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-xs' }}">
                                        <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                                    </div>
                                    <span>{{ session('wa_test_error') }}</span>
                                </div>
                                <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-red p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-rose-600 hover:text-rose-900 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        @endif

                        <!-- MAIN QR & PAIRING HERO CARD -->
                        <div class="{{ $hp ? 'relative overflow-hidden bg-white rounded-2xl border border-gray-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.02)] p-5 sm:p-6 space-y-5' : 'relative overflow-hidden bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6' }}">
                            <!-- Background Subtle Watermark -->
                            <div class="absolute -right-10 -bottom-10 opacity-5 pointer-events-none">
                                <i data-lucide="message-square" class="w-64 h-64 text-[#25D366]"></i>
                            </div>

                            <!-- Top Bar Status -->
                            <div class="{{ $hp ? 'flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-gray-100' : 'flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100' }}">
                                <div class="flex items-center gap-4">
                                    <div class="{{ $hp ? 'w-12 h-12 rounded-xl bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-14 h-14 rounded-2xl bg-gradient-to-tr from-[#25D366]/20 via-[#25D366]/10 to-emerald-100 text-[#128C7E] flex items-center justify-center shrink-0 border border-[#25D366]/30 shadow-inner' }}">
                                        <i data-lucide="qr-code" class="{{ $hp ? 'w-6 h-6' : 'w-7 h-7' }}"></i>
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2.5">
                                            <h3 class="{{ $hp ? 'text-[15px] font-semibold text-hpanel-text tracking-tight' : 'text-base sm:text-lg font-black text-slate-800 tracking-tight' }}">WhatsApp Gateway Integrasi</h3>
                                            @if($wa_connection_state === 'open')
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs' }}">
                                                    <span class="relative flex h-2 w-2">
                                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $hp ? 'bg-hpanel-green/50' : 'bg-emerald-400' }} opacity-75"></span>
                                                        <span class="relative inline-flex rounded-full h-2 w-2 {{ $hp ? 'bg-hpanel-green' : 'bg-emerald-500' }}"></span>
                                                    </span>
                                                    Online Terhubung
                                                </span>
                                            @elseif($wa_connection_state === 'connecting')
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 shadow-2xs' }}">
                                                    <span class="relative flex h-2 w-2">
                                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                                                    </span>
                                                    Menunggu Scan QR
                                                </span>
                                            @elseif($wa_connection_state === 'close' || $wa_connection_state === 'disconnected')
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-hpanel-red/10 text-hpanel-red border border-hpanel-red/20' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs' }}">
                                                    <span class="w-2 h-2 rounded-full {{ $hp ? 'bg-hpanel-red' : 'bg-rose-500' }}"></span>
                                                    Offline / Belum Tertaut
                                                </span>
                                            @else
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-gray-50 text-gray-600 border border-gray-200' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200' }}">
                                                    <i data-lucide="help-circle" class="w-3.5 h-3.5"></i>
                                                    Status Belum Dicek
                                                </span>
                                            @endif
                                        </div>
                                        <p class="{{ $hp ? 'text-[12px] text-gray-500 mt-1' : 'text-xs text-slate-500 mt-1' }}">Core engine notifikasi portal menggunakan protokol Evolution API v2 (Baileys).</p>
                                    </div>
                                </div>

                                <div class="{{ $hp ? 'flex items-center gap-1 bg-gray-50 p-1 rounded-xl border border-gray-200/60' : 'flex items-center gap-2 bg-slate-100/80 p-1 rounded-2xl border border-slate-200/60 shadow-2xs' }}">
                                    <button 
                                        type="button" 
                                        wire:click="cekStatusWa" 
                                        wire:loading.attr="disabled"
                                        class="{{ $hp ? 'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-[12px] font-medium text-gray-600 hover:text-hpanel-text hover:bg-white transition-colors cursor-pointer disabled:opacity-50' : 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 hover:text-slate-900 hover:bg-white transition-all cursor-pointer disabled:opacity-50' }}"
                                        title="Sinkronisasi status sesi saat ini"
                                    >
                                        <i data-lucide="refresh-cw" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400' : 'w-3.5 h-3.5 text-slate-500' }}" wire:loading.class="animate-spin" wire:target="cekStatusWa"></i>
                                        <span>Cek Koneksi</span>
                                    </button>

                                    <button 
                                        type="button" 
                                        wire:click="restartInstanceWa" 
                                        wire:confirm="Restart session WhatsApp instance?"
                                        wire:loading.attr="disabled"
                                        class="{{ $hp ? 'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-[12px] font-medium text-gray-600 hover:text-amber-700 hover:bg-white transition-colors cursor-pointer disabled:opacity-50' : 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 hover:text-amber-800 hover:bg-white transition-all cursor-pointer disabled:opacity-50' }}"
                                        title="Restart container/session instance jika terjadi kendala"
                                    >
                                        <i data-lucide="rotate-ccw" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400' : 'w-3.5 h-3.5 text-slate-500 hover:text-amber-600' }}" wire:loading.class="animate-spin" wire:target="restartInstanceWa"></i>
                                        <span>Restart</span>
                                    </button>

                                    @if($wa_connection_state === 'open')
                                        <button 
                                            type="button" 
                                            wire:click="disconnectWa" 
                                            wire:confirm="Apakah Anda yakin ingin memutus koneksi WhatsApp ini?"
                                            wire:loading.attr="disabled"
                                            class="{{ $hp ? 'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-[12px] font-medium text-hpanel-red hover:bg-white transition-colors cursor-pointer disabled:opacity-50' : 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:text-rose-700 hover:bg-white transition-all cursor-pointer disabled:opacity-50' }}"
                                            title="Putuskan sesi WhatsApp saat ini"
                                        >
                                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                                            <span>Disconnect</span>
                                        </button>
                                    @endif

                                    <button 
                                        type="button" 
                                        wire:click="muatQrWa" 
                                        wire:loading.attr="disabled"
                                        class="{{ $hp ? 'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-[12px] font-semibold text-white bg-hpanel-purple hover:bg-hpanel-purpleHover transition-colors cursor-pointer disabled:opacity-50' : 'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-black text-white shadow-sm transition-all cursor-pointer disabled:opacity-50 active:scale-95' }}"
                                        @if(!$hp) style="background-color: var(--cms-primary);" @endif
                                    >
                                        <i data-lucide="qr-code" class="w-3.5 h-3.5" wire:loading.class="animate-spin" wire:target="muatQrWa"></i>
                                        <span>Muat QR Code</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Auto Poll Directive saat status connecting / qr aktif -->
                            @if($wa_connection_state === 'connecting' || $wa_qr_code)
                                <div wire:poll.4s="cekStatusOtomatis" class="hidden"></div>
                            @endif

                            <!-- INTERACTIVE SCANNER & INSTRUCTION WORKFLOW -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                                <!-- QR Display Box -->
                                <div class="{{ $hp ? 'lg:col-span-5 flex flex-col items-center justify-center p-6 bg-gray-50 rounded-2xl border border-gray-200 min-h-[340px]' : 'lg:col-span-5 flex flex-col items-center justify-center p-6 bg-gradient-to-b from-slate-50 to-slate-100/70 rounded-3xl border border-slate-200 shadow-inner min-h-[340px]' }}">
                                    <div wire:loading wire:target="muatQrWa, cekStatusWa, buatInstanceWa, disconnectWa, restartInstanceWa" class="text-center py-10">
                                        <div class="{{ $hp ? 'w-12 h-12 mx-auto rounded-xl bg-white border border-gray-200 flex items-center justify-center text-hpanel-purple mb-3' : 'w-12 h-12 mx-auto rounded-2xl bg-white border border-slate-200 shadow-sm flex items-center justify-center text-[#0049B8] mb-3' }}">
                                            <i data-lucide="loader-2" class="w-6 h-6 animate-spin"></i>
                                        </div>
                                        <p class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-bold text-slate-700' }}">Menghubungkan ke Evolution API...</p>
                                        <p class="{{ $hp ? 'text-[11px] text-gray-400 mt-1' : 'text-[11px] text-slate-400 mt-1' }}">Mengambil sesi koneksi & QR code...</p>
                                    </div>

                                    <div wire:loading.remove wire:target="muatQrWa, cekStatusWa, buatInstanceWa, disconnectWa, restartInstanceWa" class="text-center w-full flex flex-col items-center justify-center">
                                        @if($wa_connection_state === 'open')
                                            <div class="py-6 flex flex-col items-center text-center">
                                                <div class="{{ $hp ? 'w-20 h-20 rounded-2xl bg-hpanel-green/10 text-hpanel-green flex items-center justify-center mb-4' : 'w-20 h-20 rounded-3xl bg-gradient-to-tr from-emerald-500 to-teal-400 text-white flex items-center justify-center mb-4 shadow-lg shadow-emerald-500/25' }}">
                                                    <i data-lucide="check" class="w-10 h-10 stroke-[3]"></i>
                                                </div>
                                                <h4 class="{{ $hp ? 'text-[15px] font-semibold text-hpanel-text' : 'text-base font-black text-slate-800' }}">WhatsApp Berhasil Terhubung!</h4>
                                                <p class="{{ $hp ? 'text-[12px] text-gray-500 mt-1.5 max-w-[240px] leading-relaxed' : 'text-xs text-slate-500 mt-1.5 max-w-[240px] leading-relaxed' }}">
                                                    Instance <code class="{{ $hp ? 'px-1.5 py-0.5 rounded bg-white border border-gray-200 font-mono text-hpanel-green font-medium' : 'px-1.5 py-0.5 rounded bg-white border border-slate-200 font-mono text-emerald-700 font-bold' }}">{{ $evolution_instance_name }}</code> siap memproses antrean notifikasi.
                                                </p>
                                                <div class="{{ $hp ? 'mt-4 px-3 py-1.5 rounded-lg bg-white border border-hpanel-green/20 text-[11px] font-medium text-hpanel-green flex items-center gap-1.5' : 'mt-4 px-3 py-1.5 rounded-xl bg-white border border-emerald-200 text-[11px] font-bold text-emerald-700 flex items-center gap-1.5 shadow-2xs' }}">
                                                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                                                    <span>Sesi Baileys Terotentikasi</span>
                                                </div>
                                            </div>
                                        @elseif($wa_qr_code)
                                            <div class="flex flex-col items-center w-full">
                                                <div class="{{ $hp ? 'p-3 bg-white rounded-2xl border-2 border-hpanel-purple/20' : 'p-3 bg-white rounded-2xl border-2 border-[#0049B8]/20 shadow-md' }}">
                                                    <img 
                                                        src="{{ str_starts_with($wa_qr_code, 'data:image') ? $wa_qr_code : 'data:image/png;base64,' . $wa_qr_code }}" 
                                                        class="w-60 h-60 object-contain rounded-xl" 
                                                        alt="Scan QR WhatsApp"
                                                    />
                                                </div>

                                                <div class="{{ $hp ? 'mt-3.5 flex items-center gap-2 text-[11.5px] text-gray-600 bg-white px-3 py-1 rounded-md border border-gray-200' : 'mt-3.5 flex items-center gap-2 text-xs text-slate-600 bg-white px-3 py-1 rounded-full border border-slate-200 shadow-2xs' }}">
                                                    <span class="w-2 h-2 rounded-full {{ $hp ? 'bg-hpanel-green' : 'bg-emerald-500' }} animate-ping"></span>
                                                    <span class="{{ $hp ? 'font-medium' : 'font-bold' }}">QR Siap Dipindai (Auto-Detect)</span>
                                                </div>

                                                @if($wa_pairing_code)
                                                    <div class="{{ $hp ? 'mt-3 px-4 py-2 bg-hpanel-purpleLight border border-hpanel-purple/20 rounded-xl text-center' : 'mt-3 px-4 py-2 bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl text-center' }}">
                                                        <div class="{{ $hp ? 'text-[10px] font-medium text-hpanel-purple uppercase tracking-wider' : 'text-[10px] font-bold text-blue-600 uppercase tracking-wider' }}">Alternatif Pairing Code</div>
                                                        <div class="{{ $hp ? 'text-base font-semibold font-mono text-hpanel-purple tracking-widest mt-0.5' : 'text-base font-black font-mono text-[#0049B8] tracking-widest mt-0.5' }}">
                                                            {{ $wa_pairing_code }}
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <div class="py-6 flex flex-col items-center text-center">
                                                <div class="{{ $hp ? 'w-16 h-16 rounded-xl bg-white text-gray-400 flex items-center justify-center mb-3 border border-dashed border-gray-200' : 'w-16 h-16 rounded-2xl bg-white text-slate-400 flex items-center justify-center mb-3 border border-dashed border-slate-300 shadow-2xs' }}">
                                                    <i data-lucide="qr-code" class="w-8 h-8"></i>
                                                </div>
                                                <h4 class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-bold text-slate-700' }}">QR Code Belum Dimuat</h4>
                                                <p class="{{ $hp ? 'text-[11px] text-gray-400 mt-1 max-w-[220px]' : 'text-[11px] text-slate-400 mt-1 max-w-[220px]' }}">Klik tombol <strong>Muat QR Code</strong> di atas untuk memindai akun WhatsApp Anda.</p>
                                                
                                                <button 
                                                    type="button" 
                                                    wire:click="buatInstanceWa" 
                                                    class="{{ $hp ? 'mt-4 px-3 py-1.5 rounded-lg bg-white border border-gray-200 hover:border-hpanel-purple/50 text-[11px] font-medium text-hpanel-purple transition-colors cursor-pointer flex items-center gap-1.5' : 'mt-4 px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:border-[#0049B8] text-[11px] font-bold text-[#0049B8] hover:shadow-xs transition-all cursor-pointer flex items-center gap-1.5' }}"
                                                >
                                                    <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                                                    <span>Inisialisasi Instance Baru</span>
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Step-by-Step Instruction & Diagnostic Log -->
                                <div class="lg:col-span-7 flex flex-col justify-between space-y-4">
                                    <div class="space-y-4">
                                        <div class="{{ $hp ? 'flex items-center justify-between pb-2 border-b border-gray-100' : 'flex items-center justify-between pb-2 border-b border-slate-100' }}">
                                            <h4 class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text flex items-center gap-2' : 'text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2' }}">
                                                <i data-lucide="sparkles" class="{{ $hp ? 'w-4 h-4 text-hpanel-purple' : 'w-4 h-4 text-[#0049B8]' }}"></i>
                                                <span>Panduan Cepat Pairing WhatsApp</span>
                                            </h4>
                                            <span class="{{ $hp ? 'text-[10px] font-medium px-2 py-0.5 rounded-md bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                                Multi-Device Supported
                                            </span>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 flex items-start gap-3' : 'p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex items-start gap-3' }}">
                                                <div class="{{ $hp ? 'w-6 h-6 rounded-md bg-hpanel-purpleLight text-hpanel-purple font-semibold text-[11px] flex items-center justify-center shrink-0' : 'w-6 h-6 rounded-lg bg-[#0049B8]/10 text-[#0049B8] font-black text-xs flex items-center justify-center shrink-0' }}">1</div>
                                                <div class="{{ $hp ? 'text-[12px] leading-relaxed text-gray-600' : 'text-xs leading-relaxed text-slate-600' }}">
                                                    Buka aplikasi <strong>WhatsApp</strong> di smartphone Anda.
                                                </div>
                                            </div>
                                            <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 flex items-start gap-3' : 'p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex items-start gap-3' }}">
                                                <div class="{{ $hp ? 'w-6 h-6 rounded-md bg-hpanel-purpleLight text-hpanel-purple font-semibold text-[11px] flex items-center justify-center shrink-0' : 'w-6 h-6 rounded-lg bg-[#0049B8]/10 text-[#0049B8] font-black text-xs flex items-center justify-center shrink-0' }}">2</div>
                                                <div class="{{ $hp ? 'text-[12px] leading-relaxed text-gray-600' : 'text-xs leading-relaxed text-slate-600' }}">
                                                    Buka <strong>Menu Opsi (⋮)</strong> atau <strong>Pengaturan</strong>.
                                                </div>
                                            </div>
                                            <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 flex items-start gap-3' : 'p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex items-start gap-3' }}">
                                                <div class="{{ $hp ? 'w-6 h-6 rounded-md bg-hpanel-purpleLight text-hpanel-purple font-semibold text-[11px] flex items-center justify-center shrink-0' : 'w-6 h-6 rounded-lg bg-[#0049B8]/10 text-[#0049B8] font-black text-xs flex items-center justify-center shrink-0' }}">3</div>
                                                <div class="{{ $hp ? 'text-[12px] leading-relaxed text-gray-600' : 'text-xs leading-relaxed text-slate-600' }}">
                                                    Pilih <strong>Perangkat Tertaut (Linked Devices)</strong>.
                                                </div>
                                            </div>
                                            <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 flex items-start gap-3' : 'p-3.5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex items-start gap-3' }}">
                                                <div class="{{ $hp ? 'w-6 h-6 rounded-md bg-hpanel-purpleLight text-hpanel-purple font-semibold text-[11px] flex items-center justify-center shrink-0' : 'w-6 h-6 rounded-lg bg-[#0049B8]/10 text-[#0049B8] font-black text-xs flex items-center justify-center shrink-0' }}">4</div>
                                                <div class="{{ $hp ? 'text-[12px] leading-relaxed text-gray-600' : 'text-xs leading-relaxed text-slate-600' }}">
                                                    Arahkan kamera ke <strong>QR Code</strong> di sisi kiri.
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Feedback & Diagnostic Status Box -->
                                    <div class="{{ $hp ? 'p-4 rounded-xl bg-gray-50 border border-gray-100 space-y-2' : 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2' }}">
                                        <div class="{{ $hp ? 'flex items-center justify-between text-[11.5px]' : 'flex items-center justify-between text-xs' }}">
                                            <span class="{{ $hp ? 'font-medium text-hpanel-text flex items-center gap-1.5' : 'font-bold text-slate-700 flex items-center gap-1.5' }}">
                                                <i data-lucide="activity" class="{{ $hp ? 'w-3.5 h-3.5 text-hpanel-purple' : 'w-3.5 h-3.5 text-[#0049B8]' }}"></i>
                                                Diagnostik Server Evolution API
                                            </span>
                                            <span class="{{ $hp ? 'font-mono text-[10px] text-gray-400' : 'font-mono text-[10px] text-slate-400' }}">
                                                Instance: {{ $evolution_instance_name }}
                                            </span>
                                        </div>
                                        <p class="{{ $hp ? 'text-[12px] text-gray-600 leading-relaxed font-sans' : 'text-xs text-slate-600 leading-relaxed font-sans' }}">
                                            {{ $wa_status_message ?: 'Sistem siap melakukan sinkronisasi dengan instance WhatsApp.' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        </div>

                        <!-- 2-COLUMNS: CONFIG & TEST SENDER -->
                        <div x-show="sub === 'api' || cari !== ''" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                            
                            <!-- Left: Evolution API Config Card (7 cols) -->
                            <div class="lg:col-span-7 space-y-6">
                                <x-form.card 
                                    title="Parameter Server Evolution API" 
                                    subtitle="Konfigurasi URL dan kredensial API key untuk berkomunikasi dengan instance WhatsApp."
                                    icon="server"
                                >
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <x-form.field label="Evolution API Base URL" name="evolution_api_url" hint="Contoh: https://wa.domain.com atau http://localhost:8080" :required="true">
                                            <x-form.input 
                                                name="evolution_api_url" 
                                                wire:model.live.debounce.300ms="evolution_api_url" 
                                                placeholder="http://localhost:8080" 
                                                icon="link"
                                            />
                                        </x-form.field>

                                        <x-form.field label="Nama Instance WhatsApp" name="evolution_instance_name" hint="Nama sesi unik" :required="true">
                                            <x-form.input 
                                                name="evolution_instance_name" 
                                                wire:model.live.debounce.300ms="evolution_instance_name" 
                                                placeholder="kormi-notif" 
                                                icon="hash"
                                            />
                                        </x-form.field>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="{{ $hp ? 'text-[12px] font-medium text-gray-500' : 'text-[11px] font-bold uppercase tracking-wider text-slate-500' }}">
                                            Status API Key
                                        </span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if($evolution_key_tersimpan)
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                                    <span>{{ $evolution_key_topeng ?: 'API key tersedia' }}</span>
                                                </span>
                                                <button type="button" wire:click="hapusKredensial('evolution_api_key')" class="{{ $hp ? 'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-[12px] font-medium text-hpanel-red hover:bg-white transition-colors cursor-pointer disabled:opacity-50' : 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:text-rose-700 hover:bg-white transition-all cursor-pointer disabled:opacity-50' }}">
                                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                    <span>Hapus key</span>
                                                </button>
                                            @else
                                                <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                                    <span>API key belum diisi</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <x-form.field label="Global API Key (Apikey)" name="evolution_api_key" hint="Otorisasi header apikey dari Evolution API. Nilai tersimpan tidak ditampilkan lagi: kosong = pertahankan, tempel baru untuk menimpa." :required="true">
                                        <x-form.input
                                            name="evolution_api_key"
                                            type="password"
                                            wire:model.live.debounce.300ms="evolution_api_key"
                                            placeholder="{{ $evolution_key_topeng ?: 'Masukkan API Key Evolution Anda' }}"
                                            icon="key"
                                        />
                                    </x-form.field>

                                    <div class="pt-2 flex items-center justify-between border-t {{ $hp ? 'border-gray-100' : 'border-slate-100' }}">
                                        <span class="text-[11px] {{ $hp ? 'text-gray-400' : 'text-slate-400' }}">
                                            Tersimpan aman di tabel <code class="font-mono {{ $hp ? 'text-hpanel-text' : 'text-slate-600' }}">sys_pengaturan_situs</code>
                                        </span>
                                        <x-form.button 
                                            type="button" 
                                            variant="primary" 
                                            size="sm"
                                            icon="save" 
                                            loading-target="simpan"
                                            wire:click="simpan"
                                        >
                                            Simpan Parameter
                                        </x-form.button>
                                    </div>
                                </x-form.card>

                                <!-- Webhook Configuration Card -->
                                <x-form.card 
                                    title="Webhook & Callback Masuk" 
                                    subtitle="Terima status delivery laporan pesan dan pesan masuk WhatsApp secara real-time."
                                    icon="webhook"
                                >
                                    <div class="space-y-4">
                                        <x-form.field label="Endpoint URL Webhook Portal" name="evolution_webhook_url" hint="URL yang akan dipanggil oleh Evolution API saat ada event WhatsApp. Token di URL disamarkan (8 karakter awal + ****); gunakan tombol Tampilkan & Salin bila perlu URL lengkap.">
                                            <div class="flex items-start gap-2">
                                                <div class="flex-1 min-w-0">
                                                    <x-form.input 
                                                        name="evolution_webhook_url" 
                                                        wire:model="evolution_webhook_url" 
                                                        placeholder="{{ url('/api/webhook/whatsapp') }}" 
                                                        icon="link"
                                                    />
                                                </div>
                                                <button 
                                                    type="button" 
                                                    wire:click="salinWebhook"
                                                    wire:loading.attr="disabled"
                                                    wire:target="salinWebhook"
                                                    x-data
                                                    x-on:webhook-url-tersalin.window="if (navigator.clipboard) { navigator.clipboard.writeText($event.detail.url).catch(function () {}); }"
                                                    class="{{ $hp ? 'shrink-0 px-3 py-2 rounded-lg text-[12px] font-medium bg-white hover:bg-hpanel-purpleLight text-hpanel-purple border border-gray-200 hover:border-hpanel-purple/40 transition-colors flex items-center gap-1.5 cursor-pointer' : 'shrink-0 px-3 py-2 rounded-xl text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition-all flex items-center gap-1.5 cursor-pointer' }}"
                                                >
                                                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                                    <span>Tampilkan & Salin</span>
                                                </button>
                                            </div>
                                        </x-form.field>

                                        <div class="flex items-center justify-between pt-1">
                                            <span class="text-[11px] {{ $hp ? 'text-gray-500' : 'text-slate-500' }}">
                                                Event: <code class="px-1.5 py-0.5 rounded {{ $hp ? 'bg-gray-50 text-hpanel-text border border-gray-200' : 'bg-slate-100 text-slate-700' }} font-mono text-[10px]">MESSAGES_UPSERT, CONNECTION_UPDATE</code>
                                            </span>

                                            <button 
                                                type="button" 
                                                wire:click="sinkronkanWebhook"
                                                wire:loading.attr="disabled"
                                                class="{{ $hp ? 'px-3 py-1.5 rounded-lg text-[12px] font-medium bg-white hover:bg-hpanel-purpleLight text-hpanel-purple border border-gray-200 hover:border-hpanel-purple/40 transition-colors flex items-center gap-1.5 cursor-pointer' : 'px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition-all flex items-center gap-1.5 cursor-pointer' }}"
                                            >
                                                <i data-lucide="cloud-upload" class="w-3.5 h-3.5" wire:loading.class="animate-spin" wire:target="sinkronkanWebhook"></i>
                                                <span>Sinkronkan Webhook ke Server</span>
                                            </button>
                                        </div>
                                    </div>
                                </x-form.card>
                            </div>

                            <!-- Right: Test Broadcast Form (5 cols) -->
                            <div class="lg:col-span-5">
                                <x-form.card 
                                    title="Uji Kirim Pesan Notifikasi" 
                                    subtitle="Verifikasi bahwa WhatsApp gateway berhasil mengirim pesan secara langsung."
                                    icon="send"
                                >
                                    <div class="space-y-4">
                                        <!-- Preset Templates Selector -->
                                        <div>
                                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 mb-1.5' }}">Template Pesan Cepat:</label>
                                            <div class="grid grid-cols-2 gap-1.5">
                                                <button 
                                                    type="button" 
                                                    wire:click="gantiTemplate('otp')" 
                                                    class="{{ $hp ? 'px-2.5 py-1.5 rounded-lg text-[11px] font-medium border text-left transition-colors cursor-pointer ' . ($wa_selected_template === 'otp' ? 'bg-hpanel-purple text-white border-hpanel-purple' : 'bg-white hover:bg-hpanel-purpleLight text-gray-600 border-gray-200') : 'px-2.5 py-1.5 rounded-lg text-[11px] font-bold border text-left transition-all cursor-pointer ' . ($wa_selected_template === 'otp' ? 'bg-[#0049B8] text-white border-[#0049B8]' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200') }}"
                                                >
                                                    🔒 Kode OTP
                                                </button>
                                                <button 
                                                    type="button" 
                                                    wire:click="gantiTemplate('berita')" 
                                                    class="{{ $hp ? 'px-2.5 py-1.5 rounded-lg text-[11px] font-medium border text-left transition-colors cursor-pointer ' . ($wa_selected_template === 'berita' ? 'bg-hpanel-purple text-white border-hpanel-purple' : 'bg-white hover:bg-hpanel-purpleLight text-gray-600 border-gray-200') : 'px-2.5 py-1.5 rounded-lg text-[11px] font-bold border text-left transition-all cursor-pointer ' . ($wa_selected_template === 'berita' ? 'bg-[#0049B8] text-white border-[#0049B8]' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200') }}"
                                                >
                                                    📢 Warta Baru
                                                </button>
                                                <button 
                                                    type="button" 
                                                    wire:click="gantiTemplate('registrasi')" 
                                                    class="{{ $hp ? 'px-2.5 py-1.5 rounded-lg text-[11px] font-medium border text-left transition-colors cursor-pointer ' . ($wa_selected_template === 'registrasi' ? 'bg-hpanel-purple text-white border-hpanel-purple' : 'bg-white hover:bg-hpanel-purpleLight text-gray-600 border-gray-200') : 'px-2.5 py-1.5 rounded-lg text-[11px] font-bold border text-left transition-all cursor-pointer ' . ($wa_selected_template === 'registrasi' ? 'bg-[#0049B8] text-white border-[#0049B8]' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200') }}"
                                                >
                                                    👋 Registrasi
                                                </button>
                                                <button 
                                                    type="button" 
                                                    wire:click="gantiTemplate('custom')" 
                                                    class="{{ $hp ? 'px-2.5 py-1.5 rounded-lg text-[11px] font-medium border text-left transition-colors cursor-pointer ' . ($wa_selected_template === 'custom' ? 'bg-hpanel-purple text-white border-hpanel-purple' : 'bg-white hover:bg-hpanel-purpleLight text-gray-600 border-gray-200') : 'px-2.5 py-1.5 rounded-lg text-[11px] font-bold border text-left transition-all cursor-pointer ' . ($wa_selected_template === 'custom' ? 'bg-[#0049B8] text-white border-[#0049B8]' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200') }}"
                                                >
                                                    ✍️ Kustom
                                                </button>
                                            </div>
                                        </div>

                                        <x-form.field label="Nomor WhatsApp Tujuan" name="wa_test_nomor" hint="Contoh: 08123456789 atau 628123456789" :required="true">
                                            <x-form.input 
                                                name="wa_test_nomor" 
                                                wire:model="wa_test_nomor" 
                                                placeholder="081234567890" 
                                                icon="phone"
                                            />
                                        </x-form.field>

                                        <x-form.field label="Teks Pesan Notifikasi" name="wa_test_pesan" :required="true">
                                            <x-form.textarea 
                                                name="wa_test_pesan" 
                                                wire:model="wa_test_pesan" 
                                                rows="4"
                                                placeholder="Tulis pesan pengujian di sini..."
                                            />
                                        </x-form.field>

                                        <div class="pt-2">
                                            <button 
                                                type="button" 
                                                wire:click="kirimPesanTest"
                                                wire:loading.attr="disabled"
                                                class="w-full py-2.5 px-4 rounded-xl text-xs font-black bg-[#25D366] hover:bg-[#1EBE5D] active:bg-[#128C7E] text-white shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                                            >
                                                <i data-lucide="send" class="w-4 h-4" wire:loading.remove wire:target="kirimPesanTest"></i>
                                                <i data-lucide="loader-2" class="w-4 h-4 animate-spin" wire:loading wire:target="kirimPesanTest"></i>
                                                <span wire:loading.remove wire:target="kirimPesanTest">Kirim Pesan WhatsApp</span>
                                                <span wire:loading wire:target="kirimPesanTest">Sedang Mengirim...</span>
                                            </button>
                                        </div>
                                    </div>
                                </x-form.card>
                            </div>

                        </div>

                    </div>
                    </div>
                @endif

                <!-- TAB 7: INTEGRASI AI (OPENROUTER) -->
                @if($tabAktif === 'ai')
                    <div class="space-y-6">

                        @if($ai_uji_message !== '')
                            <div class="{{ $hp
                                ? 'p-3.5 rounded-xl bg-white border text-[13px] font-medium flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)] ' . ($ai_uji_status === 'success' ? 'border-hpanel-green/30 text-hpanel-text' : 'border-hpanel-red/30 text-hpanel-text')
                                : 'p-3.5 rounded-2xl text-xs sm:text-sm font-semibold flex items-center justify-between shadow-xs ' . ($ai_uji_status === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-rose-50 border border-rose-200 text-rose-800') }}">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="{{ $hp
                                        ? 'w-7 h-7 rounded-lg flex items-center justify-center shrink-0 ' . ($ai_uji_status === 'success' ? 'bg-hpanel-green/10 text-hpanel-green' : 'bg-hpanel-red/10 text-hpanel-red')
                                        : 'w-7 h-7 rounded-lg flex items-center justify-center shrink-0 text-white ' . ($ai_uji_status === 'success' ? 'bg-emerald-600' : 'bg-rose-500') }}">
                                        <i data-lucide="{{ $ai_uji_status === 'success' ? 'check-circle-2' : 'alert-triangle' }}" class="w-4 h-4"></i>
                                    </div>
                                    <span class="leading-relaxed">{{ $ai_uji_message }}</span>
                                </div>
                                <button type="button" wire:click="$set('ai_uji_message', '')" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer shrink-0' : 'opacity-70 hover:opacity-100 p-1.5 rounded-lg transition-opacity cursor-pointer shrink-0' }}">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        @endif

                        <x-form.card
                            title="OpenRouter & Model AI"
                            subtitle="Konfigurasi API key dan model yang dipakai fitur AI portal."
                            icon="sparkles"
                        >
                            <!-- Status API Key -->
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="{{ $hp ? 'text-[12px] font-medium text-gray-500' : 'text-[11px] font-bold uppercase tracking-wider text-slate-500' }}">
                                    Status Kredensial
                                </span>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($openrouter_key_tersimpan)
                                        <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                            <span>{{ $openrouter_key_topeng ?: 'API key tersimpan' }}</span>
                                        </span>
                                        <button type="button" wire:click="hapusKredensial('openrouter_api_key')" class="{{ $hp ? 'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-[12px] font-medium text-hpanel-red hover:bg-white transition-colors cursor-pointer disabled:opacity-50' : 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:text-rose-700 hover:bg-white transition-all cursor-pointer disabled:opacity-50' }}">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            <span>Hapus key</span>
                                        </button>
                                    @else
                                        <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200' }}">
                                            <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                            <span>API key belum diisi</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- API Key -->
                            <x-form.field
                                label="API Key OpenRouter"
                                name="openrouter_api_key"
                                hint="Nilai tersimpan hanya ditampilkan tersamar dan dipakai bersama fitur WhatsApp Bot. Kosongkan saat menyimpan untuk mempertahankan key yang sudah ada."
                            >
                                <input
                                    type="password"
                                    id="openrouter_api_key"
                                    name="openrouter_api_key"
                                    wire:model="openrouter_api_key"
                                    autocomplete="new-password"
                                    spellcheck="false"
                                    placeholder="{{ $openrouter_key_topeng ?: ($openrouter_key_tersimpan ? 'Tersimpan — kosongkan untuk mempertahankan' : 'Tempel API key OpenRouter di sini...') }}"
                                    class="{{ $hp ? 'w-full h-10 px-3.5 bg-white hover:border-gray-300 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text placeholder:text-gray-400 border border-gray-200/90 rounded-xl text-[13.5px] transition-all' : 'w-full h-10 px-3.5 bg-white hover:border-gray-300 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/10 focus:outline-none text-gray-900 font-medium placeholder:font-normal placeholder:text-gray-400 border border-gray-200 rounded-xl text-[13.5px] transition-all' }}"
                                >
                            </x-form.field>

                            <!-- Model Picker -->
                            <x-form.field
                                label="Model AI untuk Berita"
                                name="openrouter_model_berita"
                                :required="true"
                                hint="Model ini dipakai tombol 'Tulis Ulang AI' pada editor Berita."
                            >
                                <select
                                    id="openrouter_model_berita"
                                    name="openrouter_model_berita"
                                    wire:model="openrouter_model_berita"
                                    class="{{ $hp ? 'w-full h-10 px-3 bg-white hover:border-gray-300 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text border border-gray-200/90 rounded-xl text-[13.5px] cursor-pointer transition-all' : 'w-full h-10 px-3 bg-white hover:border-gray-300 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/10 focus:outline-none text-gray-900 font-medium border border-gray-200 rounded-xl text-[13.5px] cursor-pointer transition-all' }}"
                                >
                                    @foreach($daftarModelAi as $idModel => $labelModel)
                                        <option value="{{ $idModel }}">{{ $labelModel }}{{ $labelModel !== $idModel ? ' (' . $idModel . ')' : '' }}</option>
                                    @endforeach
                                </select>
                            </x-form.field>

                            <!-- Model Aktif + Aksi -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="{{ $hp ? 'text-[11px] font-medium text-gray-400' : 'text-[10px] font-bold uppercase tracking-wider text-slate-400' }}">Model aktif</p>
                                    <code class="{{ $hp ? 'inline-block mt-0.5 px-2 py-0.5 rounded-md bg-gray-50 border border-gray-200 text-[11.5px] font-mono text-hpanel-text truncate max-w-full' : 'inline-block mt-0.5 px-2 py-0.5 rounded-md bg-slate-50 border border-slate-200 text-[11.5px] font-mono font-semibold text-slate-700 truncate max-w-full' }}">{{ $openrouter_model_berita ?: 'Belum dipilih' }}</code>
                                </div>

                                <div class="flex items-center gap-2 flex-wrap">
                                    <button
                                        type="button"
                                        wire:click="muatDaftarModelAi"
                                        wire:loading.attr="disabled"
                                        wire:target="muatDaftarModelAi"
                                        class="{{ $hp ? 'inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-hpanel-text text-[12px] font-semibold transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed' : 'inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed' }}"
                                        title="Ambil daftar model terbaru langsung dari OpenRouter"
                                    >
                                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5" wire:loading.remove wire:target="muatDaftarModelAi"></i>
                                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="muatDaftarModelAi"></i>
                                        <span wire:loading.remove wire:target="muatDaftarModelAi">Muat Daftar Model</span>
                                        <span wire:loading wire:target="muatDaftarModelAi">Memuat...</span>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="ujiKoneksiAi"
                                        wire:loading.attr="disabled"
                                        wire:target="ujiKoneksiAi"
                                        class="{{ $hp ? 'inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border border-hpanel-purple/30 bg-hpanel-purpleLight hover:bg-hpanel-purple/15 text-hpanel-purple text-[12px] font-semibold transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed' : 'inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed' }}"
                                        title="Kirim pesan uji singkat memakai model aktif"
                                    >
                                        <i data-lucide="plug-zap" class="w-3.5 h-3.5" wire:loading.remove wire:target="ujiKoneksiAi"></i>
                                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="ujiKoneksiAi"></i>
                                        <span wire:loading.remove wire:target="ujiKoneksiAi">Uji Koneksi</span>
                                        <span wire:loading wire:target="ujiKoneksiAi">Menguji...</span>
                                    </button>
                                </div>
                            </div>

                            <p class="{{ $hp ? 'text-[11.5px] text-gray-500 flex items-start gap-1.5 pt-1 border-t border-gray-100' : 'text-[11px] text-slate-500 flex items-start gap-1.5 pt-1 border-t border-slate-100' }}">
                                <i data-lucide="info" class="{{ $hp ? 'w-3.5 h-3.5 text-gray-400 shrink-0 mt-0.5' : 'w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5' }}"></i>
                                <span>API key tersimpan di server dan dipakai bersama fitur WhatsApp Bot serta penulisan ulang naskah berita. Uji koneksi tidak menyimpan perubahan; klik "Simpan Semua Pengaturan" untuk menerapkan.</span>
                            </p>
                        </x-form.card>

                    </div>
                @endif

                <!-- TAB: RILIS & VERSI SISTEM -->
                @if($tabAktif === 'rilis')
                    <x-form.card
                        title="Informasi Rilis & Versi Sistem"
                        subtitle="Versi stack aplikasi yang terpasang saat ini, dibaca langsung dari runtime server."
                        icon="git-branch"
                    >
                        <div class="space-y-6">
                            @foreach($versiSistem as $kelompok)
                                <div class="space-y-3">
                                    <h4 class="{{ $hp ? 'text-[11px] font-semibold uppercase tracking-wider text-gray-500 flex items-center gap-2' : 'text-[11px] font-black uppercase tracking-wider text-slate-500 flex items-center gap-2' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $hp ? 'bg-hpanel-purple' : '' }}" @if(!$hp) style="background-color: var(--cms-primary);" @endif></span>
                                        {{ $kelompok['judul'] }}
                                    </h4>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @foreach($kelompok['items'] as $item)
                                            <div class="{{ $hp ? 'px-3.5 py-3 rounded-xl bg-gray-50 border border-gray-100 flex items-center justify-between gap-3' : 'px-3.5 py-3 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3' }}">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="{{ $hp ? 'w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center shrink-0 text-gray-500' : 'w-8 h-8 rounded-xl bg-white border border-slate-200/80 flex items-center justify-center shrink-0 text-slate-500' }}">
                                                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4"></i>
                                                    </span>
                                                    <span class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text truncate' : 'text-xs font-bold text-slate-800 truncate' }}">{{ $item['label'] }}</span>
                                                </div>
                                                @if($item['versi'])
                                                    <span class="{{ $hp ? 'px-2 py-1 rounded-md text-[11px] font-mono font-medium bg-white border border-gray-200 text-gray-600 shrink-0' : 'px-2 py-1 rounded-lg text-[11px] font-mono font-bold bg-white border border-slate-200/80 text-slate-700 shrink-0' }}">{{ $item['versi'] }}</span>
                                                @else
                                                    <span class="{{ $hp ? 'px-2 py-1 rounded-md text-[11px] font-medium bg-gray-100 border border-gray-200 text-gray-400 shrink-0' : 'px-2 py-1 rounded-lg text-[11px] font-bold bg-slate-100 border border-slate-200/60 text-slate-400 shrink-0' }}">Tidak terdeteksi</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="{{ $hp ? 'mt-6 pt-4 border-t border-gray-100 flex items-start gap-2.5 text-[11.5px] text-gray-500 leading-relaxed' : 'mt-6 pt-4 border-t border-slate-100 flex items-start gap-2.5 text-[11px] text-slate-500 leading-relaxed' }}">
                            <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 {{ $hp ? 'text-hpanel-purple' : '' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <p>Versi Node.js, NPM, dan Composer dibaca dari server melalui perintah CLI. Jika tidak tersedia pada server produksi, nilai akan ditampilkan sebagai "Tidak terdeteksi".</p>
                        </div>
                    </x-form.card>
                @endif

                @php
                    $kotak = $hp
                        ? 'p-4 rounded-xl bg-gray-50 border border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4'
                        : 'p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4';
                    $kotakJudul = $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-bold text-slate-800';
                    $kotakDesc = $hp ? 'text-[11.5px] text-gray-500 leading-relaxed max-w-xl' : 'text-[11px] text-slate-500 leading-relaxed max-w-xl';
                    $badgeOn = $hp
                        ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20'
                        : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-700';
                    $badgeOff = $hp
                        ? 'px-2 py-0.5 rounded-md text-[10px] font-medium bg-rose-50 text-hpanel-red border border-rose-100'
                        : 'px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-700';
                    $catatan = $hp
                        ? 'mt-4 pt-4 border-t border-gray-100 flex items-start gap-2.5 text-[11.5px] text-gray-500 leading-relaxed'
                        : 'mt-4 pt-4 border-t border-slate-100 flex items-start gap-2.5 text-[11px] text-slate-500 leading-relaxed';

                    $gerbangSeo = [
                        ['kunci' => 'seo_indexing', 'nilai' => $seo_indexing, 'ikon' => 'toggle-left',
                            'judul' => 'Izinkan Pengindeksan (Indexing)',
                            'desc' => 'Jika dimatikan, seluruh halaman diberi <meta robots="noindex, nofollow"> dan robots.txt menutup akses penuh (Disallow: /).'],
                        ['kunci' => 'seo_hreflang', 'nilai' => $seo_hreflang, 'ikon' => 'languages',
                            'judul' => 'Tag Hreflang Bahasa',
                            'desc' => 'Menambahkan baris hreflang id-ID dan x-default pada setiap halaman portal.'],
                        ['kunci' => 'seo_sitemap_aktif', 'nilai' => $seo_sitemap_aktif, 'ikon' => 'map',
                            'judul' => 'Sitemap XML',
                            'desc' => 'Jika dimatikan, /sitemap.xml mengembalikan 404 dan tidak didaftarkan pada robots.txt.'],
                        ['kunci' => 'seo_feed_aktif', 'nilai' => $seo_feed_aktif, 'ikon' => 'rss',
                            'judul' => 'RSS Feed',
                            'desc' => 'Jika dimatikan, /feed mengembalikan 404 dan tautan alternate RSS hilang dari head.'],
                        ['kunci' => 'seo_landing_meta_inject', 'nilai' => $seo_landing_meta_inject, 'ikon' => 'code',
                            'judul' => 'Injeksi Meta pada Landing HTML',
                            'desc' => 'Hanya untuk mode Halaman Depan = Landing kustom. Secara bawaan HTML landing dilayani apa adanya tanpa tambahan meta.'],
                    ];

                    $verifikasiSeo = \App\Support\SeoSitus::webmasterMeta();

                    $gerbangPwa = [
                        ['kunci' => 'pwa_ios_meta', 'nilai' => $pwa_ios_meta, 'ikon' => 'apple',
                            'judul' => 'Meta iOS Safari',
                            'desc' => 'Menambahkan apple-mobile-web-app-capable, status-bar-style, dan judul aplikasi di perangkat Apple.'],
                        ['kunci' => 'pwa_install_prompt', 'nilai' => $pwa_install_prompt, 'ikon' => 'download',
                            'judul' => 'Tombol "Pasang Aplikasi"',
                            'desc' => 'Menampilkan ajakan pasang non-intrusif ketika browser mendukung beforeinstallprompt.'],
                    ];

                    $ikonPwa = [
                        ['unggah' => $uploadPwaIcon192, 'properti' => 'uploadPwaIcon192', 'path' => $pwa_icon_192_path, 'varian' => 'size192', 'label' => 'Ikon 192px', 'judul' => 'Unggah Ikon 192x192', 'sub' => 'PNG/WebP, maksimal 1MB'],
                        ['unggah' => $uploadPwaIcon512, 'properti' => 'uploadPwaIcon512', 'path' => $pwa_icon_512_path, 'varian' => 'size512', 'label' => 'Ikon 512px', 'judul' => 'Unggah Ikon 512x512', 'sub' => 'PNG/WebP, maksimal 1MB'],
                        ['unggah' => $uploadPwaIconMaskable, 'properti' => 'uploadPwaIconMaskable', 'path' => $pwa_icon_maskable_path, 'varian' => 'maskable512', 'label' => 'Ikon Maskable', 'judul' => 'Unggah Ikon Maskable', 'sub' => 'PNG/WebP, maksimal 1MB'],
                    ];

                    $gerbangAnalytics = [
                        ['kunci' => 'analytics_ga4_send_page_view', 'nilai' => $analytics_ga4_send_page_view, 'ikon' => 'eye',
                            'judul' => 'Kirim page_view Otomatis',
                            'desc' => 'Bila dimatikan, page_view harus dikirim manual — berguna untuk halaman yang dihitung berbeda.'],
                        ['kunci' => 'analytics_anonymize_ip', 'nilai' => $analytics_anonymize_ip, 'ikon' => 'mask',
                            'judul' => 'Anonimkan IP',
                            'desc' => 'Google menyimpan alamat IP dalam bentuk terpotong sebelum diproses.'],
                        ['kunci' => 'analytics_respect_dnt', 'nilai' => $analytics_respect_dnt, 'ikon' => 'ban',
                            'judul' => 'Hormati Do Not Track',
                            'desc' => 'Pengunjung dengan navigator.doNotTrack aktif tidak akan memuat skrip sama sekali.'],
                        ['kunci' => 'analytics_consent_mode', 'nilai' => $analytics_consent_mode, 'ikon' => 'message-square-warning',
                            'judul' => 'Mode Konsensus',
                            'desc' => 'Menampilkan pita "Terima / Tolak" di portal; analitik hanya menyala setelah pengunjung menerima dan pilihannya disimpan di perangkat.'],
                    ];
                @endphp

                <!-- TAB: SEO & META -->
                @if($tabAktif === 'seo')
                    {{-- Sub-tab seo: [meta] judul/deskripsi bawaan + gambar sosial,
                         [verifikasi] meta pemilik situs, [gerbang] indeks/sitemap/feed. --}}
                    <div x-data="{ sub: 'meta' }" class="space-y-5">
                        <x-form.subtab :items="$subNav['seo']" />

                    <div x-show="sub === 'meta' || cari !== ''" x-cloak class="space-y-6">
                    <x-form.card
                        title="Judul & Deskripsi Bawaan"
                        subtitle="Nilai ini dipakai head portal ketika halaman tidak punya judul/deskripsi sendiri. Kosongkan untuk mengikuti bawaan sistem."
                        icon="search"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <x-form.field label="Judul Bawaan (Beranda)" name="seo_title_default" hint="Bawaan: nama situs — tagline.">
                                <x-form.input
                                    name="seo_title_default"
                                    wire:model.live.debounce.300ms="seo_title_default"
                                    :placeholder="\App\Support\SeoSitus::titleDefault()"
                                    icon="type"
                                />
                            </x-form.field>

                            <x-form.field label="Sufiks Judul Berita" name="seo_title_suffix" hint="Dipakai pola &quot;Judul Berita — Sufiks&quot; pada daftar & detail berita.">
                                <x-form.input
                                    name="seo_title_suffix"
                                    wire:model.live.debounce.300ms="seo_title_suffix"
                                    :placeholder="\App\Support\SeoSitus::namaSitus()"
                                    icon="hashtag"
                                />
                            </x-form.field>
                        </div>

                        <x-form.field label="Deskripsi Bawaan (Meta Description)" name="seo_description_default" hint="Prioritas: nilai SEO di atas &rarr; deskripsi profil organisasi &rarr; teks bawaan portal. Maksimal 320 karakter.">
                            <x-form.textarea
                                name="seo_description_default"
                                wire:model.live.debounce.300ms="seo_description_default"
                                :placeholder="\App\Support\SeoSitus::descriptionDefault()"
                                rows="3"
                            />
                        </x-form.field>

                        <div class="{{ $catatan }}">
                            <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <p>Nilai aktif saat ini — judul beranda: <span class="{{ $hp ? 'font-medium text-hpanel-text' : 'font-bold text-slate-700' }}">{{ \App\Support\SeoSitus::titleDefault() }}</span>; sufiks: <span class="{{ $hp ? 'font-medium text-hpanel-text' : 'font-bold text-slate-700' }}">{{ \App\Support\SeoSitus::titleSuffix() }}</span>.</p>
                        </div>
                    </x-form.card>

                    <x-form.card
                        title="Gambar Sosial & Penerbit"
                        subtitle="og:image / twitter:image cadangan, dimensi resminya, dan logo penerbit untuk schema.org NewsMediaOrganization."
                        icon="image"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-3">
                                <p class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text' : 'text-[11px] font-bold uppercase tracking-wider text-slate-500' }}">Gambar OG Default</p>
                                <x-form.image-upload
                                    :upload="$uploadSeoOgImage"
                                    :saved-path="$seo_og_image_path"
                                    :url-tersimpan="\App\Support\SeoSitus::ogImageUrl()"
                                    name="uploadSeoOgImage"
                                    input-id="uploadSeoOgImage"
                                    accept="image/png,image/jpeg,image/webp,.png,.jpg,.jpeg,.webp"
                                    empty-title="Unggah Gambar OG 1200x630"
                                    empty-subtitle="Format JPG, PNG, WEBP (Maksimal 3MB)"
                                    aspect-ratio="h-32 sm:h-36"
                                    object-fit="object-cover"
                                />
                            </div>
                            <div class="space-y-3">
                                <p class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text' : 'text-[11px] font-bold uppercase tracking-wider text-slate-500' }}">Logo Penerbit (JSON-LD)</p>
                                <x-form.image-upload
                                    :upload="$uploadSeoPublisherLogo"
                                    :saved-path="$seo_jsonld_publisher_logo"
                                    :url-tersimpan="\App\Support\SeoSitus::publisherLogoUrl()"
                                    name="uploadSeoPublisherLogo"
                                    input-id="uploadSeoPublisherLogo"
                                    accept="image/png,image/jpeg,image/webp,image/svg+xml,.png,.jpg,.jpeg,.webp,.svg"
                                    empty-title="Unggah Logo Penerbit"
                                    empty-subtitle="Format PNG, SVG, WEBP (Maksimal 2MB)"
                                    aspect-ratio="h-32 sm:h-36"
                                    object-fit="object-contain p-2"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 mt-5">
                            <x-form.field label="Lebar OG (px)" name="seo_og_image_width">
                                <x-form.input type="number" name="seo_og_image_width" wire:model.live.debounce.300ms="seo_og_image_width" placeholder="1200" />
                            </x-form.field>
                            <x-form.field label="Tinggi OG (px)" name="seo_og_image_height">
                                <x-form.input type="number" name="seo_og_image_height" wire:model.live.debounce.300ms="seo_og_image_height" placeholder="630" />
                            </x-form.field>
                            <x-form.field label="Twitter / X Handle" name="seo_twitter_handle" hint="Contoh: @jabaristimewa">
                                <x-form.input name="seo_twitter_handle" wire:model.live.debounce.300ms="seo_twitter_handle" placeholder="@username" />
                            </x-form.field>
                        </div>
                    </x-form.card>
                    </div>

                    <div x-show="sub === 'verifikasi' || cari !== ''" x-cloak class="space-y-6">
                    <x-form.card
                        title="Verifikasi Pemilik Situs"
                        subtitle="Salin persis nilai atribut content dari konsol masing-masing mesin cari. Meta hanya dirender bila terisi."
                        icon="shield-check"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <x-form.field label="Google Search Console" name="seo_webmaster_google">
                                <x-form.input name="seo_webmaster_google" wire:model.live.debounce.300ms="seo_webmaster_google" placeholder="google-site-verification" />
                            </x-form.field>
                            <x-form.field label="Bing Webmaster Tools" name="seo_webmaster_bing">
                                <x-form.input name="seo_webmaster_bing" wire:model.live.debounce.300ms="seo_webmaster_bing" placeholder="msvalidate.01" />
                            </x-form.field>
                            <x-form.field label="Yandex Webmaster" name="seo_webmaster_yandex">
                                <x-form.input name="seo_webmaster_yandex" wire:model.live.debounce.300ms="seo_webmaster_yandex" placeholder="yandex-verification" />
                            </x-form.field>
                        </div>

                        <x-form.field label="Nilai Robots Bawaan" name="seo_robots_default" hint="Bawaan sistem: index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
                            <x-form.input name="seo_robots_default" wire:model.live.debounce.300ms="seo_robots_default" :placeholder="\App\Support\SeoSitus::ROBOTS_BAWAAN" />
                        </x-form.field>

                        <div class="{{ $catatan }}">
                            <i data-lucide="key-round" class="w-4 h-4 shrink-0 mt-0.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <p>Status verifikasi terpasang:
                                @if($verifikasiSeo === [])
                                    belum ada — isi salah satu kolom di atas setelah verifikasi domain selesai.
                                @else
                                    {{ implode(', ', array_keys($verifikasiSeo)) }}.
                                @endif
                            </p>
                        </div>
                    </x-form.card>
                    </div>

                    <div x-show="sub === 'gerbang' || cari !== ''" x-cloak class="space-y-6">
                    <x-form.card
                        title="Gerbang Indeks, Sitemap & Feed"
                        subtitle="Kontrol teknis yang menentukan apa yang boleh dirayapi dan layanan mana yang dilayani."
                        icon="sliders-horizontal"
                    >
                        <div class="space-y-3.5">
                            @foreach($gerbangSeo as $gerbang)
                                <div class="{{ $kotak }}" wire:key="gerbang-seo-{{ $gerbang['kunci'] }}">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="{{ $gerbang['ikon'] }}" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : '' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                            <span class="{{ $kotakJudul }}">{{ $gerbang['judul'] }}</span>
                                            @if($gerbang['nilai'])
                                                <span class="{{ $badgeOn }}">Aktif</span>
                                            @else
                                                <span class="{{ $badgeOff }}">Nonaktif</span>
                                            @endif
                                        </div>
                                        <p class="{{ $kotakDesc }}">{!! $gerbang['desc'] !!}</p>
                                    </div>
                                    <div class="shrink-0">
                                        <x-form.checkbox
                                            type="toggle"
                                            id="{{ $gerbang['kunci'] }}"
                                            name="{{ $gerbang['kunci'] }}"
                                            wire:model.live="{{ $gerbang['kunci'] }}"
                                            color="blue"
                                        />
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="{{ $hp ? 'mt-5 pt-4 border-t border-gray-100' : 'mt-5 pt-4 border-t border-slate-100' }}">
                            <x-form.field label="Batas Entri Sitemap" name="seo_sitemap_maks" hint="Jumlah URL berita terbaru yang dimasukkan ke /sitemap.xml. Kosongkan untuk memakai bawaan 2000.">
                                <x-form.input type="number" name="seo_sitemap_maks" wire:model.live.debounce.300ms="seo_sitemap_maks" :placeholder="(string) \App\Support\SeoSitus::sitemapMaks()" />
                            </x-form.field>
                        </div>
                    </x-form.card>
                    </div>
                    </div>
                @endif

                <!-- TAB: PWA / APLIKASI -->
                @if($tabAktif === 'pwa')
                    {{-- Sub-tab pwa: [dasar] master toggle + identitas manifest,
                         [tampilan] warna & ikon aplikasi. --}}
                    <div x-data="{ sub: 'dasar' }" class="space-y-5">
                        <x-form.subtab :items="$subNav['pwa']" />

                    <div x-show="sub === 'dasar' || cari !== ''" x-cloak class="space-y-6">
                    <x-form.card
                        title="Progressive Web App"
                        subtitle="Master toggle seluruh fitur PWA. Manifest, service worker, halaman offline, dan prompt pasang dikerjakan pada tahap berikutnya."
                        icon="smartphone"
                    >
                        <div class="{{ $kotak }}">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="power" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : '' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                    <span class="{{ $kotakJudul }}">Aktifkan Dukungan PWA</span>
                                    @if($pwa_enabled)
                                        <span class="{{ $badgeOn }}">Aktif</span>
                                    @else
                                        <span class="{{ $badgeOff }}">Nonaktif (bawaan)</span>
                                    @endif
                                </div>
                                <p class="{{ $kotakDesc }}">Selama nonaktif, tidak ada manifest, service worker, tautan rel=manifest, maupun meta Apple yang dirender. Konfigurasi di bawah tetap tersimpan dan siap dipakai.</p>
                            </div>
                            <div class="shrink-0">
                                <x-form.checkbox type="toggle" id="pwa_enabled" name="pwa_enabled" wire:model.live="pwa_enabled" color="blue" />
                            </div>
                        </div>

                        <div class="{{ $catatan }}">
                            <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <p>Cache-buster ikon aktif: <span class="{{ $hp ? 'font-medium text-hpanel-text' : 'font-bold text-slate-700' }}">?v={{ \App\Support\SeoSitus::versiIkon() }}</span>. Versi service worker (<span class="font-mono">pwa_cache_version</span>) naik otomatis setiap kali pengaturan branding/SEO/PWA/analytics benar-benar berubah.</p>
                        </div>
                    </x-form.card>

                    <x-form.card
                        title="Identitas Aplikasi"
                        subtitle="Dipakai sebagai name, short_name, description, start_url, display, dan halaman offline pada manifest."
                        icon="app-window"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <x-form.field label="Nama Aplikasi" name="pwa_name" hint="Bawaan: nama situs.">
                                <x-form.input name="pwa_name" wire:model.live.debounce.300ms="pwa_name" :placeholder="\App\Support\SeoSitus::namaSitus()" />
                            </x-form.field>
                            <x-form.field label="Nama Singkat (Launcher)" name="pwa_short_name" hint="Maksimal 12 karakter agar tidak terpotong di layar utama.">
                                <x-form.input name="pwa_short_name" wire:model.live.debounce.300ms="pwa_short_name" :placeholder="(string) \Illuminate\Support\Str::limit(\App\Support\SeoSitus::namaSitus(), 12, '')" />
                            </x-form.field>
                        </div>

                        <x-form.field label="Deskripsi Aplikasi" name="pwa_description" hint="Bawaan: deskripsi SEO default.">
                            <x-form.textarea name="pwa_description" wire:model.live.debounce.300ms="pwa_description" :placeholder="\App\Support\SeoSitus::descriptionDefault()" rows="2" />
                        </x-form.field>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <x-form.field label="URL Awal (path relatif)" name="pwa_start_url" hint="Contoh: /">
                                <x-form.input name="pwa_start_url" wire:model.live.debounce.300ms="pwa_start_url" placeholder="/" />
                            </x-form.field>
                            <x-form.field label="Halaman Offline (path relatif)" name="pwa_offline_page" hint="Contoh: /offline">
                                <x-form.input name="pwa_offline_page" wire:model.live.debounce.300ms="pwa_offline_page" placeholder="/offline" />
                            </x-form.field>
                            <x-form.field label="Mode Tampilan" name="pwa_display">
                                <x-form.select name="pwa_display" wire:model.live="pwa_display">
                                    @foreach($opsiPwaDisplay as $nilai => $label)
                                        <option value="{{ $nilai }}">{{ $label }}</option>
                                    @endforeach
                                </x-form.select>
                            </x-form.field>
                        </div>
                    </x-form.card>
                    </div>

                    <div x-show="sub === 'tampilan' || cari !== ''" x-cloak class="space-y-6">
                    <x-form.card
                        title="Warna & Tampilan"
                        subtitle="theme-color dan background_color manifest. Warna tema juga dipakai baris meta theme-color dan pita konsensus analitik."
                        icon="palette"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <x-form.field label="Warna Tema" name="pwa_theme_color" hint="Format heksadesimal, contoh: #13522D">
                                <div class="flex items-center gap-2">
                                    <input type="color" value="{{ \App\Support\SeoSitus::themeColor() }}" class="h-10 w-12 shrink-0 rounded-xl border cursor-pointer"
                                           onchange="this.form.querySelector('#pwa_theme_color').value = this.value.toUpperCase(); this.form.querySelector('#pwa_theme_color').dispatchEvent(new Event('input', {bubbles:true}));">
                                    <x-form.input name="pwa_theme_color" wire:model.live.debounce.300ms="pwa_theme_color" :placeholder="\App\Support\SeoSitus::TEMA_WARNA_BAWAAN" />
                                </div>
                            </x-form.field>
                            <x-form.field label="Warna Latar Splash" name="pwa_background_color" hint="Format heksadesimal, contoh: #FFFFFF">
                                <div class="flex items-center gap-2">
                                    <input type="color" value="{{ \App\Support\SeoSitus::backgroundColor() }}" class="h-10 w-12 shrink-0 rounded-xl border cursor-pointer"
                                           onchange="this.form.querySelector('#pwa_background_color').value = this.value.toUpperCase(); this.form.querySelector('#pwa_background_color').dispatchEvent(new Event('input', {bubbles:true}));">
                                    <x-form.input name="pwa_background_color" wire:model.live.debounce.300ms="pwa_background_color" :placeholder="\App\Support\SeoSitus::WARNA_LATAR_BAWAAN" />
                                </div>
                            </x-form.field>
                        </div>

                        <div class="{{ $catatan }}">
                            <i data-lucide="sparkles" class="w-4 h-4 shrink-0 mt-0.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <p>Pratinjau manifest saat ini: <span class="{{ $hp ? 'font-medium text-hpanel-text' : 'font-bold text-slate-700' }}">{{ json_encode(collect(\App\Support\SeoSitus::pwa())->only(['name', 'short_name', 'start_url', 'display', 'theme_color', 'background_color'])->all(), JSON_UNESCAPED_SLASHES) }}</span></p>
                        </div>

                        <div class="{{ $hp ? 'mt-5 pt-4 border-t border-gray-100 space-y-3.5' : 'mt-5 pt-4 border-t border-slate-100 space-y-3.5' }}">
                            @foreach($gerbangPwa as $gerbang)
                                <div class="{{ $kotak }}" wire:key="gerbang-pwa-{{ $gerbang['kunci'] }}">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="{{ $gerbang['ikon'] }}" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : '' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                            <span class="{{ $kotakJudul }}">{{ $gerbang['judul'] }}</span>
                                            @if($gerbang['nilai'])
                                                <span class="{{ $badgeOn }}">Aktif</span>
                                            @else
                                                <span class="{{ $badgeOff }}">Nonaktif</span>
                                            @endif
                                        </div>
                                        <p class="{{ $kotakDesc }}">{!! $gerbang['desc'] !!}</p>
                                    </div>
                                    <div class="shrink-0">
                                        <x-form.checkbox type="toggle" id="{{ $gerbang['kunci'] }}" name="{{ $gerbang['kunci'] }}" wire:model.live="{{ $gerbang['kunci'] }}" color="blue" />
                                    </div>
                                </div>
                            @endforeach

                            <x-form.field label="Versi Cache Service Worker" name="pwa_sw_cache_version" hint="Kolom diisi otomatis (naik 1 angka) setiap kali konfigurasi branding/SEO/PWA/analytics berubah. Ubah manual hanya bila perlu memaksa klien menyegar cache.">
                                <x-form.input name="pwa_sw_cache_version" wire:model="pwa_sw_cache_version" readonly />
                            </x-form.field>
                        </div>
                    </x-form.card>

                    <x-form.card
                        title="Ikon Aplikasi"
                        subtitle="Kosongkan untuk memakai favicon yang diperbesar otomatis lewat rute /icon/* (URL non-expiring, tanpa signed URL)."
                        icon="image"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            @foreach($ikonPwa as $ikon)
                                <div class="space-y-3" wire:key="ikon-pwa-{{ $ikon['varian'] }}">
                                    <p class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text' : 'text-[11px] font-bold uppercase tracking-wider text-slate-500' }}">{{ $ikon['label'] }}</p>
                                    <x-form.image-upload
                                        :upload="$ikon['unggah']"
                                        :saved-path="$ikon['path']"
                                        :url-tersimpan="$ikon['path'] ? \App\Support\SeoSitus::iconUrl($ikon['varian']) : null"
                                        :name="$ikon['properti']"
                                        :input-id="$ikon['properti'] . 'Pwa'"
                                        accept="image/png,image/jpeg,image/webp,.png,.jpg,.jpeg,.webp"
                                        :empty-title="$ikon['judul']"
                                        :empty-subtitle="$ikon['sub']"
                                        aspect-ratio="h-28 sm:h-32"
                                        object-fit="object-contain p-2"
                                    />
                                    <div class="flex items-center gap-2.5">
                                        <img src="{{ url('/icon/' . $ikon['varian']) }}" alt="Pratinjau {{ $ikon['label'] }}" class="w-10 h-10 rounded-lg border object-contain" loading="lazy">
                                        <p class="{{ $hp ? 'text-[11.5px] text-gray-500 leading-relaxed' : 'text-[11px] text-slate-500 leading-relaxed' }}">Render otomatis dari favicon melalui <span class="font-mono">/icon/{{ $ikon['varian'] }}</span>.</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-form.card>
                    </div>
                    </div>
                @endif

                <!-- TAB: GOOGLE ANALYTICS -->
                @if($tabAktif === 'analytics')
                    <x-form.card
                        title="Google Analytics 4"
                        subtitle="Skrip gtag hanya dimuat pada halaman publik ketika master toggle aktif dan measurement ID valid."
                        icon="bar-chart-3"
                    >
                        <div class="{{ $kotak }}">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="power" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : '' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                    <span class="{{ $kotakJudul }}">Pasang Skrip gtag</span>
                                    @if($analytics_enabled && $analytics_ga4_tersimpan)
                                        <span class="{{ $badgeOn }}">Aktif</span>
                                    @else
                                        <span class="{{ $badgeOff }}">Nonaktif</span>
                                    @endif
                                </div>
                                <p class="{{ $kotakDesc }}">Panel admin, halaman login, dan halaman error tidak pernah memuat skrip analitik. Tidak ada markup maupun request eksternal keluar saat kondisi ini nonaktif.</p>
                            </div>
                            <div class="shrink-0">
                                <x-form.checkbox type="toggle" id="analytics_enabled" name="analytics_enabled" wire:model.live="analytics_enabled" color="blue" />
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 mt-6">
                            <span class="{{ $hp ? 'text-[12px] font-medium text-gray-500' : 'text-[11px] font-bold uppercase tracking-wider text-slate-500' }}">Status Measurement ID</span>
                            <div class="flex flex-wrap items-center gap-2">
                                @if($analytics_ga4_tersimpan)
                                    <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-hpanel-green/10 text-hpanel-green border border-hpanel-green/20' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                                        <span>ID tersimpan: {{ $analytics_ga4_topeng }}</span>
                                    </span>
                                    <button type="button" wire:click="hapusKredensial('analytics_ga4_id')" class="{{ $hp ? 'inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-[12px] font-medium text-hpanel-red hover:bg-white transition-colors cursor-pointer disabled:opacity-50' : 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:text-rose-700 hover:bg-white transition-all cursor-pointer disabled:opacity-50' }}">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        <span>Hapus ID</span>
                                    </button>
                                @else
                                    <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200' : 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                        <span>Belum diisi</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <x-form.field
                            label="Measurement ID GA4"
                            name="analytics_ga4_id"
                            hint="Nilai tidak dimuat kembali ke form. Kosongkan lalu simpan untuk mempertahankan ID yang sudah ada; isi nilai baru untuk menggantinya. Contoh: G-ABCD1234."
                        >
                            <input
                                type="text"
                                id="analytics_ga4_id"
                                name="analytics_ga4_id"
                                wire:model="analytics_ga4_id"
                                autocomplete="off"
                                spellcheck="false"
                                placeholder="{{ $analytics_ga4_tersimpan ? ($analytics_ga4_topeng ?: 'Tersimpan — kosongkan untuk mempertahankan') : 'G-XXXXXXXXXX' }}"
                                class="{{ $hp ? 'w-full h-10 px-3.5 bg-white hover:border-gray-300 focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 focus:outline-none text-hpanel-text placeholder:text-gray-400 border border-gray-200/90 rounded-xl text-[13.5px] transition-all' : 'w-full h-10 px-3.5 bg-white hover:border-gray-300 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/10 focus:outline-none text-gray-900 font-medium placeholder:font-normal placeholder:text-gray-400 border border-gray-200 rounded-xl text-[13.5px] transition-all' }}"
                            >
                            @error('analytics_ga4_id')
                                <p class="mt-1.5 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </x-form.field>
                    </x-form.card>

                    <x-form.card
                        title="Privasi & Pengiriman Data"
                        subtitle="Kontrol apa yang dikirim gtag dan apakah pilihan pengunjung dihormati."
                        icon="shield"
                    >
                        <div class="space-y-3.5">
                            @foreach($gerbangAnalytics as $gerbang)
                                <div class="{{ $kotak }}" wire:key="gerbang-analytics-{{ $gerbang['kunci'] }}">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="{{ $gerbang['ikon'] }}" class="w-4 h-4 {{ $hp ? 'text-hpanel-purple' : '' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                                            <span class="{{ $kotakJudul }}">{{ $gerbang['judul'] }}</span>
                                            @if($gerbang['nilai'])
                                                <span class="{{ $badgeOn }}">Aktif</span>
                                            @else
                                                <span class="{{ $badgeOff }}">Nonaktif</span>
                                            @endif
                                        </div>
                                        <p class="{{ $kotakDesc }}">{!! $gerbang['desc'] !!}</p>
                                    </div>
                                    <div class="shrink-0">
                                        <x-form.checkbox type="toggle" id="{{ $gerbang['kunci'] }}" name="{{ $gerbang['kunci'] }}" wire:model.live="{{ $gerbang['kunci'] }}" color="blue" />
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="{{ $catatan }}">
                            <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <p>
                                Status runtime:
                                @if(\App\Support\SeoSitus::analyticsAktif())
                                    <span class="{{ $badgeOn }}">Siap dimuat</span> skrip gtag dipasang pada head halaman publik.
                                @else
                                    <span class="{{ $badgeOff }}">Tidak dimuat</span> — nyalakan master toggle dan pastikan measurement ID valid (format G-XXXXXXX).
                                @endif
                            </p>
                        </div>
                    </x-form.card>
                @endif

            </div>

            <!-- Right Column (4 cols): Live Preview Widget (Only on non-landing tabs) -->
            @if(!in_array($tabAktif, $tabLebar))
            <div class="lg:col-span-4 space-y-6">

                @if($tabAktif === 'whatsapp')
                    <!-- WHATSAPP STATUS CARD IN SIDEBAR -->
                    <x-form.card 
                        title="Status WhatsApp Engine" 
                        subtitle="Kondisi aktif gateway notifikasi."
                        icon="activity"
                    >
                        <div class="{{ $hp ? 'p-5 rounded-2xl bg-white border border-gray-200/90 space-y-4' : 'p-5 rounded-3xl bg-gradient-to-br from-[#0B3B24] via-[#0E472D] to-[#052616] border border-[#25D366]/20 shadow-lg space-y-4 text-white' }}">
                            <div class="flex items-center gap-3">
                                <div class="{{ $hp ? 'w-11 h-11 rounded-xl bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-12 h-12 rounded-2xl bg-[#25D366]/20 border border-[#25D366]/30 flex items-center justify-center text-[#25D366] shrink-0' }}">
                                    <i data-lucide="message-square" class="{{ $hp ? 'w-5 h-5' : 'w-6 h-6' }}"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <h4 class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text truncate' : 'text-sm font-black text-white truncate' }}">Evolution API</h4>
                                        <span class="{{ $hp ? 'px-1.5 py-0.5 rounded text-[10px] font-mono bg-gray-50 text-gray-500 border border-gray-200' : 'px-1.5 py-0.5 rounded text-[10px] font-mono bg-white/10 text-emerald-300' }}">v2</span>
                                    </div>
                                    <p class="{{ $hp ? 'text-[11px] text-gray-500 font-mono truncate' : 'text-[11px] text-emerald-300/80 font-mono truncate' }}">
                                        {{ $evolution_instance_name ?: 'kormi-notif' }}
                                    </p>
                                </div>
                            </div>

                            <div class="{{ $hp ? 'pt-2 border-t border-gray-100 space-y-2 text-[11.5px]' : 'pt-2 border-t border-white/10 space-y-2 text-xs' }}">
                                <div class="{{ $hp ? 'flex items-center justify-between text-gray-500' : 'flex items-center justify-between text-slate-300' }}">
                                    <span>Status Server:</span>
                                    @if($wa_connection_state === 'open')
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-green/10 text-hpanel-green font-medium text-[10px] flex items-center gap-1 border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px] flex items-center gap-1' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $hp ? 'bg-hpanel-green' : 'bg-emerald-400' }}"></span> Connected
                                        </span>
                                    @elseif($wa_connection_state === 'connecting')
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-medium text-[10px] flex items-center gap-1 border border-amber-200' : 'px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 font-bold text-[10px] flex items-center gap-1' }}">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> Connecting
                                        </span>
                                    @else
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-red/10 text-hpanel-red font-medium text-[10px] flex items-center gap-1 border border-hpanel-red/20' : 'px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 font-bold text-[10px] flex items-center gap-1' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $hp ? 'bg-hpanel-red' : 'bg-rose-400' }}"></span> Offline
                                        </span>
                                    @endif
                                </div>

                                <div class="{{ $hp ? 'flex items-center justify-between text-gray-500' : 'flex items-center justify-between text-slate-300' }}">
                                    <span>Engine:</span>
                                    <span class="{{ $hp ? 'font-medium text-hpanel-text text-[11px]' : 'font-bold text-white text-[11px]' }}">WHATSAPP-BAILEYS</span>
                                </div>
                            </div>
                        </div>
                    </x-form.card>

                    <div class="{{ $hp ? 'bg-hpanel-green/5 border border-hpanel-green/20 rounded-2xl p-5 space-y-3' : 'bg-emerald-50 border border-emerald-200 rounded-3xl p-5 space-y-3' }}">
                        <h4 class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-green flex items-center gap-2' : 'text-xs font-black text-emerald-900 uppercase tracking-wider flex items-center gap-2' }}">
                            <i data-lucide="bell-ring" class="{{ $hp ? 'w-4 h-4 text-hpanel-green' : 'w-4 h-4 text-emerald-600' }}"></i>
                            <span>Layanan Notifikasi Terpusat</span>
                        </h4>
                        <p class="{{ $hp ? 'text-[12px] text-gray-600 leading-relaxed' : 'text-xs text-emerald-800/80 leading-relaxed' }}">
                            Layanan ini menjadi fondasi otomatis untuk pengiriman OTP akun, notifikasi publikasi berita baru, konfirmasi registrasi, dan alert sistem secara instan.
                        </p>
                    </div>
                @elseif($tabAktif === 'penyimpanan')
                    <!-- RINGKASAN PENYIMPANAN DI SIDEBAR -->
                    <x-form.card
                        title="Status Penyimpanan"
                        subtitle="Disk aktif dan endpoint yang sedang dipakai."
                        icon="hard-drive"
                    >
                        <div class="{{ $hp ? 'p-4 rounded-xl bg-white border border-gray-200/90 space-y-3' : 'p-4 rounded-2xl bg-gradient-to-br from-[#0B1B2B] via-[#0E2436] to-[#08131F] border border-white/10 shadow-lg space-y-3 text-white' }}">
                            <div class="flex items-center gap-3">
                                <div class="{{ $hp ? 'w-10 h-10 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0' : 'w-10 h-10 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center text-[#8FD3FF] shrink-0' }}">
                                    <i data-lucide="{{ in_array($nilaiAktifDisk['driver'] ?? '', ['s3'], true) ? 'cloud' : 'folder-closed' }}" class="w-5 h-5"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text truncate' : 'text-sm font-black text-white truncate' }}">{{ $daftarDiskStorage[$storage_disk_aktif] ?? ucfirst($storage_disk_aktif) }}</h4>
                                    <p class="{{ $hp ? 'text-[11px] text-gray-500 truncate font-mono' : 'text-[11px] text-[#8FD3FF]/80 truncate font-mono' }}">{{ $storage_disk_aktif }} · {{ $nilaiAktifDisk['driver'] ?: 'local' }}</p>
                                </div>
                            </div>

                            <div class="{{ $hp ? 'pt-2 border-t border-gray-100 space-y-2 text-[11.5px]' : 'pt-2 border-t border-white/10 space-y-2 text-xs' }}">
                                <div class="{{ $hp ? 'flex items-start justify-between gap-2 text-gray-500' : 'flex items-start justify-between gap-2 text-slate-300' }}">
                                    <span class="shrink-0">Endpoint:</span>
                                    <span class="{{ $hp ? 'font-mono font-medium text-hpanel-text text-[10.5px] text-right break-all' : 'font-mono font-bold text-white text-[10.5px] text-right break-all' }}">{{ $nilaiAktifDisk['endpoint'] ?: '—' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 {{ $hp ? 'text-gray-500' : 'text-slate-300' }}">
                                    <span>Bucket:</span>
                                    <span class="{{ $hp ? 'font-mono font-medium text-hpanel-text text-[10.5px] truncate max-w-[60%]' : 'font-mono font-bold text-white text-[10.5px] truncate max-w-[60%]' }}">{{ $nilaiAktifDisk['bucket'] ?: '—' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 {{ $hp ? 'text-gray-500' : 'text-slate-300' }}">
                                    <span>Secret key:</span>
                                    @if($storage_secret_tersimpan)
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-green/10 text-hpanel-green font-medium text-[10px] border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px]' }}">Tersedia</span>
                                    @else
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-medium text-[10px] border border-amber-200' : 'px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 font-bold text-[10px]' }}">Belum ada</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between gap-2 {{ $hp ? 'text-gray-500' : 'text-slate-300' }}">
                                    <span>Uji koneksi:</span>
                                    @if($storage_uji_status === 'success')
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-green/10 text-hpanel-green font-medium text-[10px] border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px]' }}">Berhasil</span>
                                    @elseif($storage_uji_status === 'error')
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-red/10 text-hpanel-red font-medium text-[10px] border border-hpanel-red/20' : 'px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 font-bold text-[10px]' }}">Gagal</span>
                                    @else
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-gray-50 text-gray-500 font-medium text-[10px] border border-gray-200' : 'px-2 py-0.5 rounded-full bg-white/10 text-slate-300 font-bold text-[10px]' }}">Belum diuji</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </x-form.card>

                    <div class="{{ $hp ? 'rounded-2xl p-4 space-y-2.5 border bg-hpanel-purpleLight/50 border-hpanel-purple/20' : 'rounded-3xl p-5 space-y-3 border bg-slate-50 border-slate-200' }}">
                        <h4 class="{{ $hp ? 'text-[11.5px] font-semibold text-hpanel-purple flex items-center gap-2' : 'text-xs font-black uppercase tracking-wider flex items-center gap-2' }}" @if(!$hp) style="color: var(--cms-primary);" @endif>
                            <i data-lucide="shield-check" class="w-4 h-4" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <span>Pindah Storage Tanpa .env</span>
                        </h4>
                        <p class="{{ $hp ? 'text-[12px] text-gray-600 leading-relaxed' : 'text-xs text-slate-700 leading-relaxed' }}">
                            Nilai yang diisi di sini menimpa config disk hanya pada profil aktif; kolom yang dibiarkan kosong tetap mengikuti .env. Berkas lama tidak dipindahkan otomatis, jadi pastikan bucket lama tetap dapat diakses.
                        </p>
                    </div>
                @elseif($tabAktif === 'ai')
                    <!-- AI INTEGRATION STATUS CARD IN SIDEBAR -->
                    <x-form.card
                        title="Status Integrasi AI"
                        subtitle="Ringkasan konfigurasi OpenRouter."
                        icon="sparkles"
                    >
                        <div class="{{ $hp ? 'p-4 rounded-xl bg-white border border-gray-200/90 space-y-3' : 'p-4 rounded-2xl bg-gradient-to-br from-[#2A1140] via-[#1B0E2C] to-[#0F142E] border border-white/10 shadow-lg space-y-3 text-white' }}">
                            <div class="flex items-center gap-3">
                                <div class="{{ $hp ? 'w-10 h-10 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0' : 'w-10 h-10 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center text-[#C9B8FF] shrink-0' }}">
                                    <i data-lucide="sparkles" class="w-5 h-5"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text truncate' : 'text-sm font-black text-white truncate' }}">OpenRouter</h4>
                                    <p class="{{ $hp ? 'text-[11px] text-gray-500 truncate' : 'text-[11px] text-[#C9B8FF]/80 truncate' }}">Penulisan ulang naskah berita</p>
                                </div>
                            </div>

                            <div class="{{ $hp ? 'pt-2 border-t border-gray-100 space-y-2 text-[11.5px]' : 'pt-2 border-t border-white/10 space-y-2 text-xs' }}">
                                <div class="flex items-center justify-between gap-2 {{ $hp ? 'text-gray-500' : 'text-slate-300' }}">
                                    <span>API Key:</span>
                                    @if($openrouter_key_tersimpan)
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-green/10 text-hpanel-green font-medium text-[10px] border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px]' }}">Tersimpan</span>
                                    @else
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-medium text-[10px] border border-amber-200' : 'px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 font-bold text-[10px]' }}">Belum diisi</span>
                                    @endif
                                </div>

                                <div class="{{ $hp ? 'flex items-start justify-between gap-2 text-gray-500' : 'flex items-start justify-between gap-2 text-slate-300' }}">
                                    <span class="shrink-0">Model aktif:</span>
                                    <span class="{{ $hp ? 'font-mono font-medium text-hpanel-text text-[10.5px] text-right break-all' : 'font-mono font-bold text-white text-[10.5px] text-right break-all' }}">{{ $openrouter_model_berita ?: 'Belum dipilih' }}</span>
                                </div>

                                <div class="flex items-center justify-between gap-2 {{ $hp ? 'text-gray-500' : 'text-slate-300' }}">
                                    <span>Uji koneksi:</span>
                                    @if($ai_uji_status === 'success')
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-green/10 text-hpanel-green font-medium text-[10px] border border-hpanel-green/20' : 'px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 font-bold text-[10px]' }}">Berhasil</span>
                                    @elseif($ai_uji_status === 'error')
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-hpanel-red/10 text-hpanel-red font-medium text-[10px] border border-hpanel-red/20' : 'px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 font-bold text-[10px]' }}">Gagal</span>
                                    @else
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-gray-50 text-gray-500 font-medium text-[10px] border border-gray-200' : 'px-2 py-0.5 rounded-full bg-white/10 text-slate-300 font-bold text-[10px]' }}">Belum diuji</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </x-form.card>

                    <div class="{{ $hp ? 'rounded-2xl p-4 space-y-2.5 border bg-hpanel-purpleLight/50 border-hpanel-purple/20' : 'rounded-3xl p-5 space-y-3 border bg-slate-50 border-slate-200' }}">
                        <h4 class="{{ $hp ? 'text-[11.5px] font-semibold text-hpanel-purple flex items-center gap-2' : 'text-xs font-black uppercase tracking-wider flex items-center gap-2' }}" @if(!$hp) style="color: var(--cms-primary);" @endif>
                            <i data-lucide="wand-2" class="w-4 h-4" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <span>Kualitas Naskah</span>
                        </h4>
                        <p class="{{ $hp ? 'text-[12px] text-gray-600 leading-relaxed' : 'text-xs text-slate-700 leading-relaxed' }}">
                            Pilih model yang stabil dan hemat biaya untuk operasi harian. Fitur Tulis Ulang AI hanya menyusun ulang fakta yang sudah ada, tanpa menambah informasi baru.
                        </p>
                    </div>
                @else
                    <x-form.card
                        title="Pratinjau Identitas"
                        subtitle="Simulasi tampilan identitas di kartu informasi."
                        icon="eye"
                    >
                        <div class="{{ $hp ? 'p-5 rounded-2xl bg-white border border-gray-200/90 space-y-4' : 'p-5 rounded-3xl bg-gradient-to-br from-[#00163B] via-[#0A1633] to-[#002559] border border-white/10 shadow-lg space-y-4 text-white' }}">
                            <div class="flex items-center gap-3">
                                <div class="{{ $hp ? 'w-10 h-10 rounded-xl bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20 flex items-center justify-center font-semibold text-base overflow-hidden shrink-0' : 'w-10 h-10 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center text-white font-black text-base overflow-hidden shrink-0' }}">
                                    @if($uploadLogo)
                                        @php
                                            $uploadLogoUrl = null;
                                            try {
                                                $uploadLogoUrl = $uploadLogo->temporaryUrl();
                                            } catch (\Throwable $e) {}
                                        @endphp
                                        @if($uploadLogoUrl)
                                            <img src="{{ $uploadLogoUrl }}" class="w-full h-full object-contain p-1" alt="Logo Preview">
                                        @else
                                            <i data-lucide="image" class="{{ $hp ? 'w-5 h-5 text-hpanel-purple' : 'w-5 h-5 text-[#85CEFF]' }}"></i>
                                        @endif
                                    @elseif($logo_path)
                                        @php
                                            // Pratinjau branding lewat rute stream /logo: `getUrl()`/
                                            // `getTemporaryUrl()` menghasilkan signed URL yang memuat
                                            // X-Amz-Credential di halaman admin (FR-FV-2, item 3 P0-2).
                                            $savedLogoUrl = \App\Support\SeoSitus::logoUrl() ?? $logo_path;
                                        @endphp
                                        <img src="{{ $savedLogoUrl }}" class="w-full h-full object-contain p-1" alt="Logo">
                                    @else
                                        <i data-lucide="globe" class="{{ $hp ? 'w-5 h-5 text-hpanel-purple' : 'w-5 h-5 text-[#85CEFF]' }}"></i>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text truncate tracking-tight' : 'text-xs font-black text-white truncate tracking-tight' }}">
                                        {{ $nama_situs ?: 'Starterkit CMS' }}
                                    </h4>
                                    <p class="{{ $hp ? 'text-[10.5px] text-gray-500 truncate' : 'text-[10px] text-[#85CEFF] font-bold truncate' }}">
                                        {{ $tagline_situs ?: 'Modern, Fast, and Scalable Web Portal' }}
                                    </p>
                                </div>
                            </div>

                            <div class="{{ $hp ? 'space-y-2 text-[11.5px] text-gray-500 pt-3 border-t border-gray-100' : 'space-y-2 text-xs text-slate-300' }}">
                                @if($alamat_kantor)
                                    <p class="line-clamp-2 text-[11px] leading-relaxed">
                                        📍 {{ $alamat_kantor }}
                                    </p>
                                @endif
                                @if($nomor_telepon || $email_kontak)
                                    <div class="flex flex-wrap gap-2 text-[10px] pt-1">
                                        @if($nomor_telepon)
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-gray-50 text-gray-600 border border-gray-200 font-mono' : 'px-2 py-0.5 rounded-md bg-white/10 text-white font-mono' }}">📞 {{ $nomor_telepon }}</span>
                                        @endif
                                        @if($email_kontak)
                                            <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-gray-50 text-gray-600 border border-gray-200' : 'px-2 py-0.5 rounded-md bg-white/10 text-white' }}">✉️ {{ $email_kontak }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </x-form.card>

                    <div class="{{ $hp ? 'rounded-2xl p-4 space-y-2.5 border bg-hpanel-purpleLight/50 border-hpanel-purple/20' : 'rounded-3xl p-5 space-y-3 border' }}" @if(!$hp) style="background-color: var(--cms-light); border-color: var(--cms-border-light);" @endif>
                        <h4 class="{{ $hp ? 'text-[11.5px] font-semibold text-hpanel-purple flex items-center gap-2' : 'text-xs font-black uppercase tracking-wider flex items-center gap-2' }}" @if(!$hp) style="color: var(--cms-primary);" @endif>
                            <i data-lucide="shield-check" class="w-4 h-4" @if(!$hp) style="color: var(--cms-primary);" @endif></i>
                            <span>Penyimpanan Aman Terpusat</span>
                        </h4>
                        <p class="{{ $hp ? 'text-[12px] text-gray-600 leading-relaxed' : 'text-xs text-slate-700 leading-relaxed' }}">
                            Seluruh konfigurasi portal dan konten landing page disimpan dalam basis data terpusat dan langsung terhubung secara dinamis dengan frontend publik.
                        </p>
                    </div>
                @endif
            </div>
            @endif

        </div>

        <!-- 4. ACTION BAR -->
        @if($tabAktif !== 'rilis')
        <x-form.action-bar>
            <div class="text-xs {{ $hp ? 'text-hpanel-muted font-medium' : 'text-slate-500 font-medium' }}">
                Perubahan pengaturan langsung diterapkan pada seluruh halaman portal publik.
            </div>

            <x-form.button 
                type="submit" 
                variant="primary" 
                icon="save" 
                loading-target="simpan"
            >
                Simpan Semua Pengaturan
            </x-form.button>
        </x-form.action-bar>
        @endif
    </form>

</div>
