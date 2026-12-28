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

    @if(session()->has('error'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-red/25 text-hpanel-text flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-900 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-red/10 text-hpanel-red flex items-center justify-center shrink-0' : 'w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-sm' }}">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </div>
                <div>
                    <p class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'font-extrabold text-rose-950' }}">Perhatian</p>
                    <p class="{{ $hp ? 'text-[12px] text-hpanel-muted font-normal' : 'text-xs text-rose-800 font-medium' }}">{{ session('error') }}</p>
                </div>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-red p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-rose-700 hover:text-rose-950 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- ========================================================= -->
    <!-- VIEW MODE: TABEL & DAFTAR KATEGORI                        -->
    <!-- ========================================================= -->
    <div wire:key="kategori-view-container" class="space-y-6">

        <!-- 1. HEADER & PRIMARY ACTION (COMPACT PRO COMPONENT) -->
        <x-table.header
            title="Kelola Master Kategori"
            subtitle="Pusat klasifikasi taksonomi konten untuk Berita & Warta, Galeri Foto, dan Dokumen Unduhan."
            badge="Taksonomi Konten • Master Data"
            icon="tags"
            color="idds"
        >
            <x-slot:actions>
                <button 
                    type="button" 
                    wire:click="bukaModalTambah('{{ $tabAktif }}')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $hp ? 'bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] border border-hpanel-purple shadow-sm' : 'sm:px-5 sm:py-2.5 sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 hover:shadow-lg' }} transition-all cursor-pointer active:scale-95 group"
                >
                    <i data-lucide="plus-circle" class="w-4 h-4 transition-transform group-hover:rotate-90 duration-200"></i>
                    <span>+ Tambah Kategori {{ ucfirst($tabAktif) }}</span>
                </button>
            </x-slot:actions>
        </x-table.header>

        <!-- 2. KPI METRIC STATS (6 Cards Symmetric Grid with Animated Shimmer Placeholder) -->
        <div class="hidden sm:grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3">
            <x-table.stats-card
                title="Total Kategori"
                :value="number_format($totalSemuaKategori)"
                unit="Kategori"
                subtitle="Semua modul konten"
                icon="layers"
                color="idds"
                :active="$cari === ''"
                loading-target="resetSemuaFilter"
                wire:click="resetSemuaFilter"
            />

            <x-table.stats-card
                title="Kat. Berita"
                :value="number_format($totalKategoriBerita)"
                unit="Topik"
                :subtitle="$totalBerita . ' artikel warta'"
                icon="newspaper"
                color="emerald"
                :active="$tabAktif === 'berita'"
                :pulse="true"
                loading-target="setTab"
                wire:click="setTab('berita')"
            />

            <x-table.stats-card
                title="Kat. Galeri"
                :value="number_format($totalKategoriGaleri)"
                unit="Album"
                :subtitle="$totalGaleriAlbum . ' album foto'"
                icon="image"
                color="indigo"
                :active="$tabAktif === 'galeri'"
                loading-target="setTab"
                wire:click="setTab('galeri')"
            />

            <x-table.stats-card
                title="Kat. Unduhan"
                :value="number_format($totalKategoriUnduhan)"
                unit="Berkas"
                :subtitle="$totalUnduhan . ' dokumen resmi'"
                icon="file-down"
                color="amber"
                :active="$tabAktif === 'unduhan'"
                loading-target="setTab"
                wire:click="setTab('unduhan')"
            />

            <x-table.stats-card
                title="Total Konten"
                :value="number_format($totalSemuaItem)"
                unit="Item"
                subtitle="Terhubung ke kategori"
                icon="database"
                color="cyan"
                loading-target="setTab, cari"
            />

            <x-table.stats-card
                title="Status Aktif"
                value="100%"
                unit="Siap"
                subtitle="Taksonomi tersinkron"
                icon="check-circle"
                color="slate"
            />
        </div>

        <!-- 3. FILTER & SEARCH TOOLBAR (PRO REDESIGN) -->
        <x-table.filter-bar search-placeholder="Cari nama kategori, slug URL, deskripsi..." search-model="cari">
            <x-slot:top>
                <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 scrollbar-none w-full">
                    <!-- Tab Berita -->
                    <button 
                        type="button"
                        wire:click="setTab('berita')" 
                        class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium' : 'px-3.5 py-1.5 rounded-xl text-xs font-bold' }} transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center gap-2 {{ $tabAktif === 'berita' ? ($hp ? 'bg-hpanel-purple text-white shadow-sm' : 'bg-slate-900 text-white shadow-sm ring-1 ring-slate-900/20') : ($hp ? 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600 hover:text-slate-900 border border-slate-200/70') }}"
                    >
                        <i data-lucide="newspaper" class="w-3.5 h-3.5 {{ $hp ? '' : ($tabAktif === 'berita' ? 'text-emerald-400' : 'text-slate-500') }}"></i>
                        <span>Kategori Berita & Warta</span>
                        <span class="{{ $hp ? 'px-1.5 py-0.5 rounded-md text-[10px] font-semibold' : 'px-1.5 py-0.5 rounded-md text-[10px] font-black' }} {{ $tabAktif === 'berita' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $totalKategoriBerita }}</span>
                    </button>

                    <!-- Tab Galeri -->
                    <button 
                        type="button"
                        wire:click="setTab('galeri')" 
                        class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium' : 'px-3.5 py-1.5 rounded-xl text-xs font-bold' }} transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center gap-2 {{ $tabAktif === 'galeri' ? ($hp ? 'bg-hpanel-purple text-white shadow-sm' : 'bg-slate-900 text-white shadow-sm ring-1 ring-slate-900/20') : ($hp ? 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600 hover:text-slate-900 border border-slate-200/70') }}"
                    >
                        <i data-lucide="image" class="w-3.5 h-3.5 {{ $hp ? '' : ($tabAktif === 'galeri' ? 'text-blue-400' : 'text-slate-500') }}"></i>
                        <span>Kategori Galeri Foto</span>
                        <span class="{{ $hp ? 'px-1.5 py-0.5 rounded-md text-[10px] font-semibold' : 'px-1.5 py-0.5 rounded-md text-[10px] font-black' }} {{ $tabAktif === 'galeri' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $totalKategoriGaleri }}</span>
                    </button>

                    <!-- Tab Unduhan -->
                    <button 
                        type="button"
                        wire:click="setTab('unduhan')" 
                        class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium' : 'px-3.5 py-1.5 rounded-xl text-xs font-bold' }} transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center gap-2 {{ $tabAktif === 'unduhan' ? ($hp ? 'bg-hpanel-purple text-white shadow-sm' : 'bg-slate-900 text-white shadow-sm ring-1 ring-slate-900/20') : ($hp ? 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600 hover:text-slate-900 border border-slate-200/70') }}"
                    >
                        <i data-lucide="file-down" class="w-3.5 h-3.5 {{ $hp ? '' : ($tabAktif === 'unduhan' ? 'text-amber-400' : 'text-slate-500') }}"></i>
                        <span>Kategori Berkas Unduhan</span>
                        <span class="{{ $hp ? 'px-1.5 py-0.5 rounded-md text-[10px] font-semibold' : 'px-1.5 py-0.5 rounded-md text-[10px] font-black' }} {{ $tabAktif === 'unduhan' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $totalKategoriUnduhan }}</span>
                    </button>
                </div>
            </x-slot:top>

            <x-slot:actions>
                <div class="flex items-center gap-2 w-full lg:w-auto flex-wrap sm:flex-nowrap">
                    <!-- Sort By -->
                    <select wire:model.live="urutkan" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer">
                        <option value="terbaru">Urutan: Terbaru</option>
                        <option value="terlama">Urutan: Terlama</option>
                        <option value="nama_asc">Nama: A - Z</option>
                        <option value="nama_desc">Nama: Z - A</option>
                    </select>

                    <!-- Per Page -->
                    <select wire:model.live="perPage" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'h-10 px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer">
                        <option value="10">10 / hal</option>
                        <option value="25">25 / hal</option>
                        <option value="50">50 / hal</option>
                    </select>

                    <!-- Active Filters Reset Button -->
                    @php
                        $filterAktifCount = ($cari ? 1 : 0) + ($urutkan !== 'terbaru' ? 1 : 0);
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
                            <span class="w-4 h-4 rounded-full bg-rose-200 text-rose-800 text-[10px] font-black flex items-center justify-center">{{ $filterAktifCount }}</span>
                        </button>
                    @endif

                    <!-- View Switcher with localStorage persistence -->
                    <div 
                        x-data="{
                            mode: localStorage.getItem('kormi_kategori_view') || @js($tampilanMode),
                            setMode(val) {
                                this.mode = val;
                                localStorage.setItem('kormi_kategori_view', val);
                                $wire.set('tampilanMode', val);
                            }
                        }"
                        x-init="
                            if (localStorage.getItem('kormi_kategori_view') && localStorage.getItem('kormi_kategori_view') !== @js($tampilanMode)) {
                                $wire.set('tampilanMode', localStorage.getItem('kormi_kategori_view'));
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
        <x-table.bulk-bar :count="count($selectedKategori)" label="kategori dipilih" reset-action="resetSelection">
            <button 
                type="button" 
                wire:click="bulkDelete" 
                wire:confirm="Yakin ingin menghapus {{ count($selectedKategori) }} kategori terpilih? Kategori yang memiliki item terhubung tidak akan terhapus."
                class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-red hover:border-hpanel-red/50 hover:bg-hpanel-red/5 transition-all cursor-pointer flex items-center gap-1.5 shadow-sm' : 'px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 shadow-xs' }}"
            >
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                <span>Hapus Terpilih</span>
            </button>
        </x-table.bulk-bar>

        <!-- 5. DATA PRESENTATION: TABLE OR GRID -->
        @if($tampilanMode === 'tabel')
            <!-- TABLE VIEW -->
            <x-table.card>
                <x-table.table loading-target="cari, tabAktif, urutkan, perPage, gotoPage, nextPage, previousPage">
                    <x-table.thead>
                        <tr>
                            <x-table.th align="center" class="w-12 !px-4">
                                <input 
                                    type="checkbox" 
                                    wire:model.live="pilihSemua" 
                                    class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer' }}"
                                >
                            </x-table.th>
                            <x-table.th 
                                sortable 
                                sort-field="nama_kategori" 
                                :current-sort="$sortField" 
                                :current-direction="$sortDirection"
                            >
                                Kategori & Aksen Warna
                            </x-table.th>
                            <x-table.th 
                                sortable 
                                sort-field="slug" 
                                :current-sort="$sortField" 
                                :current-direction="$sortDirection"
                            >
                                Slug URL
                            </x-table.th>
                            <x-table.th>Deskripsi Keterangan</x-table.th>
                            <x-table.th align="center">Item Terhubung</x-table.th>
                            <x-table.th 
                                sortable 
                                sort-field="dibuat_pada" 
                                :current-sort="$sortField" 
                                :current-direction="$sortDirection"
                            >
                                Dibuat
                            </x-table.th>
                            <x-table.th align="right">Aksi</x-table.th>
                        </tr>
                    </x-table.thead>
                    <x-table.tbody>
                        @forelse($kategoriList as $item)
                            @php
                                $linkedCount = match ($tabAktif) {
                                    'berita' => $item->berita_count ?? 0,
                                    'galeri' => $item->album_count ?? 0,
                                    'unduhan' => $item->unduhan_count ?? 0,
                                    default => 0,
                                };
                                $labelModul = match ($tabAktif) {
                                    'berita' => 'Berita',
                                    'galeri' => 'Album',
                                    'unduhan' => 'Dokumen',
                                    default => 'Item',
                                };
                                $warnaHex = $item->kode_warna_hex ?? '#0049B8';
                            @endphp
                            <x-table.tr wire:key="row-kategori-{{ $item->id }}" :selected="in_array($item->id, $selectedKategori)">
                                <!-- Checkbox -->
                                <x-table.td align="center" class="!px-3.5 w-10">
                                    <input 
                                        type="checkbox" 
                                        wire:model.live="selectedKategori" 
                                        value="{{ $item->id }}" 
                                        class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer' }}"
                                    >
                                </x-table.td>

                                <!-- Nama Kategori & Color Badge (Inline Editable) -->
                                <x-table.td>
                                    <div class="flex items-center gap-3 max-w-md">
                                        <div class="relative shrink-0 group">
                                            <span 
                                                class="{{ $hp ? 'w-8 h-8 rounded-lg text-[13px] font-semibold' : 'w-10 h-10 rounded-2xl font-extrabold text-sm' }} flex items-center justify-center text-white shadow-2xs ring-2 ring-white group-hover:scale-105 transition-transform" 
                                                style="background-color: {{ $warnaHex }}"
                                            >
                                                {{ strtoupper(substr($item->nama_kategori, 0, 1)) }}
                                            </span>
                                        </div>

                                        <div class="min-w-0 flex-1 space-y-0.5">
                                            <x-table.editable-cell 
                                                :model-id="$item->id" 
                                                field="nama_kategori" 
                                                :value="$item->nama_kategori"
                                                placeholder="Tulis nama kategori..."
                                            >
                                                <span class="{{ $hp ? 'font-semibold text-hpanel-text text-[13px] hover:text-hpanel-purple' : 'font-black text-slate-900 text-xs hover:text-[#0049B8]' }} line-clamp-1 leading-tight transition-colors block">
                                                    {{ $item->nama_kategori }}
                                                </span>
                                            </x-table.editable-cell>

                                            <div class="flex items-center gap-2 text-[10px] text-slate-400">
                                                <span class="font-mono font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 border border-slate-200/80">{{ $warnaHex }}</span>
                                                <span>•</span>
                                                <span class="capitalize font-bold text-slate-500">Modul {{ $tabAktif }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </x-table.td>

                                <!-- Slug URL (Inline Editable) -->
                                <x-table.td>
                                    <x-table.editable-cell 
                                        :model-id="$item->id" 
                                        field="slug" 
                                        :value="$item->slug"
                                        placeholder="tulis-slug-url"
                                    >
                                        <span class="{{ $hp ? 'px-2 py-1 rounded-md bg-gray-50 text-hpanel-text font-mono text-[11px] font-medium border border-gray-200/80 hover:border-hpanel-purple hover:text-hpanel-purple' : 'px-2.5 py-1 rounded-lg bg-slate-100/90 text-slate-700 font-mono text-[11px] font-semibold border border-slate-200/80 hover:border-[#0049B8] hover:text-[#0049B8]' }} transition-colors inline-block">
                                            /{{ $item->slug }}
                                        </span>
                                    </x-table.editable-cell>
                                </x-table.td>

                                <!-- Deskripsi (Inline Editable) -->
                                <x-table.td>
                                    <x-table.editable-cell 
                                        :model-id="$item->id" 
                                        field="deskripsi" 
                                        type="textarea"
                                        :value="$item->deskripsi ?? ''"
                                        placeholder="Tambah keterangan..."
                                    >
                                        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11px] text-slate-500' }} line-clamp-1 font-normal leading-normal max-w-xs">
                                            {{ $item->deskripsi ?: 'Klik untuk tambah keterangan...' }}
                                        </p>
                                    </x-table.editable-cell>
                                </x-table.td>

                                <!-- Item Terhubung Counter Badge -->
                                <x-table.td align="center">
                                    <span 
                                        class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10.5px] font-semibold tracking-normal border whitespace-nowrap' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black tracking-wide border shadow-2xs' }} transition-all"
                                        style="background-color: {{ $warnaHex }}12; color: {{ $warnaHex }}; border-color: {{ $warnaHex }}30;"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ $warnaHex }}"></span>
                                        <span>{{ number_format($linkedCount) }}</span>
                                        <span class="text-[10px] font-bold opacity-80">{{ $labelModul }}</span>
                                    </span>
                                </x-table.td>

                                <!-- Tanggal Dibuat -->
                                <x-table.td class="{{ $hp ? 'text-hpanel-text text-[12.5px] font-normal' : 'text-slate-500 text-xs font-semibold' }} whitespace-nowrap">
                                    @if($item->dibuat_pada)
                                        <p class="{{ $hp ? 'font-medium text-hpanel-text text-[12.5px]' : 'font-bold text-slate-800 text-xs' }}">{{ \Carbon\Carbon::parse($item->dibuat_pada)->format('d M Y') }}</p>
                                        <p class="{{ $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10px] text-slate-400' }}">{{ \Carbon\Carbon::parse($item->dibuat_pada)->diffForHumans() }}</p>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">-</span>
                                    @endif
                                </x-table.td>

                                <!-- Actions -->
                                <x-table.td align="right">
                                    <div class="flex items-center justify-end gap-1">
                                        <!-- Edit Button -->
                                        <x-table.action-btn 
                                            size="sm"
                                            variant="indigo" 
                                            icon="edit-3" 
                                            loading-target="bukaModalEdit('{{ $tabAktif }}', '{{ $item->id }}')"
                                            wire:click="bukaModalEdit('{{ $tabAktif }}', '{{ $item->id }}')" 
                                            title="Edit Kategori" 
                                        />

                                        <!-- Delete Button -->
                                        <x-table.action-btn 
                                            size="sm"
                                            variant="danger" 
                                            icon="trash-2" 
                                            loading-target="konfirmasiHapus('{{ $tabAktif }}', '{{ $item->id }}')"
                                            wire:click="konfirmasiHapus('{{ $tabAktif }}', '{{ $item->id }}')" 
                                            title="Hapus Kategori" 
                                        />
                                    </div>
                                </x-table.td>
                            </x-table.tr>
                        @empty
                            <x-table.empty 
                                colspan="7" 
                                icon="tags" 
                                title="Tidak ada data kategori ditemukan" 
                                description="Coba sesuaikan kata kunci pencarian atau klik tombol Tambah Kategori untuk membuat kategori baru."
                                reset-action="resetSemuaFilter"
                                reset-text="Reset Pencarian"
                            />
                        @endforelse
                    </x-table.tbody>
                </x-table.table>

                <!-- Pagination -->
                <div class="{{ $hp ? 'px-5 py-3 border-t border-gray-100 bg-white' : 'px-6 py-4 border-t border-slate-100 bg-slate-50/50' }}">
                    {{ $kategoriList->links() }}
                </div>
            </x-table.card>

        @else
            <!-- GRID / CARDS VIEW -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @forelse($kategoriList as $item)
                    @php
                        $linkedCount = match ($tabAktif) {
                            'berita' => $item->berita_count ?? 0,
                            'galeri' => $item->album_count ?? 0,
                            'unduhan' => $item->unduhan_count ?? 0,
                            default => 0,
                        };
                        $labelModul = match ($tabAktif) {
                            'berita' => 'Berita',
                            'galeri' => 'Album Foto',
                            'unduhan' => 'Dokumen',
                            default => 'Item',
                        };
                        $warnaHex = $item->kode_warna_hex ?? '#0049B8';
                    @endphp
                    <div wire:key="grid-kategori-{{ $item->id }}" class="{{ $hp ? 'bg-white border border-gray-200/90 rounded-2xl overflow-hidden shadow-[0_1px_3px_rgba(0,0,0,0.02)] hover:border-gray-300 transition-colors flex flex-col group' : 'bg-white border border-slate-200/80 rounded-3xl overflow-hidden shadow-xs hover:shadow-lg hover:border-[#0049B8]/30 transition-all flex flex-col group' }} {{ in_array($item->id, $selectedKategori) ? ($hp ? 'ring-2 ring-hpanel-purple' : 'ring-2 ring-[#0049B8]') : '' }}">
                        <!-- Card Header Strip -->
                        <div class="{{ $hp ? 'p-4 border-b border-gray-100 flex items-center justify-between gap-3' : 'p-5 pb-4 border-b border-slate-100/90 flex items-center justify-between gap-3 bg-gradient-to-r from-slate-50/80 via-white to-slate-50/30' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <span 
                                    class="{{ $hp ? 'w-9 h-9 rounded-lg text-white font-semibold text-[13px] shrink-0' : 'w-10 h-10 rounded-2xl text-white font-black text-sm shadow-2xs ring-2 ring-white shrink-0 group-hover:scale-105 transition-transform' }} flex items-center justify-center"
                                    style="background-color: {{ $warnaHex }}"
                                >
                                    {{ strtoupper(substr($item->nama_kategori, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <h3 class="{{ $hp ? 'font-semibold text-hpanel-text text-[14px] tracking-tight truncate group-hover:text-hpanel-purple transition-colors' : 'font-extrabold text-slate-900 text-sm tracking-tight truncate group-hover:text-[#0049B8] transition-colors' }}">
                                        {{ $item->nama_kategori }}
                                    </h3>
                                    <div class="{{ $hp ? 'flex items-center gap-2 text-[11px] text-hpanel-muted mt-0.5' : 'flex items-center gap-2 text-[10px] text-slate-400 mt-0.5' }}">
                                        <span class="font-mono">{{ $warnaHex }}</span>
                                        <span>•</span>
                                        <span class="capitalize">Modul {{ $tabAktif }}</span>
                                    </div>
                                </div>
                            </div>

                            <input 
                                type="checkbox" 
                                wire:model.live="selectedKategori" 
                                value="{{ $item->id }}" 
                                class="{{ $hp ? 'h-checkbox cursor-pointer shrink-0' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer shrink-0' }}"
                            >
                        </div>

                        <!-- Card Body -->
                        <div class="{{ $hp ? 'p-4 space-y-3 flex-1 flex flex-col justify-between text-[13px]' : 'p-5 space-y-3.5 flex-1 flex flex-col justify-between text-xs' }}">
                            <div class="space-y-2">
                                <div>
                                    <span class="{{ $hp ? 'text-[11px] font-medium text-hpanel-muted block mb-1' : 'text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1' }}">Slug URL</span>
                                    <span class="{{ $hp ? 'px-2 py-0.5 rounded-md bg-gray-50 text-hpanel-text font-mono text-[11.5px] font-medium border border-gray-200/80 inline-block' : 'px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-bold border border-slate-200/80 inline-block' }}">
                                        /{{ $item->slug }}
                                    </span>
                                </div>

                                <div>
                                    <span class="{{ $hp ? 'text-[11px] font-medium text-hpanel-muted block mb-0.5' : 'text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5' }}">Keterangan</span>
                                    <p class="{{ $hp ? 'text-hpanel-muted text-[12px] leading-relaxed line-clamp-2' : 'text-slate-600 text-[11px] leading-relaxed line-clamp-2' }}">
                                        {{ $item->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Meta info & linked badge -->
                            <div class="{{ $hp ? 'pt-3 border-t border-gray-100 flex items-center justify-between gap-2' : 'pt-3 border-t border-slate-100 flex items-center justify-between gap-2' }}">
                                <span 
                                    class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium border' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black border shadow-2xs' }}"
                                    style="background-color: {{ $warnaHex }}12; color: {{ $warnaHex }}; border-color: {{ $warnaHex }}30;"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $warnaHex }}"></span>
                                    <span>{{ number_format($linkedCount) }} {{ $labelModul }}</span>
                                </span>

                                <div class="flex items-center gap-1">
                                    <x-table.action-btn 
                                        size="sm"
                                        variant="indigo" 
                                        icon="edit-3" 
                                        wire:click="bukaModalEdit('{{ $tabAktif }}', '{{ $item->id }}')" 
                                        title="Edit Kategori" 
                                    />
                                    <x-table.action-btn 
                                        size="sm"
                                        variant="danger" 
                                        icon="trash-2" 
                                        wire:click="konfirmasiHapus('{{ $tabAktif }}', '{{ $item->id }}')" 
                                        title="Hapus Kategori" 
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="{{ $hp ? 'col-span-full py-16 text-center bg-white rounded-2xl border border-gray-200/90' : 'col-span-full py-12 text-center text-slate-400' }}">
                        <div class="{{ $hp ? 'w-12 h-12 rounded-full bg-gray-50 border border-gray-200 text-gray-400 flex items-center justify-center mx-auto mb-3' : 'w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3' }}">
                            <i data-lucide="tags" class="w-5 h-5"></i>
                        </div>
                        <p class="{{ $hp ? 'font-semibold text-hpanel-text text-sm' : 'font-bold text-slate-700 text-sm' }}">Tidak ada data kategori ditemukan</p>
                        <p class="{{ $hp ? 'text-xs text-gray-500 mt-1' : 'text-xs text-slate-400 mt-1' }}">Coba sesuaikan kata kunci pencarian atau tambah kategori baru.</p>
                    </div>
                @endforelse
            </div>

            <!-- Pagination for Grid -->
            <x-table.card padding="p-4">
                {{ $kategoriList->links() }}
            </x-table.card>
        @endif

    </div>


    <!-- ========================================================= -->
    <!-- MODAL FORM (TAMBAH / EDIT KATEGORI)                       -->
    <!-- ========================================================= -->
    @if($tampilkanModalForm)
        <x-ui.dialog
            :title="$editKategoriId ? 'Edit Kategori ' . ucfirst($tipeKategori) : 'Tambah Kategori ' . ucfirst($tipeKategori) . ' Baru'"
            :subtitle="'Modul sasaran: ' . $tipeKategori"
            max-width="max-w-[600px]"
            on-close="tutupModalForm">
            <form wire:submit.prevent="simpan" class="space-y-4 {{ $hp ? 'text-[13.5px]' : 'text-xs' }}">
                    
                    <!-- Modul Selector (Hanya saat tambah baru) -->
                    @if(!$editKategoriId)
                        <div>
                            <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Pilih Modul Sasaran *</label>
                            <div class="grid grid-cols-3 gap-2">
                                <button 
                                    type="button" 
                                    wire:click="$set('tipeKategori', 'berita')"
                                    class="{{ $hp ? 'py-2 px-3 rounded-lg border text-center font-medium transition-all cursor-pointer flex items-center justify-center gap-1.5 text-[12.5px]' : 'py-2.5 px-3 rounded-xl border text-center font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5' }} {{ $tipeKategori === 'berita' ? ($hp ? 'bg-hpanel-purpleLight border-hpanel-purple/40 text-hpanel-purple' : 'bg-emerald-50 border-emerald-500 text-emerald-800 ring-2 ring-emerald-500/20') : ($hp ? 'border-gray-200 text-hpanel-muted hover:bg-gray-50' : 'border-slate-200 text-slate-600 hover:bg-slate-50') }}"
                                >
                                    <i data-lucide="newspaper" class="w-3.5 h-3.5"></i>
                                    <span>Berita</span>
                                </button>
                                <button 
                                    type="button" 
                                    wire:click="$set('tipeKategori', 'galeri')"
                                    class="{{ $hp ? 'py-2 px-3 rounded-lg border text-center font-medium transition-all cursor-pointer flex items-center justify-center gap-1.5 text-[12.5px]' : 'py-2.5 px-3 rounded-xl border text-center font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5' }} {{ $tipeKategori === 'galeri' ? ($hp ? 'bg-hpanel-purpleLight border-hpanel-purple/40 text-hpanel-purple' : 'bg-blue-50 border-[#0049B8] text-[#0049B8] ring-2 ring-blue-500/20') : ($hp ? 'border-gray-200 text-hpanel-muted hover:bg-gray-50' : 'border-slate-200 text-slate-600 hover:bg-slate-50') }}"
                                >
                                    <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                    <span>Galeri Foto</span>
                                </button>
                                <button 
                                    type="button" 
                                    wire:click="$set('tipeKategori', 'unduhan')"
                                    class="{{ $hp ? 'py-2 px-3 rounded-lg border text-center font-medium transition-all cursor-pointer flex items-center justify-center gap-1.5 text-[12.5px]' : 'py-2.5 px-3 rounded-xl border text-center font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5' }} {{ $tipeKategori === 'unduhan' ? ($hp ? 'bg-hpanel-purpleLight border-hpanel-purple/40 text-hpanel-purple' : 'bg-amber-50 border-amber-500 text-amber-800 ring-2 ring-amber-500/20') : ($hp ? 'border-gray-200 text-hpanel-muted hover:bg-gray-50' : 'border-slate-200 text-slate-600 hover:bg-slate-50') }}"
                                >
                                    <i data-lucide="file-down" class="w-3.5 h-3.5"></i>
                                    <span>Unduhan</span>
                                </button>
                            </div>
                        </div>
                    @endif

                    <!-- Nama Kategori -->
                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Nama Kategori *</label>
                        <input 
                            type="text" 
                            wire:model.live.debounce.250ms="nama_kategori"
                            placeholder="Contoh: Prestasi Olahraga, Liputan Khusus, SK Pengurus..." 
                            class="{{ $hp ? 'w-full h-10 px-3.5 bg-white border border-gray-200/90 rounded-xl text-[13.5px] font-normal text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all"
                            required
                        >
                        @error('nama_kategori') <p class="{{ $hp ? 'text-hpanel-red text-[11.5px] mt-1 font-medium' : 'text-rose-600 text-[11px] mt-1 font-bold' }}">{{ $message }}</p> @enderror
                    </div>

                    <!-- Slug URL -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-bold text-slate-700 uppercase tracking-wider">Slug URL *</label>
                            <button type="button" wire:click="$set('slugManual', true)" class="text-[10px] text-[#0049B8] font-bold hover:underline cursor-pointer">
                                Edit Manual
                            </button>
                        </div>
                        <div class="flex items-center">
                            <span class="{{ $hp ? 'h-10 px-3 flex items-center bg-gray-50 border border-r-0 border-gray-200/90 rounded-l-xl text-[13px] font-mono text-hpanel-muted' : 'px-3.5 py-3 bg-slate-100 border border-r-0 border-slate-200 rounded-l-2xl text-xs font-mono text-slate-500' }}">/kategori/</span>
                            <input 
                                type="text" 
                                wire:model="slug"
                                placeholder="prestasi-olahraga" 
                                class="{{ $hp ? 'w-full h-10 px-3.5 bg-white border border-gray-200/90 rounded-r-xl text-[13px] font-mono text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-r-2xl text-xs font-mono font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all"
                                required
                            >
                        </div>
                        @error('slug') <p class="{{ $hp ? 'text-hpanel-red text-[11.5px] mt-1 font-medium' : 'text-rose-600 text-[11px] mt-1 font-bold' }}">{{ $message }}</p> @enderror
                    </div>

                    <!-- Pilihan Warna & Badge Preview -->
                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Warna Aksen & Badge *</label>
                        <div class="flex items-center gap-2 mb-3 flex-wrap">
                            @foreach($presetWarna as $hex => $label)
                                <button 
                                    type="button" 
                                    wire:click="setKodeWarna('{{ $hex }}')"
                                    class="w-7 h-7 rounded-full transition-transform cursor-pointer shadow-2xs {{ $kode_warna_hex === $hex ? 'ring-3 ring-offset-2 ring-slate-900 scale-110' : 'hover:scale-105' }}"
                                    style="background-color: {{ $hex }}"
                                    title="{{ $label }} ({{ $hex }})"
                                ></button>
                            @endforeach
                            <input 
                                type="color" 
                                wire:model.live="kode_warna_hex" 
                                class="w-8 h-8 rounded-xl cursor-pointer border border-slate-200 p-0.5 bg-white shadow-2xs" 
                                title="Pilih warna kustom"
                            >
                        </div>

                        <!-- Live Preview Badge -->
                        <div class="{{ $hp ? 'p-3 bg-gray-50 rounded-xl border border-gray-200/90 flex items-center justify-between' : 'p-3.5 bg-slate-50 rounded-2xl border border-slate-200/90 flex items-center justify-between' }}">
                            <span class="{{ $hp ? 'text-[12.5px] text-hpanel-muted font-medium' : 'text-xs text-slate-500 font-semibold' }}">Simulasi Badge:</span>
                            <span 
                                class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider border shadow-2xs' }}"
                                style="background-color: {{ $kode_warna_hex }}15; color: {{ $kode_warna_hex }}; border-color: {{ $kode_warna_hex }}30;"
                            >
                                <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ $kode_warna_hex }}"></span>
                                <span>{{ $nama_kategori ?: 'Contoh Kategori' }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Deskripsi -->
                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Deskripsi Singkat (Opsional)</label>
                        <textarea 
                            wire:model="deskripsi"
                            rows="2"
                            placeholder="Tuliskan keterangan singkat mengenai pengelompokan kategori ini..."
                            class="{{ $hp ? 'w-full px-3.5 py-2.5 bg-white border border-gray-200/90 rounded-xl text-[13.5px] font-normal text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 resize-none' : 'w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] resize-none' }} transition-all"
                        ></textarea>
                        @error('deskripsi') <p class="{{ $hp ? 'text-hpanel-red text-[11.5px] mt-1 font-medium' : 'text-rose-600 text-[11px] mt-1 font-bold' }}">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-5">
                        <button 
                            type="button" 
                            wire:click="tutupModalForm" 
                            class="{{ $hp ? 'h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px]' : 'px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider' }} transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="{{ $hp ? 'h-9 px-4 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] shadow-sm' : 'px-6 py-2.5 rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-black text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20' }} transition-all cursor-pointer active:scale-95"
                        >
                            {{ $editKategoriId ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                        </button>
                    </div>

                </form>
        </x-ui.dialog>
    @endif


    <!-- ========================================================= -->
    <!-- MODAL KONFIRMASI HAPUS                                    -->
    <!-- ========================================================= -->
    @if($tampilkanModalHapus)
        <x-ui.dialog
            :title="'Hapus Kategori ' . ucfirst($hapusTipeKategori) . '?'"
            subtitle="Tindakan ini tidak dapat dibatalkan."
            max-width="max-w-[440px]"
            on-close="batalHapus">
            <div class="space-y-4 text-[13.5px]">
                <p class="text-gray-600 leading-relaxed">
                    Apakah Anda yakin ingin menghapus kategori
                    <span class="font-semibold text-hpanel-text">"{{ $hapusKategoriNama }}"</span>?
                </p>

                @if($hapusLinkedCount > 0)
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[12.5px] flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                        <div>
                            <strong class="font-semibold block">Kategori Masih Digunakan</strong>
                            Terdapat <span class="font-semibold">{{ $hapusLinkedCount }} item</span> yang terhubung ke kategori ini. Kategori tidak dapat dihapus sebelum data terkait dipindahkan atau dihapus.
                        </div>
                    </div>
                @endif

                @if($hapusSampahCount > 0)
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-[12.5px] flex items-start gap-3">
                        <i data-lucide="trash-2" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                        <div>
                            <strong class="font-semibold block">Data di Tempat Sampah Ikut Terhapus</strong>
                            Ada <span class="font-semibold">{{ number_format($hapusSampahCount) }} {{ $hapusLabelItem }}</span> di tempat sampah yang masih tercatat memakai kategori ini. Data tersebut akan dihapus permanen bersama kategorinya.
                        </div>
                    </div>
                @endif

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
                        wire:click="eksekusiHapus" 
                        @if($hapusLinkedCount > 0) disabled @endif
                        class="h-9 px-4 rounded-lg bg-hpanel-red hover:brightness-95 disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold text-[13px] shadow-sm transition-all cursor-pointer inline-flex items-center gap-2"
                    >
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                        <span>Ya, Hapus Sekarang</span>
                    </button>
                </div>
            </div>
        </x-ui.dialog>
    @endif

</div>
