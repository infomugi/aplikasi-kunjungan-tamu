@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="space-y-6">

    <!-- FLASH NOTIFICATION -->
    @if(session()->has('pesan'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text text-[13px] flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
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

    @if($mode === 'tabel')
        <!-- ========================================== -->
        <!-- VIEW MODE: TABEL DAFTAR DOKUMEN UNDUHAN   -->
        <!-- ========================================== -->
        <div wire:key="unduhan-view-tabel" class="space-y-6">

            <!-- 1. HEADER & PRIMARY ACTION (COMPACT PRO COMPONENT) -->
            <x-table.header
                title="Kelola Berkas & Unduhan"
                subtitle="Upload dan kelola regulasi, formulir, panduan, juknis, dan berkas informasi publik."
                badge="Repositori Publik • Dokumen & Regulasi"
                icon="file-text"
                color="idds"
            >
                <x-slot:actions>
                    <button 
                        type="button" 
                        wire:click="bukaFormTambah" 
                        class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $hp ? 'bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] border border-hpanel-purple shadow-sm' : 'sm:px-5 sm:py-2.5 sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 hover:shadow-lg' }} transition-all cursor-pointer active:scale-95 group"
                    >
                        <i data-lucide="file-plus" class="w-4 h-4"></i>
                        <span>Unggah Dokumen</span>
                    </button>
                </x-slot:actions>
            </x-table.header>

            <!-- 2. FULL-WIDTH KPI METRIC STATS (4 Cards Symmetric Grid) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 w-full">
                <x-table.stats-card
                    title="Total Dokumen"
                    :value="number_format($totalDokumen)"
                    unit="Berkas"
                    subtitle="Semua file terarsip"
                    icon="files"
                    color="idds"
                    :active="$kategoriDipilih === 'Semua' && $statusDipilih === 'Semua'"
                    loading-target="resetSemuaFilter, setFilterKategori, setFilterStatus"
                    wire:click="resetSemuaFilter"
                />

                <x-table.stats-card
                    title="Dokumen Publik"
                    :value="number_format($totalPublik)"
                    unit="Tampil"
                    subtitle="Dapat diunduh publik"
                    icon="globe"
                    color="emerald"
                    :pulse="true"
                    :active="$statusDipilih === 'publik'"
                    loading-target="setFilterStatus"
                    wire:click="setFilterStatus('publik')"
                />

                <x-table.stats-card
                    title="Dokumen Privat"
                    :value="number_format($totalPrivat)"
                    unit="Privat"
                    subtitle="Arsip internal"
                    icon="lock"
                    color="slate"
                    :active="$statusDipilih === 'privat'"
                    loading-target="setFilterStatus"
                    wire:click="setFilterStatus('privat')"
                />

                <x-table.stats-card
                    title="Total Diunduh"
                    :value="number_format($totalHits)"
                    unit="Kali"
                    subtitle="Akumulasi unduhan"
                    icon="download"
                    color="amber"
                    loading-target="cari, setFilterKategori"
                />
            </div>

            <!-- 3. FILTER & SEARCH TOOLBAR -->
            <x-table.filter-bar search-placeholder="Cari judul dokumen, deskripsi berkas..." search-model="cari">
                <x-slot:top>
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 scrollbar-none w-full">
                        <button 
                            type="button"
                            wire:click="setFilterKategori('Semua')" 
                            class="transition-all cursor-pointer whitespace-nowrap shrink-0 flex items-center gap-1.5 {{ $hp ? 'px-2.5 py-1 rounded-md text-[12px] font-medium ' . ($kategoriDipilih === 'Semua' ? 'bg-hpanel-purple text-white shadow-sm' : 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text') : 'px-4 py-2 rounded-2xl text-xs font-bold ' . ($kategoriDipilih === 'Semua' ? 'bg-[#0049B8] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:text-slate-900 hover:bg-slate-200/80') }}"
                        >
                            <span>Semua Kategori</span>
                            <span class="{{ $hp ? 'px-1.5 py-0.5 rounded-md text-[10px] font-semibold ' . ($kategoriDipilih === 'Semua' ? 'bg-white/20 text-white' : 'bg-gray-200/80 text-gray-600') : 'px-1.5 py-0.5 rounded-full text-[10px] ' . ($kategoriDipilih === 'Semua' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600') }}">{{ $totalDokumen }}</span>
                        </button>

                        @foreach($kategoriList as $k)
                            <button 
                                type="button"
                                wire:click="setFilterKategori('{{ $k->id }}')" 
                                class="whitespace-nowrap shrink-0 transition-all cursor-pointer flex items-center gap-2 {{ $hp ? 'px-2.5 py-1 rounded-md text-[12px] font-medium ' . ($kategoriDipilih === $k->id ? 'bg-hpanel-purple text-white shadow-sm' : 'text-hpanel-muted hover:bg-gray-100 hover:text-hpanel-text') : 'px-3.5 py-2 rounded-2xl text-xs font-bold ' . ($kategoriDipilih === $k->id ? 'bg-[#0049B8] text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:text-slate-900 hover:bg-slate-200/80') }}"
                            >
                                <i data-lucide="folder" class="w-3.5 h-3.5 {{ $kategoriDipilih === $k->id ? 'text-white' : ($hp ? 'text-hpanel-muted' : 'text-[#0049B8]') }}"></i>
                                <span>{{ $k->nama_kategori }}</span>
                                <span class="{{ $hp ? 'px-1.5 py-0.5 rounded-md text-[10px] font-semibold ' . ($kategoriDipilih === $k->id ? 'bg-white/20 text-white' : 'bg-gray-200/80 text-gray-600') : 'px-1.5 py-0.5 rounded-full text-[10px] ' . ($kategoriDipilih === $k->id ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600') }}">{{ $k->unduhan_count }}</span>
                            </button>
                        @endforeach
                    </div>
                </x-slot:top>

                <x-slot:actions>
                    <!-- Status Filter -->
                    <select wire:model.live="statusDipilih" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'px-3 py-2 bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200 text-slate-700 rounded-xl text-xs font-bold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all cursor-pointer">
                        <option value="Semua">Semua Akses</option>
                        <option value="publik">Publik</option>
                        <option value="privat">Privat</option>
                    </select>

                    <!-- Sort By -->
                    <select wire:model.live="sortField" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'px-3 py-2 bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200 text-slate-700 rounded-xl text-xs font-bold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all cursor-pointer">
                        <option value="dibuat_pada">Urutan: Tanggal Rilis</option>
                        <option value="judul_dokumen">Urutan: Judul (A-Z)</option>
                        <option value="jumlah_unduhan">Urutan: Terpopuler</option>
                    </select>

                    <!-- Direction -->
                    <select wire:model.live="sortDirection" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'px-3 py-2 bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200 text-slate-700 rounded-xl text-xs font-bold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all cursor-pointer">
                        <option value="desc">Terbaru (DESC)</option>
                        <option value="asc">Terlama (ASC)</option>
                    </select>

                    <!-- Per Page -->
                    <select wire:model.live="perPage" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'px-3 py-2 bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200 text-slate-700 rounded-xl text-xs font-bold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all cursor-pointer">
                        <option value="10">10 / hal</option>
                        <option value="25">25 / hal</option>
                        <option value="50">50 / hal</option>
                    </select>

                    <!-- View Switcher with localStorage persistence -->
                    <div 
                        x-data="{
                            mode: localStorage.getItem('kormi_unduhan_view') || @js($tampilanMode),
                            setMode(val) {
                                this.mode = val;
                                localStorage.setItem('kormi_unduhan_view', val);
                                $wire.set('tampilanMode', val);
                            }
                        }"
                        x-init="
                            if (localStorage.getItem('kormi_unduhan_view') && localStorage.getItem('kormi_unduhan_view') !== @js($tampilanMode)) {
                                $wire.set('tampilanMode', localStorage.getItem('kormi_unduhan_view'));
                            }
                        "
                        class="flex items-center p-0.5 shrink-0 h-8 {{ $hp ? 'bg-gray-100 rounded-lg border border-gray-200' : 'bg-slate-100 rounded-2xl border border-slate-200' }}"
                    >
                        <button 
                            type="button" 
                            @click="setMode('tabel')" 
                            :class="mode === 'tabel' ? '{{ $hp ? 'bg-white text-hpanel-text shadow-xs font-medium' : 'bg-white text-slate-900 shadow-2xs font-bold' }}' : '{{ $hp ? 'text-hpanel-muted hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'"
                            class="{{ $hp ? 'p-1 rounded-md' : 'p-1.5 rounded-xl' }} transition-all cursor-pointer flex items-center justify-center"
                            title="Tampilan Datatable"
                        >
                            <i data-lucide="list" class="{{ $hp ? 'w-3.5 h-3.5' : 'w-4 h-4' }}"></i>
                        </button>
                        <button 
                            type="button" 
                            @click="setMode('grid')" 
                            :class="mode === 'grid' ? '{{ $hp ? 'bg-white text-hpanel-text shadow-xs font-medium' : 'bg-white text-slate-900 shadow-2xs font-bold' }}' : '{{ $hp ? 'text-hpanel-muted hover:text-hpanel-text' : 'text-slate-400 hover:text-slate-700' }}'"
                            class="{{ $hp ? 'p-1 rounded-md' : 'p-1.5 rounded-xl' }} transition-all cursor-pointer flex items-center justify-center"
                            title="Tampilan Grid Kartu"
                        >
                            <i data-lucide="layout-grid" class="{{ $hp ? 'w-3.5 h-3.5' : 'w-4 h-4' }}"></i>
                        </button>
                    </div>
                </x-slot:actions>
            </x-table.filter-bar>

            <!-- 4. FLOATING BULK ACTIONS BAR -->
            <x-table.bulk-bar :count="count($selectedUnduhan)" label="dokumen dipilih" reset-action="resetSelection">
                <button 
                    type="button" 
                    wire:click="bulkPublish" 
                    class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-green hover:border-hpanel-green/50 hover:bg-hpanel-green/5 transition-all cursor-pointer flex items-center gap-1.5 shadow-sm' : 'px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 shadow-xs' }}"
                >
                    <i data-lucide="globe" class="w-3.5 h-3.5"></i>
                    <span>Jadikan Publik</span>
                </button>

                <button 
                    type="button" 
                    wire:click="bulkPrivate" 
                    class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-text hover:border-gray-300 hover:bg-gray-50 transition-all cursor-pointer flex items-center gap-1.5 shadow-sm' : 'px-3 py-1.5 rounded-xl bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 shadow-xs' }}"
                >
                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                    <span>Jadikan Privat</span>
                </button>

                <button 
                    type="button" 
                    wire:click="bulkDelete" 
                    wire:confirm="Yakin ingin menghapus {{ count($selectedUnduhan) }} dokumen terpilih secara permanen?"
                    class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-red hover:border-hpanel-red/50 hover:bg-hpanel-red/5 transition-all cursor-pointer flex items-center gap-1.5 shadow-sm' : 'px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all cursor-pointer flex items-center gap-1.5 shadow-xs' }}"
                >
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    <span>Hapus Terpilih</span>
                </button>
            </x-table.bulk-bar>

            <!-- 5. CONTENT (DATATABLE & GRID CARDS) -->
            @if($tampilanMode === 'tabel')
                <x-table.card>
                    <x-table.table loading-target="cari, kategoriDipilih, statusDipilih, sortField, sortDirection, perPage, gotoPage, nextPage, previousPage">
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
                                    sort-field="judul_dokumen" 
                                    :current-sort="$sortField" 
                                    :current-direction="$sortDirection"
                                >
                                    Informasi Dokumen
                                </x-table.th>
                                <x-table.th>Kategori</x-table.th>
                                <x-table.th align="center">Format</x-table.th>
                                <x-table.th>Ukuran</x-table.th>
                                <x-table.th 
                                    align="center" 
                                    sortable 
                                    sort-field="jumlah_unduhan" 
                                    :current-sort="$sortField" 
                                    :current-direction="$sortDirection"
                                >
                                    Total Unduhan
                                </x-table.th>
                                <x-table.th align="center">Akses</x-table.th>
                                <x-table.th align="right">Aksi</x-table.th>
                            </tr>
                        </x-table.thead>
                        <x-table.tbody>
                            @forelse($unduhanList as $u)
                                <x-table.tr wire:key="row-unduhan-{{ $u->id }}" :selected="in_array($u->id, $selectedUnduhan)">
                                    <!-- Checkbox -->
                                    <x-table.td align="center" class="!px-3.5 w-10">
                                        <input 
                                            type="checkbox" 
                                            wire:model.live="selectedUnduhan" 
                                            value="{{ $u->id }}" 
                                            class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer' }}"
                                        >
                                    </x-table.td>

                                    <!-- Document Title -->
                                    <x-table.td>
                                        <div class="flex items-center gap-3 max-w-lg">
                                            <div class="{{ $hp ? 'w-8 h-8 rounded-lg' : 'w-10 h-10 rounded-2xl' }} flex items-center justify-center shrink-0 font-black text-xs {{ $hp
                                                ? (strtoupper($u->ekstensi_berkas) === 'PDF' ? 'bg-[#FDECF1] text-[#D63163] border border-[#F6CBDA]' : (in_array(strtoupper($u->ekstensi_berkas), ['DOC', 'DOCX']) ? 'bg-[#EEF4FF] text-[#2F6FED] border border-[#D6E4FF]' : 'bg-gray-50 text-hpanel-muted border border-gray-200/80'))
                                                : (strtoupper($u->ekstensi_berkas) === 'PDF' ? 'bg-rose-50 text-rose-600 border border-rose-100' : (in_array(strtoupper($u->ekstensi_berkas), ['DOC', 'DOCX']) ? 'bg-blue-50 text-blue-600 border border-blue-100' : 'bg-[#EDF8FF] text-[#0049B8] border border-[#B5E1FF]')) }}">
                                                <i data-lucide="file-text" class="{{ $hp ? 'w-4 h-4' : 'w-5 h-5' }}"></i>
                                            </div>
                                            <div class="min-w-0 space-y-0.5">
                                                <a 
                                                    href="javascript:void(0)" 
                                                    wire:click="bukaFormEdit('{{ $u->id }}')" 
                                                    class="{{ $hp ? 'font-semibold text-hpanel-text text-[13px] hover:text-hpanel-purple' : 'font-black text-slate-900 text-xs hover:text-[#0049B8]' }} line-clamp-1 leading-tight transition-colors cursor-pointer"
                                                >
                                                    {{ $u->judul_dokumen }}
                                                </a>
                                                <span class="{{ $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11px] text-slate-400 font-medium' }}">Oleh: {{ $u->pengunggah->nama_lengkap ?? 'Admin KORMI' }} • {{ \Carbon\Carbon::parse($u->dibuat_pada)->format('d M Y') }}</span>
                                            </div>
                                        </div>
                                    </x-table.td>

                                    <!-- Category -->
                                    <x-table.td>
                                        <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11.5px] font-medium normal-case tracking-normal bg-gray-50 text-hpanel-text border border-gray-200/80' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200' }}">
                                            <i data-lucide="folder" class="w-3 h-3 {{ $hp ? 'text-hpanel-muted' : 'text-[#0049B8]' }}"></i>
                                            <span>{{ $u->kategori->nama_kategori ?? '-' }}</span>
                                        </span>
                                    </x-table.td>

                                    <!-- Format -->
                                    <x-table.td align="center">
                                        <span class="{{ $hp ? 'px-2 py-0.5 rounded-md text-[10.5px] font-semibold tracking-wide ' . (strtoupper($u->ekstensi_berkas) === 'PDF' ? 'bg-[#FDECF1] text-[#D63163] border border-[#F6CBDA]' : 'bg-gray-100 text-hpanel-muted border border-gray-200') : 'px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider ' . (strtoupper($u->ekstensi_berkas) === 'PDF' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-blue-50 text-blue-700 border border-blue-200') }}">
                                            {{ $u->ekstensi_berkas }}
                                        </span>
                                    </x-table.td>

                                    <!-- File Size -->
                                    <x-table.td class="{{ $hp ? 'text-hpanel-muted font-normal text-[12.5px] whitespace-nowrap' : 'text-slate-500 font-bold' }}">
                                        {{ $u->ukuran_berkas }}
                                    </x-table.td>

                                    <!-- Downloads Count -->
                                    <x-table.td align="center">
                                        <span class="{{ $hp ? 'inline-flex items-center gap-1 text-[12.5px] font-medium text-hpanel-text' : 'inline-flex items-center gap-1 font-black text-slate-800 bg-slate-100 px-3 py-1 rounded-xl text-xs' }}">
                                            <i data-lucide="download-cloud" class="w-3.5 h-3.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                                            {{ number_format($u->jumlah_unduhan) }}x
                                        </span>
                                    </x-table.td>

                                    <!-- Public Status -->
                                    <x-table.td align="center">
                                        <button 
                                            type="button"
                                            wire:click="toggleStatusPublik('{{ $u->id }}')" 
                                            class="{{ $hp ? 'px-2.5 py-0.5 rounded-full text-[10.5px] font-semibold transition-all cursor-pointer ' . ($u->status_publik ? 'bg-hpanel-purpleLight text-hpanel-purple border border-hpanel-purple/20' : 'bg-gray-100 text-hpanel-muted border border-gray-200') : 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer ' . ($u->status_publik ? 'bg-[#EDF8FF] text-[#0049B8] border border-[#B5E1FF] hover:scale-105' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:scale-105') }}"
                                            title="Ubah status akses"
                                        >
                                            {{ $u->status_publik ? 'Publik' : 'Privat' }}
                                        </button>
                                    </x-table.td>

                                    <!-- Actions -->
                                    <x-table.td align="right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <x-table.action-btn 
                                                size="sm"
                                                variant="info" 
                                                icon="eye" 
                                                loading-target="bukaPreview('{{ $u->id }}')"
                                                wire:click="bukaPreview('{{ $u->id }}')" 
                                                title="Pratinjau / Preview Dokumen" 
                                            />

                                            <x-table.action-btn 
                                                size="sm"
                                                variant="success" 
                                                icon="edit-3" 
                                                loading-target="bukaFormEdit('{{ $u->id }}')"
                                                wire:click="bukaFormEdit('{{ $u->id }}')" 
                                                title="Edit Dokumen" 
                                            />

                                            <x-table.action-btn 
                                                size="sm"
                                                variant="danger" 
                                                icon="trash-2" 
                                                loading-target="hapus('{{ $u->id }}')"
                                                wire:click="hapus('{{ $u->id }}')" 
                                                wire:confirm="Yakin ingin menghapus dokumen ini dari repositori unduhan?"
                                                title="Hapus Dokumen" 
                                            />
                                        </div>
                                    </x-table.td>
                                </x-table.tr>
                            @empty
                                <x-table.empty 
                                    colspan="8" 
                                    icon="files" 
                                    title="Belum ada berkas unduhan" 
                                    description="Silakan unggah dokumen regulasi atau SK baru ke sistem."
                                />
                            @endforelse
                        </x-table.tbody>
                    </x-table.table>

                    @if($unduhanList->hasPages())
                        <x-slot:footer>
                            <div class="px-4 py-3 flex items-center justify-between">
                                {{ $unduhanList->links() }}
                            </div>
                        </x-slot:footer>
                    @endif
                </x-table.card>
            @else
                <!-- GRID VIEW FOR DOCUMENTS -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @forelse($unduhanList as $u)
                        <div class="{{ $hp ? 'bg-white rounded-2xl border border-gray-200/90 shadow-[0_1px_3px_rgba(0,0,0,0.02)] hover:border-gray-300 transition-colors p-4 flex flex-col justify-between group' : 'bg-white rounded-3xl border border-slate-200/80 shadow-xs hover:shadow-md transition-all p-5 flex flex-col justify-between group' }}">
                            <div>
                                <div class="flex items-start justify-between gap-3 mb-3">
                                    <span class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-gray-50 text-hpanel-text border border-gray-200/90' : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200' }}">
                                        <i data-lucide="folder" class="w-3 h-3 {{ $hp ? 'text-hpanel-muted' : 'text-[#0049B8]' }}"></i>
                                        <span>{{ $u->kategori->nama_kategori ?? '-' }}</span>
                                    </span>

                                    <button 
                                        type="button"
                                        wire:click="toggleStatusPublik('{{ $u->id }}')" 
                                        class="{{ $hp ? 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-medium transition-colors cursor-pointer text-hpanel-text hover:text-hpanel-purple' : 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider transition-all cursor-pointer ' . ($u->status_publik ? 'bg-[#EDF8FF] text-[#0049B8] border border-[#B5E1FF]' : 'bg-slate-100 text-slate-500 border border-slate-200') }}"
                                    >
                                        @if($hp)
                                            <i data-lucide="{{ $u->status_publik ? 'check-circle-2' : 'x-circle' }}" class="w-3.5 h-3.5 {{ $u->status_publik ? 'text-hpanel-green' : 'text-hpanel-red' }}"></i>
                                        @endif
                                        {{ $u->status_publik ? 'Publik' : 'Privat' }}
                                    </button>
                                </div>

                                <div class="flex items-start gap-3.5">
                                    <div class="{{ $hp ? 'w-10 h-10 rounded-lg' : 'w-12 h-12 rounded-2xl' }} flex items-center justify-center shrink-0 font-bold text-xs {{ strtoupper($u->ekstensi_berkas) === 'PDF' ? 'bg-rose-50 text-rose-600 border border-rose-100' : 'bg-blue-50 text-blue-600 border border-blue-100' }}">
                                        <i data-lucide="file-text" class="{{ $hp ? 'w-5 h-5' : 'w-6 h-6' }}"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="{{ $hp ? 'font-semibold text-hpanel-text text-[13.5px] group-hover:text-hpanel-purple transition-colors line-clamp-2 leading-snug' : 'font-black text-slate-900 text-sm group-hover:text-[#0049B8] transition-colors line-clamp-2 leading-snug' }}">
                                            {{ $u->judul_dokumen }}
                                        </h3>
                                        <p class="{{ $hp ? 'text-[11.5px] text-hpanel-muted mt-1' : 'text-[11px] text-slate-400 mt-1' }}">
                                            {{ $u->ukuran_berkas }} {{ $u->ukuran_berkas ? '•' : '' }} {{ \Carbon\Carbon::parse($u->dibuat_pada)->format('d M Y') }}
                                        </p>
                                    </div>
                                </div>

                                @if($u->deskripsi_singkat)
                                    <p class="{{ $hp ? 'text-[12px] text-hpanel-muted line-clamp-2 mt-3 bg-gray-50 p-2.5 rounded-lg border border-gray-100' : 'text-xs text-slate-500 line-clamp-2 mt-3 bg-slate-50 p-2.5 rounded-xl border border-slate-100' }}">
                                        {{ $u->deskripsi_singkat }}
                                    </p>
                                @endif
                            </div>

                            <div class="{{ $hp ? 'flex items-center justify-between pt-3 mt-3 border-t border-gray-100' : 'flex items-center justify-between pt-4 mt-4 border-t border-slate-100' }}">
                                <span class="{{ $hp ? 'inline-flex items-center gap-1 font-medium text-hpanel-muted text-[12px]' : 'inline-flex items-center gap-1 font-bold text-slate-500 text-xs' }}">
                                    <i data-lucide="download-cloud" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>{{ number_format($u->jumlah_unduhan) }}x unduh</span>
                                </span>

                                <div class="flex items-center gap-1.5">
                                    <x-table.action-btn 
                                        size="sm"
                                        variant="info" 
                                        icon="eye" 
                                        loading-target="bukaPreview('{{ $u->id }}')"
                                        wire:click="bukaPreview('{{ $u->id }}')" 
                                        title="Pratinjau / Preview Dokumen" 
                                    />

                                    <x-table.action-btn 
                                        size="sm"
                                        variant="success" 
                                        icon="edit-3" 
                                        loading-target="bukaFormEdit('{{ $u->id }}')"
                                        wire:click="bukaFormEdit('{{ $u->id }}')" 
                                        title="Edit Dokumen" 
                                    />

                                    <x-table.action-btn 
                                        size="sm"
                                        variant="danger" 
                                        icon="trash-2" 
                                        loading-target="hapus('{{ $u->id }}')"
                                        wire:click="hapus('{{ $u->id }}')" 
                                        wire:confirm="Yakin ingin menghapus dokumen ini dari repositori unduhan?"
                                        title="Hapus Dokumen" 
                                    />
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="{{ $hp ? 'col-span-full py-16 text-center bg-white rounded-2xl border border-gray-200/90' : 'col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200' }}">
                            <i data-lucide="files" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
                            <p class="{{ $hp ? 'text-sm font-semibold text-hpanel-text' : 'text-sm font-bold text-slate-600' }}">Belum ada berkas unduhan ditemukan.</p>
                            <button type="button" wire:click="bukaFormTambah" class="{{ $hp ? 'mt-4 px-4 py-2 rounded-xl bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] shadow-sm' : 'mt-4 px-5 py-2.5 rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-bold text-xs' }} cursor-pointer">
                                + Unggah Dokumen Baru
                            </button>
                        </div>
                    @endforelse
                </div>

                @if($unduhanList->hasPages())
                    <div class="mt-4">
                        {{ $unduhanList->links() }}
                    </div>
                @endif
            @endif
        </div>

    @elseif($mode === 'form')
        <!-- ========================================== -->
        <!-- VIEW MODE: IN-PAGE FORM DOKUMEN UNDUHAN   -->
        <!-- ========================================== -->
        <div class="space-y-6 animate-in fade-in duration-150 max-w-7xl mx-auto">
            <!-- 1. FORM HEADER BANNER -->
            <x-form.header 
                :title="$unduhanId ? 'Edit Data Berkas & Regulasi' : 'Unggah Berkas Baru ke Portal'"
                subtitle="Isi detail informasi dokumen, pilih kategori berkas, dan unggah file lampiran resmi."
                :badge="$unduhanId ? 'Mode Edit Dokumen' : 'Dokumen Baru'"
                icon="files"
            >
                <x-slot:actions>
                    <x-form.button 
                        variant="ghost" 
                        size="default" 
                        icon="arrow-left" 
                        wire:click="kembaliKeTabel"
                    >
                        Batal
                    </x-form.button>
                    <x-form.button 
                        variant="primary" 
                        size="default" 
                        icon="check" 
                        loading-target="simpan"
                        wire:click="simpan"
                    >
                        {{ $unduhanId ? 'Perbarui Dokumen' : 'Simpan Dokumen' }}
                    </x-form.button>
                </x-slot:actions>
            </x-form.header>

            <!-- 2. MAIN FORM CONTENT -->
            <form wire:submit.prevent="simpan" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Left Column (8 cols): Metadata & Berkas Upload -->
                    <div class="lg:col-span-8 space-y-6">
                        <x-form.card 
                            title="Informasi Utama Dokumen" 
                            subtitle="Judul resmi, klasifikasi kategori, dan deskripsi ringkas."
                            icon="file-text"
                            size="default"
                        >
                            <!-- Judul Dokumen -->
                            <x-form.field label="Judul Dokumen / Nama Regulasi" name="judul_dokumen" :required="true">
                                <x-form.input 
                                    name="judul_dokumen" 
                                    wire:model="judul_dokumen" 
                                    placeholder="Contoh: SK Penetapan Cabang Olahraga FORKAB 2026..." 
                                    size="lg"
                                    icon="file-type"
                                />
                            </x-form.field>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Kategori Dokumen -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-bold text-slate-700">
                                            Kategori Dokumen <span class="text-rose-500">*</span>
                                        </label>
                                        <button 
                                            type="button" 
                                            wire:click="bukaModalKategori" 
                                            class="text-[11px] font-bold text-[#0049B8] hover:text-[#003580] hover:underline inline-flex items-center gap-1 cursor-pointer"
                                        >
                                            <i data-lucide="plus" class="w-3 h-3"></i>
                                            <span>+ Kategori Baru</span>
                                        </button>
                                    </div>
                                    <x-form.select name="kategori_id" wire:model="kategori_id">
                                        @foreach($kategoriList as $k)
                                            <option value="{{ $k->id }}">{{ $k->nama_kategori }}</option>
                                        @endforeach
                                    </x-form.select>
                                    @error('kategori_id')
                                        <p class="mt-1 text-[11px] font-semibold text-rose-500">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Akses Publikasi -->
                                <x-form.field label="Status Akses Publik" name="status_publik">
                                    <div class="h-[46px] px-4 bg-slate-50/80 border border-slate-200 rounded-2xl flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-700">Tampilkan ke Publik</span>
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" id="statusPublik" wire:model="status_publik" class="sr-only peer">
                                            <div class="w-10 h-5.5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4.5 after:w-4.5 after:transition-all peer-checked:bg-[#0049B8]"></div>
                                        </label>
                                    </div>
                                </x-form.field>
                            </div>

                            <!-- Deskripsi Singkat -->
                            <x-form.field label="Keterangan / Ringkasan Dokumen (Opsional)" name="deskripsi_singkat">
                                <x-form.textarea 
                                    name="deskripsi_singkat" 
                                    wire:model="deskripsi_singkat" 
                                    placeholder="Tuliskan catatan singkat mengenai isi atau tujuan dokumen ini..."
                                    rows="3"
                                />
                            </x-form.field>
                        </x-form.card>

                        <!-- Upload Card -->
                        <x-form.card 
                            title="Lampiran Berkas File" 
                            subtitle="Format PDF, DOCX, XLSX, atau ZIP (Maksimal 50MB)"
                            icon="upload-cloud"
                            size="default"
                        >
                            <x-form.file-upload 
                                :upload="$uploadBerkas" 
                                :savedPath="$berkas_path" 
                                name="uploadBerkas"
                                inputId="uploadBerkasDokumen"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar"
                                title="Klik atau seret berkas dokumen ke sini"
                                subtitle="PDF, DOCX, XLSX, ZIP (Maks. 50MB)"
                            />
                        </x-form.card>
                    </div>

                    <!-- Right Column (4 cols): Format & File Presets -->
                    <div class="lg:col-span-4 space-y-6">
                        <x-form.card 
                            title="Spesifikasi Berkas" 
                            subtitle="Format dan ukuran terdeteksi otomatis."
                            icon="sliders"
                            size="default"
                        >
                            <!-- Badge Preview -->
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center gap-3.5">
                                <div class="w-11 h-11 rounded-2xl flex items-center justify-center font-black text-sm uppercase {{ strtoupper($ekstensi_berkas) === 'PDF' ? 'bg-rose-50 text-rose-600 border border-rose-200' : 'bg-blue-50 text-blue-600 border border-blue-200' }}">
                                    <i data-lucide="file-text" class="w-5 h-5"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase {{ strtoupper($ekstensi_berkas) === 'PDF' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800' }}">
                                            {{ $ekstensi_berkas ?: 'PDF' }}
                                        </span>
                                        <span class="text-xs font-bold text-slate-800">{{ $ukuran_berkas ?: '0 MB' }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">{{ $berkas_path ? basename($berkas_path) : 'Belum ada file' }}</p>
                                </div>
                            </div>

                            <!-- Ekstensi & Ukuran Fields -->
                            <div class="grid grid-cols-2 gap-3">
                                <x-form.field label="Format" name="ekstensi_berkas" :required="true">
                                    <x-form.input 
                                        name="ekstensi_berkas" 
                                        wire:model="ekstensi_berkas" 
                                        placeholder="PDF" 
                                        class="uppercase font-bold"
                                    />
                                </x-form.field>

                                <x-form.field label="Ukuran" name="ukuran_berkas">
                                    <x-form.input 
                                        name="ukuran_berkas" 
                                        wire:model="ukuran_berkas" 
                                        placeholder="1.5 MB" 
                                    />
                                </x-form.field>
                            </div>
                        </x-form.card>
                    </div>
                </div>

                <!-- 3. STICKY ACTION BAR -->
                <x-form.action-bar>
                    <x-form.button 
                        variant="secondary" 
                        size="default" 
                        icon="arrow-left" 
                        wire:click="kembaliKeTabel"
                    >
                        Batal
                    </x-form.button>

                    <x-form.button 
                        variant="primary" 
                        size="default" 
                        type="submit" 
                        icon="check" 
                        loading-target="simpan"
                    >
                        {{ $unduhanId ? 'Perbarui Dokumen' : 'Simpan ke Repositori' }}
                    </x-form.button>
                </x-form.action-bar>
            </form>
        </div>
    @endif

    <!-- ==========================================
         6. POP-UP MODAL PREVIEW DOKUMEN / PDF FULLSCREEN
         ========================================== -->
    @if($tampilkanPreviewModal)
        <div 
            x-data="{ 
                isFullscreen: false,
                toggleFullscreen() {
                    this.isFullscreen = !this.isFullscreen;
                }
            }"
            class="fixed inset-0 z-[100] flex items-center justify-center p-2 sm:p-4 md:p-6 bg-slate-950/80 backdrop-blur-md animate-fade-in"
            @keydown.escape.window="$wire.tutupPreview()"
            role="dialog"
            aria-modal="true"
        >
            <!-- Modal Box Container -->
            <div 
                :class="isFullscreen ? 'w-full h-full !max-w-none !rounded-none' : 'w-full max-w-5xl h-[92vh] rounded-3xl'"
                class="bg-white flex flex-col shadow-2xl border border-slate-700/30 overflow-hidden transition-all duration-200"
            >
                <!-- Modal Top Header Bar -->
                <div class="px-5 py-3.5 bg-[#151A38] text-white flex items-center justify-between border-b border-white/10 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 {{ $previewEkstensi === 'PDF' ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : 'bg-[#0049B8]/30 text-sky-300 border border-sky-400/30' }}">
                            <i data-lucide="file-text" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-black text-white truncate leading-tight">
                                {{ $previewJudul ?? 'Pratinjau Dokumen' }}
                            </h3>
                            <p class="text-[11px] text-slate-300 font-medium">
                                Format: <span class="uppercase font-bold text-white">{{ $previewEkstensi ?? 'DOKUMEN' }}</span> • Ukuran: {{ $previewUkuran ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <!-- Header Action Toolbar -->
                    <div class="flex items-center gap-2 shrink-0">
                        @if($previewUrl)
                            <a 
                                href="{{ $previewUrl }}" 
                                target="_blank" 
                                class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1.5"
                                title="Buka di Tab Baru"
                            >
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                <span class="hidden sm:inline">Tab Baru</span>
                            </a>

                            <button 
                                type="button" 
                                wire:click="unduhFile('{{ $previewDokumenId }}')"
                                class="px-3 py-1.5 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1.5 shadow-xs"
                                title="Unduh Berkas Ini"
                            >
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span class="hidden sm:inline">Unduh</span>
                            </button>
                        @endif

                        <!-- Toggle Fullscreen Button -->
                        <button 
                            type="button" 
                            @click="toggleFullscreen" 
                            class="p-2 rounded-xl text-slate-300 hover:text-white hover:bg-white/10 transition-all cursor-pointer"
                            :title="isFullscreen ? 'Kecilkan Tampilan' : 'Tampilan Layar Penuh (Fullscreen)'"
                        >
                            <i :data-lucide="isFullscreen ? 'minimize-2' : 'maximize-2'" class="w-4 h-4"></i>
                        </button>

                        <!-- Close Button -->
                        <button 
                            type="button" 
                            wire:click="tutupPreview" 
                            class="p-2 rounded-xl text-slate-300 hover:text-rose-300 hover:bg-rose-500/20 transition-all cursor-pointer"
                            title="Tutup (Esc)"
                        >
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <!-- Modal Viewer Body -->
                <div class="flex-1 bg-slate-900/90 relative overflow-hidden flex items-center justify-center">
                    @if($previewUrl)
                        @if($previewEkstensi === 'PDF')
                            <!-- Native Fullscreen Embedded PDF Viewer -->
                            <iframe 
                                src="{{ $previewUrl }}#toolbar=1&navpanes=1&scrollbar=1" 
                                class="w-full h-full border-0 bg-slate-100"
                                title="PDF Preview {{ $previewJudul }}"
                                loading="lazy"
                            ></iframe>
                        @else
                            <!-- Non-PDF documents fallback preview -->
                            <div class="text-center p-8 max-w-md bg-white rounded-3xl shadow-xl border border-slate-200 m-4">
                                <div class="w-16 h-16 rounded-3xl bg-blue-50 text-[#0049B8] border border-blue-100 flex items-center justify-center mx-auto mb-4 font-black text-lg">
                                    <i data-lucide="file-check" class="w-8 h-8"></i>
                                </div>
                                <h4 class="text-base font-black text-slate-900 mb-1.5">{{ $previewJudul }}</h4>
                                <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                                    Dokumen format <span class="font-bold text-slate-800 uppercase">{{ $previewEkstensi }}</span> dapat diunduh atau dibuka menggunakan aplikasi pembaca berkas Anda.
                                </p>
                                <div class="flex items-center justify-center gap-3">
                                    <button 
                                        type="button"
                                        wire:click="unduhFile('{{ $previewDokumenId }}')"
                                        class="px-5 py-2.5 rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-bold text-xs inline-flex items-center gap-2 shadow-sm transition-all cursor-pointer"
                                    >
                                        <i data-lucide="download" class="w-4 h-4"></i>
                                        <span>Unduh Berkas Sekarang</span>
                                    </button>
                                </div>
                            </div>
                        @endif
                    @else
                        <!-- File URL Not Found -->
                        <div class="text-center p-8 bg-white rounded-3xl shadow-xl max-w-sm m-4">
                            <i data-lucide="alert-circle" class="w-12 h-12 text-amber-500 mx-auto mb-3"></i>
                            <h4 class="text-sm font-black text-slate-900 mb-1">Berkas Belum Tersedia</h4>
                            <p class="text-xs text-slate-500 mb-4">Lokasi penyimpanan berkas dokumen ini tidak ditemukan.</p>
                            <button type="button" wire:click="tutupPreview" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Modal Bottom Info Footer -->
                <div class="px-5 py-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500 shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 font-bold text-slate-700">
                            <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600"></i>
                            <span>Dokumen Terverifikasi</span>
                        </span>
                        <span class="text-slate-300">•</span>
                        <span>Tekan <kbd class="px-1.5 py-0.5 rounded-md bg-white border border-slate-300 text-[10px] font-mono text-slate-600">ESC</kbd> untuk menutup pratinjau</span>
                    </div>

                    <button 
                        type="button" 
                        wire:click="tutupPreview" 
                        class="px-3 py-1 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold text-xs transition-colors cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL POPUP: TAMBAH KATEGORI CEPAT -->
    @if($tampilkanModalKategori)
        <x-ui.dialog
            title="Buat Kategori Unduhan Baru"
            subtitle="Kelompokkan dokumen ke dalam kategori baru."
            max-width="max-w-[520px]"
            on-close="tutupModalKategori">
                <div class="space-y-3">
                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 mb-1' }}">Nama Kategori <span class="text-rose-500">*</span></label>
                        <input 
                            type="text" 
                            wire:model="nama_kategori_baru" 
                            placeholder="Contoh: Regulasi & SK..." 
                            class="{{ $hp ? 'w-full h-10 px-3.5 bg-white border border-gray-200/90 rounded-xl text-[13.5px] font-normal text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] font-medium' }}"
                        />
                        @error('nama_kategori_baru')
                            <p class="{{ $hp ? 'mt-1 text-[11.5px] font-medium text-hpanel-red' : 'mt-1 text-[11px] font-semibold text-rose-500' }}">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 mb-1' }}">Keterangan / Deskripsi (Opsional)</label>
                        <textarea 
                            wire:model="deskripsi_kategori_baru" 
                            rows="2"
                            placeholder="Deskripsi singkat kategori ini..."
                            class="{{ $hp ? 'w-full px-3.5 py-2.5 bg-white border border-gray-200/90 rounded-xl text-[13.5px] font-normal text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 resize-y' : 'w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] font-medium' }}"
                        ></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-5">
                    <button 
                        type="button" 
                        wire:click="tutupModalKategori" 
                        class="{{ $hp ? 'h-9 px-4 rounded-lg text-[13px] font-semibold text-hpanel-text bg-white border border-gray-200 hover:bg-gray-50' : 'px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl' }} transition-colors cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="button" 
                        wire:click="simpanKategoriBaru" 
                        class="{{ $hp ? 'h-9 px-4 rounded-lg text-[13px] font-semibold text-white bg-hpanel-purple hover:bg-hpanel-purpleHover shadow-sm' : 'px-4 py-2 text-xs font-bold text-white bg-[#0049B8] hover:bg-[#003580] rounded-xl shadow-xs' }} transition-all cursor-pointer flex items-center gap-1.5"
                    >
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Simpan Kategori</span>
                    </button>
                </div>
        </x-ui.dialog>
    @endif

</div>
