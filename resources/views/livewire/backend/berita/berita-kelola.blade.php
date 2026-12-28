@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="space-y-6">

    <!-- FLASH NOTIFICATION -->
    @if(session()->has('pesan'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-900 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-sm' }}">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </div>
                <div>
                    <p class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'font-extrabold text-emerald-950' }}">Berhasil!</p>
                    <p class="{{ $hp ? 'text-[12px] text-hpanel-muted font-normal' : 'text-xs text-emerald-800 font-medium' }}">{{ session('pesan') }}</p>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-emerald-700 hover:text-emerald-950 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- BANNER PROGRES BULK TULIS ULANG AI (LATAR BELAKANG) -->
    @if(!empty($infoBatchAi) && in_array($infoBatchAi['status'] ?? '', ['menunggu', 'memproses'], true))
        @php
            $persenBannerAi = ($infoBatchAi['total'] ?? 0) > 0
                ? min(100, (int) round(($infoBatchAi['diproses'] ?? 0) / $infoBatchAi['total'] * 100))
                : 0;
        @endphp
        <div class="p-3.5 rounded-xl bg-white border border-gray-200/90 shadow-[0_1px_2px_rgba(0,0,0,0.02)] flex items-center gap-3">
            @if(!$tampilkanModalAi)
                <div wire:poll.3s="cekStatusBatchAi" class="hidden"></div>
            @endif
            <div class="w-8 h-8 rounded-lg bg-hpanel-purpleLight text-hpanel-purple flex items-center justify-center shrink-0">
                <i data-lucide="{{ $infoBatchAi['status'] === 'menunggu' ? 'clock' : 'loader-2' }}" class="w-4 h-4 {{ $infoBatchAi['status'] === 'memproses' ? 'animate-spin' : '' }}"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[13px] font-semibold text-hpanel-text">Tulis Ulang AI berjalan: {{ $infoBatchAi['diproses'] }} / {{ $infoBatchAi['total'] }} artikel</p>
                <div class="mt-1.5 h-1.5 rounded-full bg-gray-100 overflow-hidden">
                    <div class="h-full bg-hpanel-purple rounded-full transition-all duration-300" style="width: {{ $persenBannerAi }}%"></div>
                </div>
            </div>
            <button
                type="button"
                wire:click="bukaModalAi"
                class="h-8 px-3 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[12px] transition-colors cursor-pointer shrink-0"
            >
                Lihat Progres
            </button>
        </div>
    @endif

    @if(!empty($infoBatchTagAi) && in_array($infoBatchTagAi['status'] ?? '', ['menunggu', 'memproses'], true))
        @php
            $persenBannerTag = ($infoBatchTagAi['total'] ?? 0) > 0
                ? min(100, (int) round(($infoBatchTagAi['diproses'] ?? 0) / $infoBatchTagAi['total'] * 100))
                : 0;
        @endphp
        <div class="p-3.5 rounded-xl bg-white border border-gray-200/90 shadow-[0_1px_2px_rgba(0,0,0,0.02)] flex items-center gap-3">
            @if(!$tampilkanModalTagAi)
                <div wire:poll.3s="cekStatusBatchTagAi" class="hidden"></div>
            @endif
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i data-lucide="{{ $infoBatchTagAi['status'] === 'menunggu' ? 'clock' : 'loader-2' }}" class="w-4 h-4 {{ $infoBatchTagAi['status'] === 'memproses' ? 'animate-spin' : '' }}"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[13px] font-semibold text-hpanel-text">Tag AI berjalan: {{ $infoBatchTagAi['diproses'] }} / {{ $infoBatchTagAi['total'] }} artikel</p>
                <div class="mt-1.5 h-1.5 rounded-full bg-gray-100 overflow-hidden">
                    <div class="h-full bg-emerald-500 rounded-full transition-all duration-300" style="width: {{ $persenBannerTag }}%"></div>
                </div>
            </div>
            <button
                type="button"
                wire:click="bukaModalTagAi"
                class="h-8 px-3 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[12px] transition-colors cursor-pointer shrink-0"
            >
                Lihat Progres
            </button>
        </div>
    @endif

        <!-- ========================================================= -->
        <!-- VIEW MODE: TABEL & DAFTAR BERITA                          -->
        <!-- ========================================================= -->
        <div wire:key="berita-view-tabel" class="space-y-6">

            <!-- 1. HEADER & PRIMARY ACTION (COMPACT PRO COMPONENT) -->
            <x-table.header
                title="Kelola Berita & Publikasi"
                subtitle="Pusat manajemen konten warta, siaran pers liputan, dan publikasi informasi kegiatan."
                badge="Publikasi Media • Berita & Artikel"
                icon="newspaper"
                color="idds"
            >
                <x-slot:actions>
                    <div class="{{ $hp ? 'flex items-center gap-1' : 'flex items-center gap-1.5' }}">
                        <a 
                            href="{{ route('admin.berita.broadcast') }}" 
                            wire:navigate
                            title="Broadcast berita ke WhatsApp"
                            class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg {{ $hp ? 'text-hpanel-muted hover:text-hpanel-text hover:bg-gray-100' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }} font-medium text-[12px] transition-colors cursor-pointer whitespace-nowrap"
                        >
                            <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                            <span>Broadcast WA</span>
                        </a>

                        <a 
                            href="{{ route('admin.berita.rekap') }}" 
                            wire:navigate
                            title="Rekap laporan berita dalam PDF"
                            class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg {{ $hp ? 'text-hpanel-muted hover:text-hpanel-text hover:bg-gray-100' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }} font-medium text-[12px] transition-colors cursor-pointer whitespace-nowrap"
                        >
                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                            <span>Rekap Laporan</span>
                        </a>

                        <button 
                            type="button" 
                            wire:click="bukaModalKelolaKategori"
                            title="Kelola kategori berita"
                            class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg {{ $hp ? 'text-hpanel-muted hover:text-hpanel-text hover:bg-gray-100' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }} font-medium text-[12px] transition-colors cursor-pointer whitespace-nowrap"
                        >
                            <i data-lucide="tags" class="w-3.5 h-3.5"></i>
                            <span>Kelola Kategori</span>
                        </button>

                        <a 
                            href="{{ route('admin.berita.import') }}" 
                            wire:navigate
                            title="Import berita dari Excel"
                            class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg {{ $hp ? 'text-hpanel-muted hover:text-hpanel-text hover:bg-gray-100' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-100' }} font-medium text-[12px] transition-colors cursor-pointer whitespace-nowrap"
                        >
                            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
                            <span>Import Excel</span>
                        </a>
                    </div>

                    <a 
                        href="{{ route('admin.berita.tambah') }}" 
                        wire:navigate
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $hp ? 'bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] border border-hpanel-purple shadow-sm' : 'sm:px-5 sm:py-2.5 sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 hover:shadow-lg' }} transition-all cursor-pointer active:scale-95 group"
                    >
                        <i data-lucide="plus-circle" class="w-4 h-4 transition-transform group-hover:rotate-90 duration-200"></i>
                        <span>Tulis Berita Baru</span>
                    </a>
                </x-slot:actions>
            </x-table.header>

            <!-- 2. KPI METRIC STATS (6 Cards Symmetric Grid with Animated Shimmer Placeholder) -->
            <div class="hidden sm:grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3">
                <x-table.stats-card
                    title="Total Berita"
                    :value="number_format($totalBerita)"
                    unit="Post"
                    subtitle="Semua artikel warta"
                    icon="newspaper"
                    color="idds"
                    :active="$kategoriDipilih === 'Semua' && $statusDipilih === 'Semua' && $unggulanDipilih === 'Semua' && $sumberDipilih === 'Semua'"
                    loading-target="resetSemuaFilter, setFilterKategori, setFilterStatus, setFilterUnggulan, sumberDipilih"
                    wire:click="resetSemuaFilter"
                />

                <x-table.stats-card
                    title="Terbit (Live)"
                    :value="number_format($totalPublished)"
                    unit="Live"
                    subtitle="Tayang di portal"
                    icon="check-circle"
                    color="emerald"
                    :active="$statusDipilih === 'published'"
                    :pulse="true"
                    loading-target="setFilterStatus"
                    wire:click="setFilterStatus('published')"
                />

                <x-table.stats-card
                    title="Draf Disimpan"
                    :value="number_format($totalDraft)"
                    unit="Draf"
                    subtitle="Belum publikasi"
                    icon="file-edit"
                    color="amber"
                    :active="$statusDipilih === 'draft'"
                    loading-target="setFilterStatus"
                    wire:click="setFilterStatus('draft')"
                />

                <x-table.stats-card
                    title="Headline Utama"
                    :value="number_format($totalUnggulan)"
                    unit="Hero"
                    subtitle="Sorotan beranda"
                    icon="star"
                    color="amber"
                    :active="$unggulanDipilih === '1'"
                    loading-target="setFilterUnggulan"
                    wire:click="setFilterUnggulan('1')"
                />

                <x-table.stats-card
                    title="Kategori Aktif"
                    :value="number_format($kategoriList->count())"
                    unit="Topik"
                    subtitle="Klik untuk edit / hapus"
                    icon="tag"
                    color="slate"
                    loading-target="bukaModalKelolaKategori"
                    wire:click="bukaModalKelolaKategori"
                />

                <x-table.stats-card
                    title="Total Pembaca"
                    :value="number_format($totalViews)"
                    unit="Views"
                    :subtitle="'~' . number_format($rataRataViews) . ' /post rata-rata'"
                    icon="eye"
                    color="cyan"
                    loading-target="cari, urutkan, setFilterKategori"
                />
            </div>

            <!-- 3. FILTER & SEARCH TOOLBAR (PRO REDESIGN) -->
            <x-table.filter-bar search-placeholder="Cari judul artikel, sinopsis, isi konten..." search-model="cari">
                <x-slot:top>
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 scrollbar-none w-full">
                        <button 
                            type="button"
                            wire:click="setFilterKategori('Semua')" 
                            class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium' : 'px-3.5 py-1.5 rounded-xl text-xs font-bold' }} transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center gap-2 {{ $kategoriDipilih === 'Semua' ? ($hp ? 'bg-hpanel-purple text-white shadow-sm' : 'bg-slate-900 text-white shadow-sm ring-1 ring-slate-900/20') : ($hp ? 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600 hover:text-slate-900 border border-slate-200/70') }}"
                        >
                            <span>Semua Kategori</span>
                            <span class="{{ $hp ? 'px-1.5 py-0.5 rounded-md text-[10px] font-semibold' : 'px-1.5 py-0.5 rounded-md text-[10px] font-black' }} {{ $kategoriDipilih === 'Semua' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $totalBerita }}</span>
                        </button>

                        @foreach($kategoriList as $k)
                            <button 
                                type="button"
                                wire:click="setFilterKategori('{{ $k->id }}')" 
                                class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium' : 'px-3 py-1.5 rounded-xl text-xs font-bold' }} whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-2 {{ $kategoriDipilih === $k->id ? ($hp ? 'bg-hpanel-purple text-white shadow-sm' : 'bg-slate-900 text-white shadow-sm ring-1 ring-slate-900/20') : ($hp ? 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600 hover:text-slate-900 border border-slate-200/70') }}"
                            >
                                <span class="w-2 h-2 rounded-full shrink-0 ring-1 ring-white/60" style="background-color: {{ $k->kode_warna_hex ?: '#4f46e5' }}"></span>
                                <span>{{ $k->nama_kategori }}</span>
                                <span class="{{ $hp ? 'px-1.5 py-0.5 rounded-md text-[10px] font-semibold' : 'px-1.5 py-0.5 rounded-md text-[10px] font-black' }} {{ $kategoriDipilih === $k->id ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $k->berita_count }}</span>
                            </button>
                        @endforeach
                    </div>
                </x-slot:top>

                <x-slot:actions>
                    <div class="flex items-center {{ $hp ? 'gap-1.5' : 'gap-2' }} w-full lg:w-auto flex-wrap sm:flex-nowrap">
                        <!-- Status Filter -->
                        <select wire:model.live="statusDipilih" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 shadow-2xs' }} transition-all cursor-pointer">
                            <option value="Semua">Semua Status</option>
                            <option value="published">Status: Published</option>
                            <option value="draft">Status: Draft</option>
                            <option value="archived">Status: Archived</option>
                        </select>

                        <!-- Sumber Filter (Manual vs API) -->
                        <select wire:model.live="sumberDipilih" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 shadow-2xs' }} transition-all cursor-pointer" aria-label="Filter asal artikel">
                            <option value="Semua">Semua Sumber</option>
                            <option value="Manual">Manual / Import</option>
                            <option value="API">API Sinkron</option>
                            @foreach($sumberList as $sumber)
                                <option value="{{ $sumber->id }}">API: {{ $sumber->nama }}</option>
                            @endforeach
                        </select>

                        <!-- Featured Filter -->
                        <select wire:model.live="unggulanDipilih" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 shadow-2xs' }} transition-all cursor-pointer">
                            <option value="Semua">Semua Sorotan</option>
                            <option value="1">⭐ Berita Utama</option>
                            <option value="0">Berita Standar</option>
                        </select>

                        <!-- Sort By -->
                        <select wire:model.live="urutkan" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 shadow-2xs' }} transition-all cursor-pointer">
                            <option value="terbaru">Urutan: Terbaru</option>
                            <option value="terlama">Urutan: Terlama</option>
                            <option value="terpopuler">Terbanyak Dilihat</option>
                            <option value="judul_asc">Judul: A - Z</option>
                        </select>

                        <!-- Per Page -->
                        <select wire:model.live="perPage" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 shadow-2xs' }} transition-all cursor-pointer">
                            <option value="10">10 / hal</option>
                            <option value="25">25 / hal</option>
                            <option value="50">50 / hal</option>
                        </select>

                        <!-- Active Filters Reset Button -->
                        @php
                            $filterAktifCount = ($statusDipilih !== 'Semua' ? 1 : 0) + ($unggulanDipilih !== 'Semua' ? 1 : 0) + ($kategoriDipilih !== 'Semua' ? 1 : 0) + ($sumberDipilih !== 'Semua' ? 1 : 0) + ($cari ? 1 : 0) + ($urutkan !== 'terbaru' ? 1 : 0);
                        @endphp
                        @if($filterAktifCount > 0)
                            <button 
                                type="button" 
                                wire:click="resetSemuaFilter" 
                                class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-600 border border-gray-200 hover:border-rose-200 text-[11.5px] font-medium' : 'h-10 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-xs font-bold shadow-2xs' }} transition-all flex items-center gap-1.5 cursor-pointer active:scale-95 shrink-0"
                                title="Reset Semua Filter"
                            >
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>Reset</span>
                                <span class="w-4 h-4 rounded-full {{ $hp ? 'bg-rose-100 text-rose-600' : 'bg-rose-200 text-rose-800' }} text-[10px] font-black flex items-center justify-center">{{ $filterAktifCount }}</span>
                            </button>
                        @endif

                        <!-- View Switcher with localStorage persistence -->
                        <div 
                            x-data="{
                                mode: localStorage.getItem('kormi_datatable_view') || @js($tampilanMode),
                                setMode(val) {
                                    this.mode = val;
                                    localStorage.setItem('kormi_datatable_view', val);
                                    $wire.set('tampilanMode', val);
                                }
                            }"
                            x-init="
                                if (localStorage.getItem('kormi_datatable_view') && localStorage.getItem('kormi_datatable_view') !== @js($tampilanMode)) {
                                    $wire.set('tampilanMode', localStorage.getItem('kormi_datatable_view'));
                                }
                            "
                            class="{{ $hp ? 'h-8 flex items-center p-0.5 bg-gray-100 rounded-lg border border-gray-200 shrink-0' : 'h-10 flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200 shrink-0 shadow-2xs' }}"
                        >
                            <button 
                                type="button" 
                                @click="setMode('tabel')" 
                                :class="mode === 'tabel' ? '{{ $hp ? 'bg-white text-hpanel-text shadow-sm font-semibold' : 'bg-white text-slate-900 shadow-xs font-bold' }}' : '{{ $hp ? 'text-hpanel-muted hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'"
                                class="{{ $hp ? 'h-full px-2 rounded-md' : 'h-full px-2.5 rounded-lg' }} transition-all cursor-pointer flex items-center justify-center"
                                title="Tampilan Tabel Data"
                            >
                                <i data-lucide="list" class="{{ $hp ? 'w-3.5 h-3.5' : 'w-4 h-4' }}"></i>
                            </button>
                            <button 
                                type="button" 
                                @click="setMode('grid')" 
                                :class="mode === 'grid' ? '{{ $hp ? 'bg-white text-hpanel-text shadow-sm font-semibold' : 'bg-white text-slate-900 shadow-xs font-bold' }}' : '{{ $hp ? 'text-hpanel-muted hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'"
                                class="{{ $hp ? 'h-full px-2 rounded-md' : 'h-full px-2.5 rounded-lg' }} transition-all cursor-pointer flex items-center justify-center"
                                title="Tampilan Kartu / Grid"
                            >
                                <i data-lucide="layout-grid" class="{{ $hp ? 'w-3.5 h-3.5' : 'w-4 h-4' }}"></i>
                            </button>
                        </div>
                    </div>
                </x-slot:actions>
            </x-table.filter-bar>

            <!-- 4. FLOATING BULK ACTIONS BAR (When items selected) -->
            <x-table.bulk-bar :count="count($selectedBerita)" label="artikel dipilih" reset-action="resetSelection">
                <div class="flex items-center gap-1.5">
                    <button 
                        type="button" 
                        wire:click="bulkPublish" 
                        class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white border border-gray-200 text-[11.5px] font-semibold text-hpanel-green hover:border-hpanel-green/50 hover:bg-hpanel-green/5 transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-sm' : 'h-8 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11.5px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-xs' }}"
                    >
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Terbitkan</span>
                    </button>

                    <button 
                        type="button" 
                        wire:click="bukaModalBulkEdit" 
                        class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white border border-gray-200 text-[11.5px] font-semibold text-hpanel-text hover:border-gray-300 hover:bg-gray-50 transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-sm' : 'h-8 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-[11.5px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-xs' }}"
                    >
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                        <span>Edit Massal</span>
                    </button>

                    <button 
                        type="button" 
                        wire:click="bukaModalTagAi" 
                        class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white border border-gray-200 text-[11.5px] font-semibold text-emerald-700 hover:border-emerald-300 hover:bg-emerald-50/60 transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-sm' : 'h-8 px-2.5 rounded-lg bg-white border border-slate-200 text-emerald-700 hover:bg-emerald-50 text-[11.5px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-xs' }}"
                    >
                        <i data-lucide="tags" class="w-3.5 h-3.5"></i>
                        <span>Tag AI</span>
                    </button>

                    <button 
                        type="button" 
                        wire:click="bukaModalAi" 
                        class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white border border-hpanel-purple text-[11.5px] font-semibold transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-sm' : 'h-8 px-2.5 rounded-lg bg-[#0049B8] hover:bg-[#003580] text-white text-[11.5px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-xs' }}"
                    >
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                        <span>Tulis Ulang AI</span>
                    </button>
                </div>

                <div
                    x-data="{
                        buka: false,
                        top: 0,
                        left: 0,
                        toggle() {
                            if (this.buka) { this.buka = false; return; }
                            const r = this.$refs.trigger.getBoundingClientRect();
                            const w = 208, h = 168;
                            this.left = Math.min(Math.max(8, r.right - w), window.innerWidth - w - 8);
                            this.top = Math.max(8, r.top - h - 6);
                            this.buka = true;
                        },
                    }"
                    @scroll.window.capture="buka = false"
                    @resize.window="buka = false"
                    @keydown.escape.window="buka = false"
                    class="relative inline-block"
                >
                    <button
                        type="button"
                        x-ref="trigger"
                        @click.stop="toggle()"
                        class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white border border-gray-200 text-[11.5px] font-semibold text-hpanel-text hover:border-gray-300 hover:bg-gray-50 transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-sm' : 'h-8 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-[11.5px] font-bold transition-colors cursor-pointer inline-flex items-center gap-1.5 shadow-xs' }}"
                        aria-haspopup="menu"
                        :aria-expanded="buka"
                        title="Aksi lainnya"
                    >
                        <i data-lucide="more-horizontal" class="w-3.5 h-3.5"></i>
                        <span>Aksi Lain</span>
                        <i data-lucide="chevron-down" class="w-3 h-3 opacity-60 transition-transform" :class="buka ? 'rotate-180' : ''"></i>
                    </button>

                    <template x-teleport="body">
                        <div
                            x-show="buka"
                            x-cloak
                            x-transition
                            role="menu"
                            @click.outside="buka = false"
                            :style="`position: fixed; top: ${top}px; left: ${left}px; width: 13rem;`"
                            class="z-[100] p-1 rounded-xl bg-white border {{ $hp ? 'border-gray-200 shadow-lg' : 'border-slate-200 shadow-lg' }}"
                        >
                            <button
                                type="button"
                                role="menuitem"
                                wire:click="bulkDraft"
                                @click="buka = false"
                                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer {{ $hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-600 hover:bg-slate-50' }}"
                            >
                                <i data-lucide="file-edit" class="w-3.5 h-3.5 shrink-0 opacity-70"></i>
                                <span class="flex-1 text-left">Jadikan Draf</span>
                            </button>

                            <button
                                type="button"
                                role="menuitem"
                                wire:click="bulkKategoriAi"
                                wire:loading.attr="disabled"
                                wire:target="bulkKategoriAi"
                                @click="buka = false"
                                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-wait {{ $hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-600 hover:bg-slate-50' }}"
                            >
                                <i data-lucide="wand-2" class="w-3.5 h-3.5 shrink-0 opacity-70"></i>
                                <span class="flex-1 text-left" wire:loading.remove wire:target="bulkKategoriAi">Kategori AI</span>
                                <span class="flex-1 text-left" wire:loading wire:target="bulkKategoriAi">Memproses...</span>
                            </button>

                            <button
                                type="button"
                                role="menuitem"
                                wire:click="bulkToggleUnggulan(true)"
                                @click="buka = false"
                                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer {{ $hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-600 hover:bg-slate-50' }}"
                            >
                                <i data-lucide="star" class="w-3.5 h-3.5 shrink-0 opacity-70"></i>
                                <span class="flex-1 text-left">Jadikan Utama</span>
                            </button>

                            <div class="my-1 h-px {{ $hp ? 'bg-gray-100' : 'bg-slate-100' }}"></div>

                            <button
                                type="button"
                                role="menuitem"
                                wire:click="bulkDelete"
                                wire:confirm="Yakin ingin menghapus {{ count($selectedBerita) }} artikel terpilih secara permanen?"
                                @click="buka = false"
                                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer text-rose-600 hover:bg-rose-50"
                            >
                                <i data-lucide="trash-2" class="w-3.5 h-3.5 shrink-0"></i>
                                <span class="flex-1 text-left">Hapus Terpilih</span>
                            </button>
                        </div>
                    </template>
                </div>
            </x-table.bulk-bar>

            <!-- 5. DATA PRESENTATION: TABLE OR GRID -->
            @if($tampilanMode === 'tabel')
                <!-- TABLE VIEW -->
                <x-table.card>
                    <x-table.table class="table-fixed min-w-[720px]" loading-target="cari, statusDipilih, unggulanDipilih, kategoriDipilih, sumberDipilih, urutkan, perPage, gotoPage, nextPage, previousPage">
                        <x-table.thead>
                            <tr>
                                <x-table.th align="center" compact class="w-12 !px-3">
                                    <input 
                                        type="checkbox" 
                                        wire:model.live="pilihSemua" 
                                        class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer' }}"
                                    >
                                </x-table.th>
                                <x-table.th 
                                    sortable 
                                    sort-field="judul" 
                                    :current-sort="$sortField" 
                                    :current-direction="$sortDirection"
                                    compact
                                >
                                    Berita & Publikasi
                                </x-table.th>
                                <x-table.th align="right" compact class="w-40">Aksi</x-table.th>
                            </tr>
                        </x-table.thead>
                        <x-table.tbody>
                            @forelse($beritaList as $b)
                                <x-table.tr wire:key="row-berita-{{ $b->id }}" :selected="in_array($b->id, $selectedBerita)">
                                    <!-- Checkbox -->
                                    <x-table.td align="center" compact class="!px-3 w-10">
                                        <input 
                                            type="checkbox" 
                                            wire:model.live="selectedBerita" 
                                            value="{{ $b->id }}" 
                                            class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer' }}"
                                        >
                                    </x-table.td>

                                    <!-- Berita & Publikasi (Single Compact Column) -->
                                    <x-table.td compact>
                                        <div class="flex items-center gap-2.5">
                                            <a 
                                                href="{{ route('berita.detail', $b->slug) }}" 
                                                target="_blank" 
                                                rel="noopener"
                                                class="relative shrink-0 group block"
                                                title="Buka artikel di portal"
                                            >
                                                <img 
                                                    src="{{ $b->gambar_url }}" 
                                                    class="w-14 h-10 rounded-lg object-cover border border-slate-200/80 shadow-2xs group-hover:scale-105 transition-transform" 
                                                    alt="{{ $b->judul }}"
                                                    onerror="this.src='https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=300'"
                                                >
                                                <span class="absolute inset-0 rounded-lg bg-slate-900/35 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                                    <i data-lucide="external-link" class="w-3.5 h-3.5 text-white"></i>
                                                </span>
                                                @if($b->status_unggulan)
                                                    <span class="absolute -top-1 -left-1 w-4 h-4 bg-amber-400 text-slate-900 rounded-full flex items-center justify-center text-[9px] shadow-xs" title="Berita Utama">⭐</span>
                                                @endif
                                            </a>

                                            <div class="min-w-0 flex-1">
                                                <!-- Editable Judul -->
                                                <x-table.editable-cell 
                                                    :model-id="$b->id" 
                                                    field="judul" 
                                                    :value="$b->judul"
                                                    placeholder="Tulis judul berita..."
                                                >
                                                    <span class="{{ $hp ? 'font-semibold text-hpanel-text text-[13px] hover:text-hpanel-purple' : 'font-black text-slate-900 text-xs hover:text-indigo-600' }} line-clamp-1 leading-tight transition-colors block">
                                                        {{ $b->judul }}
                                                    </span>
                                                </x-table.editable-cell>

                                                <!-- Editable Ringkasan -->
                                                <div class="mt-0.5">
                                                    <x-table.editable-cell 
                                                        :model-id="$b->id" 
                                                        field="ringkasan" 
                                                        type="textarea"
                                                        :value="$b->ringkasan"
                                                        placeholder="Tambah ringkasan singkat..."
                                                    >
                                                        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11px] text-slate-400' }} truncate font-normal leading-normal">{{ $b->ringkasan ?: 'Klik untuk tambah ringkasan...' }}</p>
                                                    </x-table.editable-cell>
                                                </div>

                                                @php
                                                    $kategoriOptions = $kategoriList->map(fn($k) => [
                                                        'value' => (string) $k->id,
                                                        'label' => $k->nama_kategori,
                                                        'color' => $k->kode_warna_hex ?: '#4f46e5'
                                                    ])->toArray();
                                                    $penulisOptions = $penulisList->map(fn($p) => [
                                                        'value' => (string) $p->id,
                                                        'label' => $p->nama_lengkap ?: $p->email,
                                                    ])->toArray();
                                                    $statusStyle = match($b->status_publikasi) {
                                                        'published' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                                                        'draft'     => 'bg-amber-50 text-amber-700 border-amber-200/80',
                                                        'archived'  => 'bg-slate-100 text-slate-700 border-slate-200',
                                                        default     => 'bg-slate-100 text-slate-700 border-slate-200'
                                                    };
                                                    $statusOptions = [
                                                        ['value' => 'published', 'label' => 'Published (Live)', 'color' => '#10b981'],
                                                        ['value' => 'draft', 'label' => 'Draft', 'color' => '#f59e0b'],
                                                        ['value' => 'archived', 'label' => 'Archived', 'color' => '#64748b'],
                                                    ];
                                                @endphp

                                                <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[10px] text-slate-400">
                                                    <div class="shrink-0">
                                                        <x-table.editable-cell
                                                            :model-id="$b->id"
                                                            field="kategori_id"
                                                            type="select"
                                                            :options="$kategoriOptions"
                                                            :value="(string) $b->kategori_id"
                                                        >
                                                            <span
                                                                class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-semibold tracking-normal border whitespace-nowrap hover:opacity-80' : 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border shadow-2xs whitespace-nowrap hover:scale-105' }} transition-all"
                                                                style="background-color: {{ $b->kategori->kode_warna_hex ? $b->kategori->kode_warna_hex.'15' : '#4f46e515' }}; color: {{ $b->kategori->kode_warna_hex ?: '#4f46e5' }}; border-color: {{ $b->kategori->kode_warna_hex ? $b->kategori->kode_warna_hex.'30' : '#4f46e530' }};"
                                                            >
                                                                <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ $b->kategori->kode_warna_hex ?: '#4f46e5' }}"></span>
                                                                <span>{{ $b->kategori->nama_kategori ?? 'Umum' }}</span>
                                                            </span>
                                                        </x-table.editable-cell>
                                                    </div>

                                                    <div class="inline-flex items-center gap-1 shrink-0">
                                                        <x-table.editable-cell
                                                            :model-id="$b->id"
                                                            field="status_publikasi"
                                                            type="select"
                                                            :options="$statusOptions"
                                                            :value="$b->status_publikasi"
                                                        >
                                                            @if($hp)
                                                                <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-hpanel-text whitespace-nowrap">
                                                                    <i data-lucide="{{ match($b->status_publikasi) { 'published' => 'check-circle-2', 'draft' => 'clock', default => 'x-circle' } }}" class="w-3.5 h-3.5 shrink-0 {{ match($b->status_publikasi) { 'published' => 'text-hpanel-green', 'draft' => 'text-hpanel-purple', default => 'text-hpanel-red' } }}"></i>
                                                                    <span>{{ ucfirst($b->status_publikasi) }}</span>
                                                                </span>
                                                            @else
                                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border hover:scale-105 whitespace-nowrap inline-block {{ $statusStyle }} transition-all">
                                                                    {{ $b->status_publikasi }}
                                                                </span>
                                                            @endif
                                                        </x-table.editable-cell>
                                                        <button
                                                            type="button"
                                                            wire:key="star-btn-{{ $b->id }}"
                                                            wire:click="toggleUnggulan('{{ $b->id }}')"
                                                            class="p-1 rounded-lg transition-all hover:scale-110 cursor-pointer shrink-0 {{ $b->status_unggulan ? 'text-amber-500 bg-amber-50' : 'text-slate-300 hover:text-amber-400 hover:bg-slate-100' }}"
                                                            title="{{ $b->status_unggulan ? 'Hapus dari Berita Utama' : 'Jadikan Berita Utama' }}"
                                                        >
                                                            <i data-lucide="star" class="w-3.5 h-3.5 {{ $b->status_unggulan ? 'fill-amber-400 text-amber-500' : '' }}"></i>
                                                        </button>
                                                    </div>

                                                    <div class="inline-flex items-center gap-1 shrink-0">
                                                        <x-table.editable-cell
                                                            :model-id="$b->id"
                                                            field="jumlah_dilihat"
                                                            type="number"
                                                            :value="(string) $b->jumlah_dilihat"
                                                            placeholder="0"
                                                        >
                                                            <span class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                                                <i data-lucide="eye" class="w-3.5 h-3.5 text-slate-400"></i>
                                                                <span>{{ number_format($b->jumlah_dilihat) }}</span>
                                                            </span>
                                                        </x-table.editable-cell>
                                                    </div>

                                                    <div class="shrink-0">
                                                        <x-table.editable-cell
                                                            :model-id="$b->id"
                                                            field="tanggal_publikasi"
                                                            type="date"
                                                            :value="$b->tanggal_publikasi ? \Carbon\Carbon::parse($b->tanggal_publikasi)->format('Y-m-d') : ''"
                                                            placeholder="Atur tanggal"
                                                        >
                                                            <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                                                <i data-lucide="calendar" class="w-3 h-3 text-slate-300"></i>
                                                                @if($b->tanggal_publikasi)
                                                                    <span>{{ \Carbon\Carbon::parse($b->tanggal_publikasi)->format('d M Y') }}</span>
                                                                @else
                                                                    <span class="italic">Belum terbit</span>
                                                                @endif
                                                            </span>
                                                        </x-table.editable-cell>
                                                    </div>

                                                    <div class="inline-flex items-center gap-1 min-w-0">
                                                        <i data-lucide="pen-line" class="w-3 h-3 text-slate-300 shrink-0"></i>
                                                        <x-table.editable-cell
                                                            :model-id="$b->id"
                                                            field="penulis_id"
                                                            type="select"
                                                            :options="$penulisOptions"
                                                            :value="(string) $b->penulis_id"
                                                            placeholder="Pilih penerbit"
                                                        >
                                                            <span class="truncate max-w-[120px] font-semibold text-slate-500">{{ $b->penulis->nama_lengkap ?? 'Redaksi' }}</span>
                                                        </x-table.editable-cell>
                                                    </div>

                                                    @if($b->berita_sumber_id)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border {{ $hp ? 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/20' : 'bg-violet-50 text-violet-700 border-violet-200' }} text-[10px] font-bold whitespace-nowrap">
                                                            <i data-lucide="rss" class="w-3 h-3"></i>
                                                            API: {{ $b->sumberIntegrasi?->nama ?? 'Sumber dihapus' }}
                                                        </span>
                                                    @endif

                                                    <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                                        <i data-lucide="clock" class="w-3 h-3 text-slate-300"></i>
                                                        <span>{{ $b->estimasi_menit_baca }} mnt</span>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </x-table.td>

                                    <!-- Actions -->
                                    <x-table.td align="right" compact class="whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-0.5">
                                            <!-- Quick Preview Modal -->
                                            <x-table.action-btn 
                                                size="sm"
                                                variant="info" 
                                                icon="eye" 
                                                loading-target="bukaModalPratinjau('{{ $b->id }}')"
                                                wire:click="bukaModalPratinjau('{{ $b->id }}')" 
                                                title="Pratinjau Cepat" 
                                            />

                                            <!-- Edit Button -->
                                            <x-table.action-btn 
                                                size="sm"
                                                variant="indigo" 
                                                icon="edit-3" 
                                                href="{{ route('admin.berita.edit', $b->id) }}" 
                                                wire:navigate
                                                title="Edit Berita" 
                                            />

                                            <!-- Delete Button -->
                                            <x-table.action-btn 
                                                size="sm"
                                                variant="danger" 
                                                icon="trash-2" 
                                                loading-target="konfirmasiHapus('{{ $b->id }}')"
                                                wire:click="konfirmasiHapus('{{ $b->id }}')" 
                                                title="Hapus Berita" 
                                            />

                                            <!-- Aksi Lainnya -->
                                            <div
                                                x-data="{
                                                    buka: false,
                                                    top: 0,
                                                    left: 0,
                                                    toggle() {
                                                        if (this.buka) { this.buka = false; return; }
                                                        const r = this.$refs.trigger.getBoundingClientRect();
                                                        const w = 192, h = 138;
                                                        this.left = Math.min(Math.max(8, r.right - w), window.innerWidth - w - 8);
                                                        this.top = (r.bottom + 6 + h > window.innerHeight - 8)
                                                            ? Math.max(8, r.top - h - 6)
                                                            : r.bottom + 6;
                                                        this.buka = true;
                                                    },
                                                }"
                                                @scroll.window.capture="buka = false"
                                                @resize.window="buka = false"
                                                @keydown.escape.window="buka = false"
                                                class="relative inline-block"
                                            >
                                                <button
                                                    type="button"
                                                    x-ref="trigger"
                                                    @click.stop="toggle()"
                                                    class="relative inline-flex items-center justify-center border p-1.5 rounded-lg transition-all duration-150 cursor-pointer active:scale-95 {{ $hp ? 'bg-white text-hpanel-purple border-gray-200 hover:bg-gray-50 hover:border-hpanel-purple' : 'bg-slate-100 text-slate-600 border-slate-200/80 hover:bg-slate-200 hover:text-slate-900' }}"
                                                    aria-haspopup="menu"
                                                    :aria-expanded="buka"
                                                    title="Aksi Lainnya"
                                                >
                                                    <i data-lucide="more-horizontal" class="w-4 h-4 shrink-0"></i>
                                                </button>

                                                <template x-teleport="body">
                                                    <div
                                                        x-show="buka"
                                                        x-cloak
                                                        x-transition
                                                        role="menu"
                                                        @click.outside="buka = false"
                                                        :style="`position: fixed; top: ${top}px; left: ${left}px; width: 12rem;`"
                                                        class="z-[100] p-1 rounded-xl bg-white border {{ $hp ? 'border-gray-200 shadow-lg' : 'border-slate-200 shadow-lg' }}"
                                                    >
                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                            wire:click="bukaRiwayatAi('{{ $b->id }}')"
                                                            @click="buka = false"
                                                            class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer {{ $hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-600 hover:bg-slate-50' }}"
                                                        >
                                                            <i data-lucide="history" class="w-3.5 h-3.5 shrink-0 opacity-70"></i>
                                                            <span class="flex-1 text-left">Riwayat Tulis Ulang AI</span>
                                                        </button>

                                                        <a
                                                            role="menuitem"
                                                            href="{{ route('berita.detail', $b->slug) }}"
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            @click="buka = false"
                                                            class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer {{ $hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-600 hover:bg-slate-50' }}"
                                                        >
                                                            <i data-lucide="external-link" class="w-3.5 h-3.5 shrink-0 opacity-70"></i>
                                                            <span class="flex-1 text-left">Buka Halaman Publik</span>
                                                        </a>

                                                        <a
                                                            role="menuitem"
                                                            href="{{ route('admin.berita.broadcast', ['berita' => $b->id]) }}"
                                                            wire:navigate
                                                            @click="buka = false"
                                                            class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer {{ $hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-600 hover:bg-slate-50' }}"
                                                        >
                                                            <i data-lucide="message-circle" class="w-3.5 h-3.5 shrink-0 opacity-70"></i>
                                                            <span class="flex-1 text-left">Broadcast WhatsApp</span>
                                                        </a>

                                                        <button
                                                            type="button"
                                                            role="menuitem"
                                                            wire:click="duplikatBerita('{{ $b->id }}')"
                                                            @click="buka = false"
                                                            class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer {{ $hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-600 hover:bg-slate-50' }}"
                                                        >
                                                            <i data-lucide="copy" class="w-3.5 h-3.5 shrink-0 opacity-70"></i>
                                                            <span class="flex-1 text-left">Duplikasi Berita</span>
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </x-table.td>
                                </x-table.tr>
                            @empty
                                <x-table.empty 
                                    colspan="3" 
                                    icon="newspaper" 
                                    title="Tidak ada artikel berita ditemukan" 
                                    description="Coba sesuaikan kata kunci pencarian atau reset filter untuk menampilkan data berita lainnya."
                                    reset-action="resetSemuaFilter"
                                    reset-text="Reset Semua Filter"
                                />
                            @endforelse
                        </x-table.tbody>
                    </x-table.table>

                    <!-- Pagination -->
                    <div class="{{ $hp ? 'px-5 py-3 border-t border-gray-100 bg-white' : 'px-6 py-4 border-t border-slate-100 bg-slate-50/50' }}">
                        {{ $beritaList->links() }}
                    </div>
                </x-table.card>

            @else
                <!-- GRID / CARDS VIEW -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    @forelse($beritaList as $b)
                        <div wire:key="grid-berita-{{ $b->id }}" class="{{ $hp ? 'bg-white border border-gray-200/90 rounded-2xl overflow-hidden shadow-[0_1px_3px_rgba(0,0,0,0.02)] hover:border-gray-300 transition-colors flex flex-col group' : 'bg-white border border-slate-200/80 rounded-3xl overflow-hidden shadow-xs hover:shadow-lg hover:border-indigo-200 transition-all flex flex-col group' }} {{ in_array($b->id, $selectedBerita) ? ($hp ? 'ring-2 ring-hpanel-purple' : 'ring-2 ring-indigo-500') : '' }}">
                            <!-- Image Cover with Badges -->
                            <div class="{{ $hp ? 'relative h-44 bg-gray-100 overflow-hidden' : 'relative h-48 bg-slate-100 overflow-hidden' }}">
                                <a href="{{ route('berita.detail', $b->slug) }}" target="_blank" rel="noopener" class="block w-full h-full" title="Buka artikel di portal">
                                    <img 
                                        src="{{ $b->gambar_url }}" 
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" 
                                        alt="{{ $b->judul }}"
                                        onerror="this.src='https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=600'"
                                    >
                                </a>
                                
                                <!-- Top Bar Overlay -->
                                <div class="absolute top-3 inset-x-3 flex items-center justify-between pointer-events-auto">
                                    <span 
                                        class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[11px] font-semibold backdrop-blur-md bg-white/95 border border-gray-200/90 shadow-sm' : 'px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider backdrop-blur-md bg-white/90 shadow-xs' }}"
                                        style="color: {{ $b->kategori->kode_warna_hex ?: '#4f46e5' }};"
                                    >
                                        {{ $b->kategori->nama_kategori ?? 'Umum' }}
                                    </span>

                                    <div class="flex items-center gap-1.5">
                                        <button 
                                            type="button" 
                                            wire:click="toggleUnggulan('{{ $b->id }}')" 
                                            class="w-8 h-8 rounded-full backdrop-blur-md transition-transform active:scale-90 flex items-center justify-center shadow-xs cursor-pointer {{ $b->status_unggulan ? 'bg-amber-400 text-slate-900' : 'bg-white/80 text-slate-400 hover:text-amber-500' }}"
                                            title="Toggle Berita Utama"
                                        >
                                            <i data-lucide="star" class="w-4 h-4 {{ $b->status_unggulan ? 'fill-slate-900' : '' }}"></i>
                                        </button>

                                        <input 
                                            type="checkbox" 
                                            wire:model.live="selectedBerita" 
                                            value="{{ $b->id }}" 
                                            class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-5 h-5 rounded-lg text-indigo-600 focus:ring-indigo-500 cursor-pointer shadow-xs' }}"
                                        >
                                    </div>
                                </div>

                                <!-- Status Badge Bottom-Left -->
                                <div class="absolute bottom-3 left-3">
                                    @php
                                        $gridStatusClass = match($b->status_publikasi) {
                                            'published' => 'bg-emerald-500 text-white',
                                            'draft'     => 'bg-amber-500 text-white',
                                            'archived'  => 'bg-slate-700 text-white',
                                            default     => 'bg-slate-600 text-white'
                                        };
                                        $gridDotClass = match($b->status_publikasi) {
                                            'published' => 'bg-hpanel-green',
                                            'draft'     => 'bg-hpanel-purple',
                                            default     => 'bg-hpanel-red'
                                        };
                                    @endphp
                                    @if($hp)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-white/95 backdrop-blur-md border border-gray-200/90 shadow-sm text-hpanel-text">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $gridDotClass }}"></span>
                                            {{ ucfirst($b->status_publikasi) }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider shadow-xs {{ $gridStatusClass }}">
                                            {{ $b->status_publikasi }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Card Body -->
                            <div class="{{ $hp ? 'p-4 flex-1 flex flex-col justify-between space-y-3' : 'p-5 flex-1 flex flex-col justify-between space-y-4' }}">
                                <div class="{{ $hp ? 'space-y-1.5' : 'space-y-2' }}">
                                    <a href="{{ route('admin.berita.edit', $b->id) }}" wire:navigate class="block">
                                        <h3 class="{{ $hp ? 'font-semibold text-hpanel-text text-[15px] leading-snug line-clamp-2 hover:text-hpanel-purple transition-colors' : 'font-black text-slate-900 text-base leading-snug line-clamp-2 hover:text-indigo-600 transition-colors' }}">
                                            {{ $b->judul }}
                                        </h3>
                                    </a>
                                    <p class="{{ $hp ? 'text-[12.5px] text-hpanel-muted line-clamp-2 leading-relaxed' : 'text-xs text-slate-500 line-clamp-2 leading-relaxed' }}">{{ $b->ringkasan }}</p>
                                    @if($b->berita_sumber_id)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border {{ $hp ? 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/20' : 'bg-violet-50 text-violet-700 border-violet-200' }} text-[10px] font-bold">
                                            <i data-lucide="rss" class="w-3 h-3"></i>
                                            API: {{ $b->sumberIntegrasi?->nama ?? 'Sumber dihapus' }}
                                        </span>
                                    @endif
                                </div>

                                <div class="{{ $hp ? 'pt-3 border-t border-gray-100 flex items-center justify-between text-[11.5px] text-hpanel-muted' : 'pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400' }}">
                                    <div class="flex items-center gap-2">
                                        <div class="{{ $hp ? 'w-6 h-6 rounded-full bg-hpanel-purpleLight text-hpanel-purple font-semibold text-[10px]' : 'w-6 h-6 rounded-full bg-slate-200 text-slate-700 font-black text-[10px]' }} flex items-center justify-center uppercase">
                                            {{ substr($b->penulis->nama_lengkap ?? 'R', 0, 1) }}
                                        </div>
                                        <span class="{{ $hp ? 'font-medium text-hpanel-text truncate max-w-[120px]' : 'font-bold text-slate-700 truncate max-w-[120px]' }}">{{ $b->penulis->nama_lengkap ?? 'Redaksi' }}</span>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <span class="flex items-center gap-1">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>{{ number_format($b->jumlah_dilihat) }}</span>
                                        </span>
                                        <span>{{ \Carbon\Carbon::parse($b->tanggal_publikasi ?? $b->dibuat_pada)->format('d M Y') }}</span>
                                    </div>
                                </div>

                                <!-- Card Actions -->
                                <div class="grid grid-cols-5 gap-1.5 pt-2">
                                    <button 
                                        type="button" 
                                        wire:click="bukaModalPratinjau('{{ $b->id }}')" 
                                        class="{{ $hp ? 'py-1.5 rounded-lg bg-white border border-gray-200 text-hpanel-muted hover:text-hpanel-purple hover:border-hpanel-purple/50 text-[12px] font-medium' : 'py-2 rounded-xl bg-slate-100 hover:bg-cyan-50 hover:text-cyan-600 text-slate-600 font-bold text-xs' }} transition-colors flex items-center justify-center gap-1 cursor-pointer" 
                                        title="Pratinjau"
                                    >
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <button 
                                        type="button" 
                                        wire:click="bukaRiwayatAi('{{ $b->id }}')" 
                                        class="{{ $hp ? 'py-1.5 rounded-lg bg-white border border-gray-200 text-hpanel-muted hover:text-hpanel-purple hover:border-hpanel-purple/50 text-[12px] font-medium' : 'py-2 rounded-xl bg-slate-100 hover:bg-cyan-50 hover:text-cyan-600 text-slate-600 font-bold text-xs' }} transition-colors flex items-center justify-center gap-1 cursor-pointer" 
                                        title="Riwayat Tulis Ulang AI"
                                    >
                                        <i data-lucide="history" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <a 
                                        href="{{ route('berita.detail', $b->slug) }}" 
                                        target="_blank" 
                                        rel="noopener noreferrer"
                                        class="{{ $hp ? 'py-1.5 rounded-lg bg-white border border-gray-200 text-hpanel-muted hover:text-hpanel-purple hover:border-hpanel-purple/50 text-[12px] font-medium' : 'py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-600 text-slate-600 font-bold text-xs' }} transition-colors flex items-center justify-center gap-1 cursor-pointer" 
                                        title="Halaman Web"
                                    >
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                    </a>

                                    <a 
                                        href="{{ route('admin.berita.broadcast', ['berita' => $b->id]) }}" 
                                        wire:navigate
                                        class="{{ $hp ? 'py-1.5 rounded-lg bg-white border border-gray-200 text-hpanel-muted hover:text-emerald-600 hover:border-emerald-200 text-[12px] font-medium' : 'py-2 rounded-xl bg-slate-100 hover:bg-emerald-50 hover:text-emerald-600 text-slate-600 font-bold text-xs' }} transition-colors flex items-center justify-center gap-1 cursor-pointer" 
                                        title="Broadcast WhatsApp"
                                    >
                                        <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                                    </a>

                                    <a 
                                        href="{{ route('admin.berita.edit', $b->id) }}" 
                                        wire:navigate
                                        class="{{ $hp ? 'py-1.5 rounded-lg bg-hpanel-purpleLight border border-[var(--cms-border-light)] text-hpanel-purple hover:bg-hpanel-purple/10 text-[12px] font-semibold' : 'py-2 rounded-xl bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-700 font-bold text-xs' }} transition-all flex items-center justify-center gap-1 cursor-pointer" 
                                        title="Edit"
                                    >
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        <span>Edit</span>
                                    </a>

                                    <button 
                                        type="button" 
                                        wire:click="konfirmasiHapus('{{ $b->id }}')" 
                                        class="{{ $hp ? 'py-1.5 rounded-lg bg-white border border-gray-200 text-hpanel-muted hover:text-hpanel-red hover:border-rose-200 text-[12px] font-medium' : 'py-2 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-400 font-bold text-xs' }} transition-colors flex items-center justify-center cursor-pointer" 
                                        title="Hapus"
                                    >
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="{{ $hp ? 'col-span-full py-16 text-center bg-white border border-gray-200/90 rounded-2xl' : 'col-span-full py-16 text-center text-slate-400 bg-white border border-slate-200/80 rounded-3xl' }}">
                            <i data-lucide="newspaper" class="w-10 h-10 text-slate-300 mx-auto mb-3"></i>
                            <h3 class="{{ $hp ? 'text-sm font-semibold text-hpanel-text' : 'text-sm font-black text-slate-800' }}">Tidak ada artikel berita</h3>
                            <p class="{{ $hp ? 'text-xs text-gray-500 mt-1' : 'text-xs text-slate-400 mt-1' }}">Coba sesuaikan filter atau tambahkan artikel berita baru.</p>
                        </div>
                    @endforelse
                </div>

                <!-- Pagination for Grid -->
                <x-table.card padding="p-4">
                    {{ $beritaList->links() }}
                </x-table.card>
            @endif

        </div>

    <!-- ========================================================= -->
    <!-- MODAL 1: QUICK LIVE PREVIEW (FULLSCREEN)                  -->
    <!-- ========================================================= -->
    @if($tampilkanModalPratinjau && $pratinjauBerita)
        @php
            $statusPratinjau = (string) $pratinjauBerita->status_publikasi;
            $labelStatusPratinjau = match ($statusPratinjau) {
                'published' => 'Terbit',
                'draft' => 'Draf',
                default => $statusPratinjau !== '' ? ucfirst($statusPratinjau) : 'Tanpa Status',
            };
            $kelasStatusPratinjau = match ($statusPratinjau) {
                'published' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'draft' => 'bg-amber-50 text-amber-700 border-amber-200',
                default => 'bg-slate-100 text-slate-600 border-slate-200',
            };
            $ikonStatusPratinjau = match ($statusPratinjau) {
                'published' => 'check-circle-2',
                'draft' => 'clock',
                default => 'circle',
            };
            $warnaKategoriPratinjau = $pratinjauBerita->kategori->kode_warna_hex ?? null;
            $namaPenulisPratinjau = $pratinjauBerita->penulis->nama_lengkap ?? 'Redaksi';
            $inisialPenulisPratinjau = collect(explode(' ', $namaPenulisPratinjau))
                ->filter()
                ->take(2)
                ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
                ->implode('');
            $tanggalPratinjau = \Carbon\Carbon::parse($pratinjauBerita->tanggal_publikasi ?? $pratinjauBerita->dibuat_pada)
                ->timezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('d F Y, H:i');
        @endphp
        <x-ui.dialog
            fullscreen
            title="Pratinjau Cepat Berita"
            subtitle="Simulasi tampilan artikel pada portal publik"
            on-close="tutupModalPratinjau"
            body-class="bg-slate-100 px-4 sm:px-6 py-6 sm:py-10"
            x-on:keydown.escape.window="$wire.tutupModalPratinjau()"
        >
            <div class="mx-auto w-full max-w-3xl">
                <article class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-900/5 shadow-[0_12px_40px_rgba(15,23,42,0.07)]">
                    <figure>
                        <img
                            src="{{ $pratinjauBerita->gambar_url }}"
                            alt="{{ $pratinjauBerita->judul }}"
                            class="h-56 w-full object-cover sm:h-80"
                        >
                        @if($pratinjauBerita->keterangan_gambar)
                            <figcaption class="border-b border-slate-100 bg-slate-50/70 px-5 py-3 text-center text-[11.5px] italic text-slate-500 sm:px-10">
                                {{ $pratinjauBerita->keterangan_gambar }}
                            </figcaption>
                        @endif
                    </figure>

                    <div class="px-5 py-7 sm:px-10 sm:py-9">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                style="background-color: {{ $warnaKategoriPratinjau ? $warnaKategoriPratinjau.'15' : '#4f46e515' }}; color: {{ $warnaKategoriPratinjau ?: '#4f46e5' }}; border-color: {{ $warnaKategoriPratinjau ? $warnaKategoriPratinjau.'30' : '#4f46e530' }};"
                            >
                                <i data-lucide="tag" class="w-3 h-3"></i>
                                {{ $pratinjauBerita->kategori->nama_kategori ?? 'Umum' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold {{ $kelasStatusPratinjau }}">
                                <i data-lucide="{{ $ikonStatusPratinjau }}" class="w-3 h-3"></i>
                                {{ $labelStatusPratinjau }}
                            </span>
                            @if($pratinjauBerita->status_unggulan)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">
                                    <i data-lucide="star" class="w-3 h-3"></i>
                                    Berita Utama
                                </span>
                            @endif
                        </div>

                        <h1 class="mt-4 text-[24px] font-bold leading-snug tracking-tight text-slate-900 sm:text-[32px]">
                            {{ $pratinjauBerita->judul }}
                        </h1>

                        @if(trim((string) $pratinjauBerita->ringkasan) !== '')
                            <p class="mt-3 text-[14px] leading-relaxed text-slate-500 sm:text-[15px]">
                                {{ $pratinjauBerita->ringkasan }}
                            </p>
                        @endif

                        <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3 border-y border-slate-100 py-4">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[12px] font-bold text-slate-600">{{ $inisialPenulisPratinjau ?: 'R' }}</span>
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-semibold text-slate-800">{{ $namaPenulisPratinjau }}</p>
                                    <p class="text-[11px] text-slate-400">Penulis</p>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-[12px] text-slate-500">
                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                                {{ $tanggalPratinjau }} WIB
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-[12px] text-slate-500">
                                <i data-lucide="eye" class="w-3.5 h-3.5 text-slate-400"></i>
                                {{ number_format($pratinjauBerita->jumlah_dilihat) }} pembaca
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-[12px] text-slate-500">
                                <i data-lucide="clock-3" class="w-3.5 h-3.5 text-slate-400"></i>
                                {{ $pratinjauBerita->estimasi_menit_baca }} menit baca
                            </span>
                        </div>

                        <div class="mt-6 text-[14.5px] leading-[1.75] text-slate-700
                            [&_p]:mb-4 [&_p:last-child]:mb-0
                            [&_h2]:mb-3 [&_h2]:mt-7 [&_h2]:text-[19px] [&_h2]:font-bold [&_h2]:leading-snug [&_h2]:text-slate-900
                            [&_h3]:mb-2 [&_h3]:mt-6 [&_h3]:text-[16px] [&_h3]:font-bold [&_h3]:text-slate-900
                            [&_ul]:mb-4 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:mb-4 [&_ol]:list-decimal [&_ol]:pl-5 [&_li]:mb-1
                            [&_blockquote]:my-5 [&_blockquote]:border-l-4 [&_blockquote]:border-hpanel-purple/40 [&_blockquote]:bg-slate-50 [&_blockquote]:py-3 [&_blockquote]:pl-4 [&_blockquote]:pr-4 [&_blockquote]:italic [&_blockquote]:text-slate-600
                            [&_a]:font-medium [&_a]:text-hpanel-purple [&_a]:underline
                            [&_img]:my-5 [&_img]:w-full [&_img]:rounded-xl
                            [&_strong]:font-semibold [&_strong]:text-slate-900
                            [&_figure]:my-5 [&_figcaption]:mt-2 [&_figcaption]:text-center [&_figcaption]:text-[11.5px] [&_figcaption]:italic [&_figcaption]:text-slate-400">
                            {!! $pratinjauBerita->isi_konten_html !!}
                        </div>
                    </div>
                </article>
            </div>

            <x-slot:footer>
                <div class="mx-auto flex w-full max-w-3xl flex-wrap items-center justify-between gap-3">
                    <a
                        href="{{ route('berita.detail', $pratinjauBerita->slug) }}"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-hpanel-purple hover:underline"
                    >
                        <i data-lucide="external-link" class="w-4 h-4"></i>
                        <span>Buka Halaman Web Lengkap</span>
                    </a>

                    <div class="flex items-center gap-3">
                        <span class="hidden items-center gap-1.5 text-[11.5px] text-slate-400 sm:inline-flex">
                            <kbd class="rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-sans text-[10.5px] font-semibold text-slate-500">Esc</kbd>
                            untuk menutup
                        </span>
                        <button
                            type="button"
                            wire:click="tutupModalPratinjau"
                            class="h-9 cursor-pointer rounded-lg bg-hpanel-purple px-4 text-[13px] font-semibold text-white transition-colors hover:bg-hpanel-purpleHover"
                        >
                            Tutup Pratinjau
                        </button>
                    </div>
                </div>
            </x-slot:footer>
        </x-ui.dialog>
    @endif

    <!-- ========================================================= -->
    <!-- MODAL 2: TAMBAH KATEGORI BARU CEPAT                       -->
    <!-- ========================================================= -->
    @if($tampilkanModalKategori)
        <x-ui.dialog
            title="Tambah Kategori Baru"
            subtitle="Buat klasifikasi berita baru langsung"
            max-width="max-w-[520px]"
            on-close="tutupModalTambahKategori">
                <form wire:submit.prevent="simpanKategoriBaru" class="space-y-4">
                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Nama Kategori *</label>
                        <input 
                            type="text" 
                            wire:model="kategoriBaruNama" 
                            placeholder="Contoh: Liputan Khusus, Pengda..." 
                            class="{{ $hp ? 'w-full h-10 px-3.5 bg-white border border-gray-200/90 text-hpanel-text rounded-xl text-[13.5px] font-normal placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'w-full px-4 py-3 bg-slate-50 border border-slate-200 text-slate-800 rounded-2xl text-xs font-bold focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500' }}"
                        >
                        @error('kategoriBaruNama') <span class="{{ $hp ? 'text-[11.5px] text-hpanel-red mt-1 block font-medium' : 'text-xs text-rose-600 mt-1 block font-bold' }}">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Warna Aksen Kategori *</label>
                        <div class="flex items-center gap-3">
                            <input 
                                type="color" 
                                wire:model.live="kategoriBaruWarna" 
                                class="{{ $hp ? 'w-10 h-9 rounded-lg border border-gray-200/90 p-1 cursor-pointer bg-white' : 'w-12 h-10 rounded-xl border border-slate-200 p-1 cursor-pointer bg-white' }}"
                            >
                            <input 
                                type="text" 
                                wire:model="kategoriBaruWarna" 
                                placeholder="#4f46e5" 
                                class="{{ $hp ? 'flex-1 h-9 px-3.5 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[13px] font-mono' : 'flex-1 px-4 py-2.5 bg-slate-50 border border-slate-200 text-slate-800 rounded-2xl text-xs font-mono font-bold uppercase' }}"
                            >
                        </div>
                        @error('kategoriBaruWarna') <span class="{{ $hp ? 'text-[11.5px] text-hpanel-red mt-1 block font-medium' : 'text-xs text-rose-600 mt-1 block font-bold' }}">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-5">
                        <button 
                            type="button" 
                            wire:click="tutupModalTambahKategori" 
                            class="{{ $hp ? 'h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px]' : 'px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider' }} transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="{{ $hp ? 'h-9 px-4 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] shadow-sm' : 'px-6 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs uppercase tracking-wider shadow-md shadow-indigo-600/20' }} transition-all cursor-pointer"
                        >
                            Simpan Kategori
                        </button>
                    </div>
                </form>
        </x-ui.dialog>
    @endif

    <!-- ========================================================= -->
    <!-- MODAL 2B: KELOLA KATEGORI (EDIT & HAPUS)                  -->
    <!-- ========================================================= -->
    @if($tampilkanModalKelolaKategori)
        <x-ui.dialog
            wire:key="modal-kelola-kategori"
            title="Kelola Kategori Berita"
            subtitle="Ubah nama/warna kategori atau hapus kategori yang tidak dipakai."
            max-width="max-w-[640px]"
            on-close="tutupModalKelolaKategori"
            body-class="px-5 py-4"
        >
            <div class="space-y-3">
                @if($pesanKelolaKategori)
                    <div class="flex items-start gap-2.5 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800">
                        <i data-lucide="check-circle" class="w-4 h-4 mt-0.5 shrink-0"></i>
                        <p class="text-[12.5px] font-medium">{{ $pesanKelolaKategori }}</p>
                    </div>
                @endif

                @if($errorKelolaKategori)
                    <div class="flex items-start gap-2.5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700">
                        <i data-lucide="alert-circle" class="w-4 h-4 mt-0.5 shrink-0"></i>
                        <p class="text-[12.5px] font-medium">{{ $errorKelolaKategori }}</p>
                    </div>
                @endif

                <div class="rounded-xl border border-gray-200 divide-y divide-gray-100 overflow-hidden">
                    @forelse($kategoriList as $k)
                        @if($editKategoriId === $k->id)
                            <form wire:key="edit-kat-{{ $k->id }}" wire:submit.prevent="simpanEditKategori" class="p-3 bg-gray-50/80 space-y-2">
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        wire:model.live="editKategoriWarna"
                                        class="w-9 h-9 rounded-lg border border-gray-200 p-0.5 bg-white cursor-pointer shrink-0"
                                        title="Warna aksen kategori"
                                    >
                                    <input
                                        type="text"
                                        wire:model="editKategoriNama"
                                        placeholder="Nama kategori"
                                        class="flex-1 min-w-0 h-9 px-3 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[13px] font-medium placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10"
                                    >
                                    <button
                                        type="submit"
                                        wire:loading.attr="disabled"
                                        class="h-9 px-3 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[12.5px] shadow-sm transition-colors cursor-pointer shrink-0 disabled:opacity-60"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="batalEditKategori"
                                        class="h-9 px-3 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[12.5px] transition-colors cursor-pointer shrink-0"
                                    >
                                        Batal
                                    </button>
                                </div>
                                @error('editKategoriNama') <span class="block text-[11.5px] text-rose-600 font-medium">{{ $message }}</span> @enderror
                                @error('editKategoriWarna') <span class="block text-[11.5px] text-rose-600 font-medium">{{ $message }}</span> @enderror
                            </form>
                        @elseif($hapusKategoriId === $k->id)
                            <div wire:key="hapus-kat-{{ $k->id }}" class="p-3 bg-rose-50/70 space-y-2.5">
                                <div class="flex items-start gap-2.5">
                                    <i data-lucide="alert-triangle" class="w-4 h-4 mt-0.5 shrink-0 text-rose-600"></i>
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-semibold text-rose-900">Hapus kategori "{{ $hapusKategoriNama }}"?</p>
                                        <p class="text-[12px] text-rose-700 mt-0.5">
                                            @if($hapusKategoriJumlah > 0)
                                                Kategori ini masih dipakai {{ $hapusKategoriJumlah }} artikel berita. Pindahkan artikelnya terlebih dahulu sebelum menghapus.
                                            @else
                                                Tindakan ini permanen dan tidak dapat dibatalkan.
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        wire:click="batalHapusKategori"
                                        class="h-8 px-3 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[12px] transition-colors cursor-pointer"
                                    >
                                        Batalkan
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="hapusKategori"
                                        @disabled($hapusKategoriJumlah > 0)
                                        class="h-8 px-3 rounded-lg bg-hpanel-red hover:brightness-95 text-white font-semibold text-[12px] shadow-sm transition-all cursor-pointer inline-flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        <span>Ya, Hapus</span>
                                    </button>
                                </div>
                            </div>
                        @else
                            <div wire:key="row-kat-{{ $k->id }}" class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-gray-50/70 transition-colors">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0 ring-1 ring-black/5" style="background-color: {{ $k->kode_warna_hex ?: '#4f46e5' }}"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-semibold text-hpanel-text truncate">{{ $k->nama_kategori }}</p>
                                    <p class="text-[11.5px] text-hpanel-muted truncate">{{ $k->berita_count }} artikel &middot; {{ $k->slug }}</p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="mulaiEditKategori('{{ $k->id }}')"
                                    title="Edit kategori"
                                    class="w-7 h-7 rounded-md text-gray-400 hover:text-hpanel-purple hover:bg-hpanel-purpleLight/40 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                                >
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                </button>
                                <button
                                    type="button"
                                    wire:click="konfirmasiHapusKategori('{{ $k->id }}')"
                                    title="Hapus kategori"
                                    class="w-7 h-7 rounded-md text-gray-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                                >
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        @endif
                    @empty
                        <div class="px-4 py-8 text-center">
                            <i data-lucide="tags" class="w-6 h-6 mx-auto text-gray-300"></i>
                            <p class="text-[13px] text-hpanel-muted mt-2">Belum ada kategori. Tambahkan lewat tombol "+ Kategori Baru".</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <x-slot:footer>
                <div class="flex items-center justify-between gap-2.5">
                    <p class="text-[12px] text-hpanel-muted">{{ $kategoriList->count() }} kategori terdaftar</p>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="bukaModalTambahKategori"
                            class="h-9 px-3 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-purple font-semibold text-[12.5px] transition-colors cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Kategori Baru</span>
                        </button>
                        <button
                            type="button"
                            wire:click="tutupModalKelolaKategori"
                            class="h-9 px-4 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[12.5px] shadow-sm transition-colors cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </x-slot:footer>
        </x-ui.dialog>
    @endif

    <!-- ========================================================= -->
    <!-- MODAL 3: BULK TULIS ULANG AI DENGAN GAYA BAHASA           -->
    <!-- ========================================================= -->
    @if($tampilkanModalTagAi)
        <x-ui.dialog
            wire:key="modal-tag-ai"
            title="Bulk Tag AI"
            subtitle="Ekstrak Personal, Wilayah, Instansi, Organisasi/Kelompok, dan Kegiatan dari judul & isi artikel."
            max-width="max-w-[640px]"
            on-close="tutupModalTagAi"
            body-class="px-6 py-5"
        >
            <div class="space-y-5">
                @php
                    $statusTag = (string) ($infoBatchTagAi['status'] ?? '');
                    $sedangBerjalanTag = in_array($statusTag, ['menunggu', 'memproses'], true);
                    $persenTag = ($infoBatchTagAi['total'] ?? 0) > 0
                        ? min(100, (int) round(($infoBatchTagAi['diproses'] ?? 0) / $infoBatchTagAi['total'] * 100))
                        : 0;
                @endphp

                {{-- STEP 1: PENGATURAN --}}
                @if(empty($infoBatchTagAi))
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-semibold border border-emerald-200">
                            <i data-lucide="newspaper" class="w-3 h-3"></i>
                            {{ number_format($tagAiTotalPilihan) }} artikel dipilih
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                            <i data-lucide="cpu" class="w-3 h-3 text-hpanel-muted"></i>
                            {{ $tagAiModel }}
                        </span>
                    </div>

                    @if($tagAiDilewati > 0)
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11.5px] text-amber-800">
                            {{ $tagAiDilewati }} artikel lainnya tidak diproses karena melebihi batas {{ \App\Livewire\Backend\Berita\BeritaKelola::BATAS_TAG_AI }} artikel per sesi. Jalankan ulang untuk sisanya.
                        </div>
                    @endif

                    <div>
                        <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Kelompok Tag</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach(\App\Models\Content\Berita::JENIS_TAG as $jenisTag => $labelTag)
                                <div class="flex items-center gap-2 p-2.5 rounded-xl border border-gray-200 bg-gray-50/70">
                                    <span class="w-6 h-6 rounded-lg bg-white border border-gray-200 flex items-center justify-center shrink-0">
                                        <i data-lucide="{{ match($jenisTag) { 'person' => 'user', 'kota' => 'map-pin', 'instansi' => 'landmark', 'organisasi' => 'users', default => 'calendar' } }}" class="w-3 h-3 text-emerald-600"></i>
                                    </span>
                                    <span class="text-[12px] font-semibold text-hpanel-text">{{ $labelTag }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <p class="text-[11.5px] text-hpanel-muted leading-relaxed flex items-start gap-2">
                        <i data-lucide="info" class="w-3.5 h-3.5 shrink-0 mt-0.5 text-emerald-600"></i>
                        <span>Tag lama dipertahankan. AI hanya menambahkan entitas baru yang belum ada, maksimum 8 tag per kelompok. Hanya entitas yang benar-benar disebut pada teks yang diambil.</span>
                    </p>

                    <p class="text-[11.5px] text-hpanel-muted leading-relaxed flex items-start gap-2">
                        <i data-lucide="layers" class="w-3.5 h-3.5 shrink-0 mt-0.5 text-emerald-600"></i>
                        <span>Artikel diproses melalui antrean latar belakang per artikel. Halaman boleh ditutup; progres tersimpan dan bisa dibuka lagi lewat tombol Tag AI.</span>
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-1">
                        <button
                            type="button"
                            wire:click="tutupModalTagAi"
                            class="h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="mulaiBatchTagAi"
                            wire:loading.attr="disabled"
                            wire:target="mulaiBatchTagAi"
                            class="h-9 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-wait text-white font-semibold text-[13px] shadow-sm transition-all cursor-pointer inline-flex items-center gap-2"
                        >
                            <i data-lucide="tags" class="w-4 h-4"></i>
                            <span wire:loading.remove wire:target="mulaiBatchTagAi">Mulai Tag AI</span>
                            <span wire:loading wire:target="mulaiBatchTagAi">Menjadwalkan...</span>
                        </button>
                    </div>
                @endif

                {{-- STEP 2: PROGRES --}}
                @if(!empty($infoBatchTagAi) && $sedangBerjalanTag)
                    <div wire:poll.3s="cekStatusBatchTagAi" class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[11px] font-semibold border border-emerald-200">
                                <i data-lucide="{{ $statusTag === 'menunggu' ? 'clock' : 'loader-2' }}" class="w-3 h-3 {{ $statusTag === 'memproses' ? 'animate-spin' : '' }}"></i>
                                {{ $infoBatchTagAi['status_label'] }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                                <i data-lucide="cpu" class="w-3 h-3 text-hpanel-muted"></i>
                                {{ $infoBatchTagAi['model'] }}
                            </span>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <p class="text-[12.5px] font-semibold text-hpanel-text">
                                    {{ $statusTag === 'menunggu' ? 'Menunggu antrean' : 'Memproses' }} {{ $infoBatchTagAi['diproses'] }} / {{ $infoBatchTagAi['total'] }} artikel
                                </p>
                                <span class="text-[12px] font-bold text-emerald-600">{{ $persenTag }}%</span>
                            </div>
                            <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-full transition-all duration-300" style="width: {{ $persenTag }}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-emerald-600">Berhasil</p>
                                <p class="text-xl font-black text-emerald-800">{{ $infoBatchTagAi['berhasil'] }}</p>
                            </div>
                            <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-rose-500">Gagal</p>
                                <p class="text-xl font-black text-rose-700">{{ $infoBatchTagAi['gagal'] }}</p>
                            </div>
                        </div>

                        @if(!empty($infoBatchTagAi['log']))
                            <div class="max-h-40 overflow-y-auto space-y-1.5 pr-1">
                                @foreach(array_slice($infoBatchTagAi['log'], -6) as $log)
                                    <div class="flex items-start gap-2 text-[11.5px]">
                                        <i data-lucide="{{ $log['status'] === 'berhasil' ? 'check-circle-2' : 'x-circle' }}" class="w-3.5 h-3.5 shrink-0 mt-0.5 {{ $log['status'] === 'berhasil' ? 'text-emerald-500' : 'text-rose-500' }}"></i>
                                        <span class="text-hpanel-text line-clamp-1">{{ $log['judul'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-[11.5px] text-sky-800 leading-relaxed flex items-start gap-2">
                            <i data-lucide="server" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                            <span>Proses berjalan di antrean latar belakang per artikel. Halaman boleh ditutup; progres tetap tersimpan.@if($statusTag === 'menunggu') Pastikan queue worker aktif agar antrean segera diproses.@endif</span>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-1">
                            <button
                                type="button"
                                wire:click="tutupModalTagAi"
                                class="h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer"
                            >
                                Tutup
                            </button>
                            <button
                                type="button"
                                wire:click="hentikanBatchTagAi"
                                class="h-9 px-4 rounded-lg bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 font-semibold text-[13px] transition-colors cursor-pointer inline-flex items-center gap-2"
                            >
                                <i data-lucide="square" class="w-3.5 h-3.5"></i>
                                <span>Hentikan</span>
                            </button>
                        </div>
                    </div>
                @endif

                {{-- STEP 3: RINGKASAN SELESAI --}}
                @if(!empty($infoBatchTagAi) && !$sedangBerjalanTag)
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border {{ $statusTag === 'gagal' ? 'bg-rose-50 text-rose-600 border-rose-200' : ($statusTag === 'dibatalkan' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') }}">
                                <i data-lucide="{{ $statusTag === 'selesai' ? 'check-circle-2' : ($statusTag === 'dibatalkan' ? 'square' : 'alert-circle') }}" class="w-3 h-3"></i>
                                {{ $infoBatchTagAi['status_label'] }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                                <i data-lucide="cpu" class="w-3 h-3 text-hpanel-muted"></i>
                                {{ $infoBatchTagAi['model'] }}
                            </span>
                            @if($infoBatchTagAi['selesai_pada'] !== '')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                                    <i data-lucide="calendar-clock" class="w-3 h-3 text-hpanel-muted"></i>
                                    {{ $infoBatchTagAi['selesai_pada'] }}
                                </span>
                            @endif
                        </div>

                        @if($infoBatchTagAi['pesan'] !== '')
                            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11.5px] text-amber-800">
                                {{ $infoBatchTagAi['pesan'] }}
                            </div>
                        @endif

                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-slate-400">Diproses</p>
                                <p class="text-xl font-black text-slate-900">{{ $infoBatchTagAi['diproses'] }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-emerald-600">Berhasil</p>
                                <p class="text-xl font-black text-emerald-800">{{ $infoBatchTagAi['berhasil'] }}</p>
                            </div>
                            <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-rose-500">Gagal</p>
                                <p class="text-xl font-black text-rose-700">{{ $infoBatchTagAi['gagal'] }}</p>
                            </div>
                        </div>

                        @if(empty($infoBatchTagAi['log']))
                            <p class="text-[11.5px] text-hpanel-muted">Belum ada artikel yang sempat diproses.</p>
                        @else
                            <div class="max-h-72 overflow-y-auto space-y-1.5 pr-1">
                                @foreach($infoBatchTagAi['log'] as $log)
                                    <div wire:key="log-tag-{{ $loop->index }}" class="rounded-xl border border-gray-200 bg-white p-2.5 flex items-start gap-2.5">
                                        <i data-lucide="{{ $log['status'] === 'berhasil' ? 'check-circle-2' : 'x-circle' }}" class="w-3.5 h-3.5 shrink-0 mt-0.5 {{ $log['status'] === 'berhasil' ? 'text-emerald-500' : 'text-rose-500' }}"></i>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[12px] font-semibold text-hpanel-text line-clamp-1">{{ $log['judul'] }}</p>
                                            <p class="text-[11px] text-hpanel-muted leading-snug mt-0.5 line-clamp-1">{{ $log['pesan'] }}</p>
                                        </div>
                                        @if(($log['tag_baru'] ?? 0) > 0)
                                            <span class="shrink-0 px-1.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-[9.5px] font-bold text-emerald-700">+{{ $log['tag_baru'] }} tag</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex items-center justify-end gap-2.5 pt-1">
                            <button
                                type="button"
                                wire:click="tutupModalTagAi"
                                class="h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </x-ui.dialog>
    @endif

    @if($tampilkanModalAi)
        <x-ui.dialog
            wire:key="modal-ai-writer"
            title="Bulk AI Writer"
            subtitle="Tulis ulang naskah artikel terpilih dengan gaya bahasa pilihan."
            max-width="max-w-[680px]"
            on-close="tutupModalAi"
            body-class="px-6 py-5"
        >
            <div class="space-y-5">
                @php
                    $statusAi = (string) ($infoBatchAi['status'] ?? '');
                    $sedangBerjalan = in_array($statusAi, ['menunggu', 'memproses'], true);
                    $persenAi = ($infoBatchAi['total'] ?? 0) > 0
                        ? min(100, (int) round(($infoBatchAi['diproses'] ?? 0) / $infoBatchAi['total'] * 100))
                        : 0;
                @endphp

                {{-- STEP 1: PENGATURAN GAYA --}}
                @if(empty($infoBatchAi))
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-hpanel-purpleLight text-hpanel-purple text-[11px] font-semibold border border-hpanel-purple/20">
                            <i data-lucide="newspaper" class="w-3 h-3"></i>
                            {{ number_format($aiTotalPilihan) }} artikel dipilih
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                            <i data-lucide="cpu" class="w-3 h-3 text-hpanel-muted"></i>
                            {{ $aiModel }}
                        </span>
                    </div>

                    @if($aiDilewati > 0)
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11.5px] text-amber-800">
                            {{ $aiDilewati }} artikel lainnya tidak diproses karena melebihi batas {{ \App\Livewire\Backend\Berita\BeritaKelola::BATAS_AI }} artikel per sesi. Jalankan ulang untuk sisanya.
                        </div>
                    @endif

                    <div>
                        <p class="text-[12px] font-bold text-slate-700 uppercase tracking-wider mb-2">Pilih Gaya Bahasa</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($gayaBahasaList as $kunci => $gaya)
                                <button
                                    type="button"
                                    wire:click="$set('gayaAi', '{{ $kunci }}')"
                                    class="text-left p-3 rounded-xl border transition-all cursor-pointer {{ $gayaAi === $kunci ? 'bg-hpanel-purpleLight/60 border-hpanel-purple ring-1 ring-hpanel-purple/30' : 'bg-white border-gray-200 hover:border-gray-300 hover:bg-gray-50' }}"
                                >
                                    <span class="flex items-center justify-between gap-2">
                                        <span class="text-[13px] font-semibold {{ $gayaAi === $kunci ? 'text-hpanel-purple' : 'text-hpanel-text' }}">{{ $gaya['label'] }}</span>
                                        @if($gayaAi === $kunci)
                                            <i data-lucide="check-circle-2" class="w-4 h-4 text-hpanel-purple shrink-0"></i>
                                        @endif
                                    </span>
                                    <span class="block text-[11.5px] text-hpanel-muted mt-1 leading-snug">{{ $gaya['deskripsi'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <p class="text-[11.5px] text-hpanel-muted leading-relaxed flex items-start gap-2">
                        <i data-lucide="info" class="w-3.5 h-3.5 shrink-0 mt-0.5 text-hpanel-purple"></i>
                        <span>Judul dan isi konten akan diperbarui. Ringkasan, slug URL, gambar, kategori, status, serta tanggal publikasi tidak berubah. Fakta naskah asli dipertahankan; gambar/tautan/tabel dipulihkan otomatis.</span>
                    </p>

                    <p class="text-[11.5px] text-hpanel-muted leading-relaxed flex items-start gap-2">
                        <i data-lucide="layers" class="w-3.5 h-3.5 shrink-0 mt-0.5 text-hpanel-purple"></i>
                        <span>Artikel diproses melalui antrean latar belakang. Halaman boleh ditutup dan pekerjaan lain bisa dilanjutkan; progres tersimpan dan dapat dibuka lagi lewat tombol Tulis Ulang AI.</span>
                    </p>

                    <div class="flex items-center justify-end gap-2.5 pt-1">
                        <button
                            type="button"
                            wire:click="tutupModalAi"
                            class="h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            wire:click="mulaiBatchAi"
                            wire:loading.attr="disabled"
                            wire:target="mulaiBatchAi"
                            class="h-9 px-4 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover disabled:opacity-60 disabled:cursor-wait text-white font-semibold text-[13px] shadow-sm transition-all cursor-pointer inline-flex items-center gap-2"
                        >
                            <i data-lucide="sparkles" class="w-4 h-4"></i>
                            <span wire:loading.remove wire:target="mulaiBatchAi">Mulai Tulis Ulang</span>
                            <span wire:loading wire:target="mulaiBatchAi">Menjadwalkan...</span>
                        </button>
                    </div>
                @endif

                {{-- STEP 2: PROGRES --}}
                @if(!empty($infoBatchAi) && $sedangBerjalan)
                    <div wire:poll.3s="cekStatusBatchAi" class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-hpanel-purpleLight text-hpanel-purple text-[11px] font-semibold border border-hpanel-purple/20">
                                <i data-lucide="{{ $statusAi === 'menunggu' ? 'clock' : 'loader-2' }}" class="w-3 h-3 {{ $statusAi === 'memproses' ? 'animate-spin' : '' }}"></i>
                                {{ $infoBatchAi['status_label'] }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                                <i data-lucide="languages" class="w-3 h-3 text-hpanel-muted"></i>
                                {{ $infoBatchAi['gaya_label'] }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                                <i data-lucide="cpu" class="w-3 h-3 text-hpanel-muted"></i>
                                {{ $infoBatchAi['model'] }}
                            </span>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <p class="text-[12.5px] font-semibold text-hpanel-text">
                                    {{ $statusAi === 'menunggu' ? 'Menunggu antrean' : 'Memproses' }} {{ $infoBatchAi['diproses'] }} / {{ $infoBatchAi['total'] }} artikel
                                </p>
                                <span class="text-[12px] font-bold text-hpanel-purple">{{ $persenAi }}%</span>
                            </div>
                            <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                                <div class="h-full bg-hpanel-purple rounded-full transition-all duration-300" style="width: {{ $persenAi }}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-emerald-600">Berhasil</p>
                                <p class="text-xl font-black text-emerald-800">{{ $infoBatchAi['berhasil'] }}</p>
                            </div>
                            <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-rose-500">Gagal</p>
                                <p class="text-xl font-black text-rose-700">{{ $infoBatchAi['gagal'] }}</p>
                            </div>
                        </div>

                        @if(!empty($infoBatchAi['log']))
                            <div class="max-h-40 overflow-y-auto space-y-1.5 pr-1">
                                @foreach(array_slice($infoBatchAi['log'], -6) as $log)
                                    <div class="flex items-start gap-2 text-[11.5px]">
                                        <i data-lucide="{{ $log['status'] === 'berhasil' ? 'check-circle-2' : 'x-circle' }}" class="w-3.5 h-3.5 shrink-0 mt-0.5 {{ $log['status'] === 'berhasil' ? 'text-emerald-500' : 'text-rose-500' }}"></i>
                                        <span class="text-hpanel-text line-clamp-1">{{ $log['judul'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-[11.5px] text-sky-800 leading-relaxed flex items-start gap-2">
                            <i data-lucide="server" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                            <span>Proses berjalan di antrean latar belakang. Halaman boleh ditutup; progres tetap tersimpan dan bisa dibuka lagi lewat tombol Tulis Ulang AI.@if($statusAi === 'menunggu') Pastikan queue worker aktif agar antrean segera diproses.@endif</span>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-1">
                            <button
                                type="button"
                                wire:click="tutupModalAi"
                                class="h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer"
                            >
                                Tutup
                            </button>
                            <button
                                type="button"
                                wire:click="hentikanBatchAi"
                                class="h-9 px-4 rounded-lg bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 font-semibold text-[13px] transition-colors cursor-pointer inline-flex items-center gap-2"
                            >
                                <i data-lucide="square" class="w-3.5 h-3.5"></i>
                                <span>Hentikan</span>
                            </button>
                        </div>
                    </div>
                @endif

                {{-- STEP 3: RINGKASAN SELESAI --}}
                @if(!empty($infoBatchAi) && !$sedangBerjalan)
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border {{ $statusAi === 'gagal' ? 'bg-rose-50 text-rose-600 border-rose-200' : ($statusAi === 'dibatalkan' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') }}">
                                <i data-lucide="{{ $statusAi === 'selesai' ? 'check-circle-2' : ($statusAi === 'dibatalkan' ? 'square' : 'alert-circle') }}" class="w-3 h-3"></i>
                                {{ $infoBatchAi['status_label'] }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                                <i data-lucide="languages" class="w-3 h-3 text-hpanel-muted"></i>
                                {{ $infoBatchAi['gaya_label'] }}
                            </span>
                            @if($infoBatchAi['selesai_pada'] !== '')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-50 text-hpanel-text text-[11px] font-medium border border-gray-200">
                                    <i data-lucide="calendar-clock" class="w-3 h-3 text-hpanel-muted"></i>
                                    {{ $infoBatchAi['selesai_pada'] }}
                                </span>
                            @endif
                        </div>

                        @if($infoBatchAi['pesan'] !== '')
                            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11.5px] text-amber-800">
                                {{ $infoBatchAi['pesan'] }}
                            </div>
                        @endif

                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-slate-400">Diproses</p>
                                <p class="text-xl font-black text-slate-900">{{ $infoBatchAi['diproses'] }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-emerald-600">Berhasil</p>
                                <p class="text-xl font-black text-emerald-800">{{ $infoBatchAi['berhasil'] }}</p>
                            </div>
                            <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                                <p class="text-[9.5px] font-black uppercase tracking-wider text-rose-500">Gagal</p>
                                <p class="text-xl font-black text-rose-700">{{ $infoBatchAi['gagal'] }}</p>
                            </div>
                        </div>

                        @if(empty($infoBatchAi['log']))
                            <p class="text-[11.5px] text-hpanel-muted">Belum ada artikel yang sempat diproses.</p>
                        @else
                            <p class="text-[11px] text-hpanel-muted flex items-center gap-1.5">
                                <i data-lucide="mouse-pointer-click" class="w-3 h-3"></i>
                                Klik artikel untuk melihat detail sebelum &amp; sesudah perubahan.
                            </p>
                            <div class="max-h-80 overflow-y-auto space-y-2 pr-1">
                                @foreach($infoBatchAi['log'] as $log)
                                    @php
                                        $adaBeda = is_array($log['sebelum'] ?? null) && is_array($log['sesudah'] ?? null);
                                        $bandingJudul = $adaBeda ? \App\Support\BedaTeks::kata($log['sebelum']['judul'] ?? '', $log['sesudah']['judul'] ?? '') : null;
                                        $bandingIsi = $adaBeda ? \App\Support\BedaTeks::paragraf($log['sebelum']['isi_konten'] ?? '', $log['sesudah']['isi_konten'] ?? '') : null;
                                    @endphp
                                    <div x-data="{ buka: false }" wire:key="log-ai-{{ $loop->index }}" class="rounded-xl border border-gray-200 bg-white overflow-hidden">
                                        <button
                                            type="button"
                                            @click="buka = !buka"
                                            class="w-full text-left p-3 flex items-start gap-2.5 hover:bg-gray-50 transition-colors cursor-pointer"
                                        >
                                            <i data-lucide="{{ $log['status'] === 'berhasil' ? 'check-circle-2' : 'x-circle' }}" class="w-3.5 h-3.5 shrink-0 mt-0.5 {{ $log['status'] === 'berhasil' ? 'text-emerald-500' : 'text-rose-500' }}"></i>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-[12px] font-semibold text-hpanel-text line-clamp-1">{{ $log['judul'] }}</p>
                                                <p class="text-[11px] text-hpanel-muted leading-snug mt-0.5 line-clamp-1">{{ $log['pesan'] }}</p>
                                            </div>
                                            <span class="flex items-center gap-1.5 shrink-0">
                                                @if(isset($log['durasi']))
                                                    <span class="px-1.5 py-0.5 rounded-md bg-gray-50 border border-gray-200 text-[9.5px] font-semibold text-hpanel-muted">{{ $log['durasi'] }} dtk</span>
                                                @endif
                                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="buka ? 'rotate-180' : ''"></i>
                                            </span>
                                        </button>

                                        <div x-show="buka" x-cloak class="border-t border-gray-200 px-3 py-3 space-y-3 bg-slate-50/60">
                                            @if($adaBeda)
                                                <div>
                                                    <p class="text-[9.5px] font-black uppercase tracking-wider text-slate-400 mb-1">Judul</p>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <div class="rounded-lg border border-rose-200 bg-white p-2">
                                                            <p class="text-[9px] font-bold uppercase tracking-wider text-rose-500 mb-0.5">Sebelum</p>
                                                            <p class="text-[11.5px] leading-snug text-slate-600">{!! $bandingJudul['lama'] !!}</p>
                                                        </div>
                                                        <div class="rounded-lg border border-emerald-200 bg-white p-2">
                                                            <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-600 mb-0.5">Sesudah</p>
                                                            <p class="text-[11.5px] leading-snug text-slate-600">{!! $bandingJudul['baru'] !!}</p>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div>
                                                    <p class="text-[9.5px] font-black uppercase tracking-wider text-slate-400 mb-1">Isi Konten</p>
                                                    <div class="space-y-2">
                                                        <div class="rounded-lg border border-rose-200 bg-white p-2.5 max-h-40 overflow-y-auto">
                                                            <p class="text-[9px] font-bold uppercase tracking-wider text-rose-500 mb-1">Sebelum</p>
                                                            <div class="text-[11.5px] leading-relaxed text-slate-600">{!! $bandingIsi['lama'] !!}</div>
                                                        </div>
                                                        <div class="rounded-lg border border-emerald-200 bg-white p-2.5 max-h-40 overflow-y-auto">
                                                            <p class="text-[9px] font-bold uppercase tracking-wider text-emerald-600 mb-1">Sesudah</p>
                                                            <div class="text-[11.5px] leading-relaxed text-slate-600">{!! $bandingIsi['baru'] !!}</div>
                                                        </div>
                                                    </div>
                                                </div>

                                                @if(!empty($log['berita_id']))
                                                    <div class="flex justify-end">
                                                        <a
                                                            href="{{ route('admin.berita.edit', $log['berita_id']) }}"
                                                            target="_blank"
                                                            rel="noopener"
                                                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[11.5px] transition-colors"
                                                        >
                                                            <i data-lucide="external-link" class="w-3 h-3"></i>
                                                            Buka artikel
                                                        </a>
                                                    </div>
                                                @endif
                                            @else
                                                <p class="text-[11px] text-hpanel-muted">Detail perubahan tidak tersedia untuk item ini.</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex items-center justify-end gap-2.5 pt-1">
                            <button
                                type="button"
                                wire:click="tutupModalAi"
                                class="h-9 px-4 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] transition-colors cursor-pointer"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </x-ui.dialog>
    @endif

    <!-- ========================================================= -->
    <!-- MODAL 4: KONFIRMASI HAPUS AMAN                            -->
    <!-- ========================================================= -->
    @if($tampilkanModalHapus)
        <x-ui.dialog
            title="Hapus Artikel Berita?"
            subtitle="Tindakan ini tidak dapat dibatalkan."
            max-width="max-w-[440px]"
            on-close="batalHapus">
            <div class="space-y-4 text-[13.5px]">
                <p class="text-gray-600 leading-relaxed">
                    Apakah Anda yakin ingin menghapus artikel
                    <span class="font-semibold text-hpanel-text">"{{ $hapusJudul }}"</span>?
                </p>
                <p class="text-[12.5px] text-hpanel-red font-medium">Data dan berkas gambar terkait akan dihapus dari sistem.</p>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button 
                        type="button" 
                        wire:click="batalHapus" 
                        class="h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer"
                    >
                        Batalkan
                    </button>

                    <button 
                        type="button" 
                        wire:click="prosesHapus" 
                        class="h-9 px-4 rounded-lg bg-hpanel-red hover:brightness-95 text-white font-semibold text-[13px] shadow-sm transition-all cursor-pointer inline-flex items-center gap-2"
                    >
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        <span>Ya, Hapus Sekarang</span>
                    </button>
                </div>
            </div>
        </x-ui.dialog>
    @endif

    <!-- ========================================================= -->
    <!-- MODAL 6: EDIT MASSAL KATEGORI / TANGGAL / PENERBIT        -->
    <!-- ========================================================= -->
    @if($tampilkanModalBulkEdit)
        <x-ui.dialog
            wire:key="modal-bulk-edit"
            title="Edit Massal"
            subtitle="{{ count($selectedBerita) }} artikel terpilih. Centang kolom yang ingin diubah."
            max-width="max-w-[520px]"
            on-close="tutupModalBulkEdit"
            body-class="px-6 py-5"
        >
            <div class="space-y-4">
                <div class="rounded-xl border border-gray-200 p-3.5 {{ $bulkEditKategori ? 'bg-gray-50/60' : 'bg-white' }}">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" wire:model.live="bulkEditKategori" class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer' }}">
                        <span class="text-[12.5px] font-semibold text-hpanel-text">Kategori</span>
                    </label>
                    @if($bulkEditKategori)
                        <select wire:model="bulkKategoriId" class="mt-2.5 w-full h-9 px-2.5 rounded-lg border border-gray-200 text-[12.5px] text-hpanel-text bg-white focus:outline-none focus:ring-2 focus:ring-hpanel-purple/20 cursor-pointer">
                            <option value="">Pilih kategori...</option>
                            @foreach($kategoriList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_kategori }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="rounded-xl border border-gray-200 p-3.5 {{ $bulkEditTanggal ? 'bg-gray-50/60' : 'bg-white' }}">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" wire:model.live="bulkEditTanggal" class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer' }}">
                        <span class="text-[12.5px] font-semibold text-hpanel-text">Tanggal Publikasi</span>
                    </label>
                    @if($bulkEditTanggal)
                        <input type="date" wire:model="bulkTanggal" class="mt-2.5 w-full h-9 px-2.5 rounded-lg border border-gray-200 text-[12.5px] text-hpanel-text bg-white focus:outline-none focus:ring-2 focus:ring-hpanel-purple/20">
                    @endif
                </div>

                <div class="rounded-xl border border-gray-200 p-3.5 {{ $bulkEditPenulis ? 'bg-gray-50/60' : 'bg-white' }}">
                    <label class="flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="checkbox" wire:model.live="bulkEditPenulis" class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 cursor-pointer' }}">
                        <span class="text-[12.5px] font-semibold text-hpanel-text">Penerbit</span>
                    </label>
                    @if($bulkEditPenulis)
                        <select wire:model="bulkPenulisId" class="mt-2.5 w-full h-9 px-2.5 rounded-lg border border-gray-200 text-[12.5px] text-hpanel-text bg-white focus:outline-none focus:ring-2 focus:ring-hpanel-purple/20 cursor-pointer">
                            <option value="">Pilih penerbit...</option>
                            @foreach($penulisList as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_lengkap ?: $p->email }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            <x-slot:footer>
                <div class="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        wire:click="tutupModalBulkEdit"
                        class="h-9 px-3.5 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[12.5px] transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="terapkanBulkEdit"
                        wire:loading.attr="disabled"
                        wire:target="terapkanBulkEdit"
                        class="h-9 px-4 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] transition-colors cursor-pointer disabled:opacity-60"
                    >
                        Terapkan ke {{ count($selectedBerita) }} Artikel
                    </button>
                </div>
            </x-slot:footer>
        </x-ui.dialog>
    @endif

    @include('livewire.backend.berita.partials.riwayat-ai', ['tutupMethod' => 'tutupRiwayatAi'])

</div>
