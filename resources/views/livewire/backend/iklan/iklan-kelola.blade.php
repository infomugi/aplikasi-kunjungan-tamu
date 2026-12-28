@php
    $hp = \App\Support\TemaPanel::hostinger();
    $totalCtr = $totalImpresi > 0 ? round($totalKlik / $totalImpresi * 100, 2) : 0;

    $sumberLabel = [
        \App\Models\Content\Iklan::SUMBER_BANNER => ['teks' => 'Banner', 'kelas' => 'bg-sky-50 text-sky-700 border-sky-200'],
        \App\Models\Content\Iklan::SUMBER_KODE => ['teks' => 'Kode', 'kelas' => 'bg-purple-50 text-purple-700 border-purple-200'],
    ];

    $jadwalLabel = [
        'tayang' => ['teks' => 'Tayang', 'kelas' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'terjadwal' => ['teks' => 'Terjadwal', 'kelas' => 'bg-amber-50 text-amber-700 border-amber-200'],
        'berakhir' => ['teks' => 'Berakhir', 'kelas' => 'bg-slate-100 text-slate-600 border-slate-200'],
        'batas_tercapai' => ['teks' => 'Batas tercapai', 'kelas' => 'bg-rose-50 text-rose-700 border-rose-200'],
    ];
@endphp

<div class="space-y-6">

    <!-- FLASH NOTIFICATION -->
    @if(session()->has('pesan'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-gray-200/90 text-hpanel-text flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-900 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-green/10 text-hpanel-green flex items-center justify-center shrink-0' : 'w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-sm' }}">
                    <i data-lucide="check" class="w-4 h-4"></i>
                </div>
                <p>{{ session('pesan') }}</p>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-text p-1.5 rounded-lg cursor-pointer' : 'text-emerald-700 hover:text-emerald-950 p-1.5 rounded-lg cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session()->has('error'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-red/25 text-hpanel-text flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-900 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-8 h-8 rounded-lg bg-hpanel-red/10 text-hpanel-red flex items-center justify-center shrink-0' : 'w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-sm' }}">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </div>
                <p>{{ session('error') }}</p>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-red p-1.5 rounded-lg cursor-pointer' : 'text-rose-700 hover:text-rose-950 p-1.5 rounded-lg cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- 1. HEADER & AKSI UTAMA -->
    <x-table.header
        title="Kelola Iklan Portal"
        subtitle="Banner internal dan kode jaringan untuk slot beranda, berita, galeri, unduhan, kontak, dan lapor."
        badge="Manajemen Iklan • Monetisasi"
        icon="megaphone"
        color="idds"
    >
        <x-slot:actions>
            <a href="{{ route('admin.iklan.slot') }}" wire:navigate
                class="{{ $hp ? 'h-9 px-3.5 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] inline-flex items-center gap-2 cursor-pointer' : 'px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-white border border-slate-200 hover:border-[#0049B8]/40 text-slate-700 font-bold text-xs uppercase tracking-wider inline-flex items-center gap-2' }}">
                <i data-lucide="layout-template" class="w-4 h-4"></i>
                <span>Slot &amp; Pengaturan</span>
            </a>
            <button type="button" wire:click="bukaFormTambah"
                class="{{ $hp ? 'h-9 px-3.5 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] inline-flex items-center gap-2 cursor-pointer' : 'px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 inline-flex items-center gap-2 cursor-pointer active:scale-95' }}">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Tambah Iklan</span>
            </button>
        </x-slot:actions>
    </x-table.header>

    <!-- 2. RINGKASAN METRIK -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3">
        <x-table.stats-card title="Total Iklan" :value="number_format($totalIklan)" unit="Data" subtitle="Banner + kode jaringan" icon="layers" color="idds" :active="$statusDipilih === 'Semua'" loading-target="resetSemuaFilter" wire:click="setFilterStatus('Semua')" />
        <x-table.stats-card title="Iklan Aktif" :value="number_format($totalAktif)" unit="Tayang" subtitle="Status aktif dalam jadwal" icon="toggle-right" color="emerald" :active="$statusDipilih === 'aktif'" loading-target="setFilterStatus" wire:click="setFilterStatus('aktif')" />
        <x-table.stats-card title="Banner Internal" :value="number_format($totalBanner)" unit="Iklan" subtitle="Gambar plus URL tujuan" icon="image" color="indigo" :active="$sumberDipilih === 'banner'" loading-target="setFilterSumber" wire:click="setFilterSumber('banner')" />
        <x-table.stats-card title="Kode Jaringan" :value="number_format($totalKode)" unit="Iklan" subtitle="Snippet AdSense/ADM" icon="code-2" color="slate" :active="$sumberDipilih === 'kode'" loading-target="setFilterSumber" wire:click="setFilterSumber('kode')" />
        <x-table.stats-card title="Impresi" :value="number_format($totalImpresi)" unit="Tayangan" subtitle="Total piksel tercatat" icon="eye" color="cyan" />
        <x-table.stats-card title="Klik / CTR" :value="number_format($totalKlik)" unit="Klik" :subtitle="'CTR ' . $totalCtr . '%'" icon="mouse-pointer-click" color="amber" />
    </div>

    <!-- 3. FILTER BAR -->
    <x-table.filter-bar search-placeholder="Cari judul, pengiklan, URL, imprint..." search-model="cari">
        <x-slot:actions>
            <select wire:model.live="slotDipilih" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple' : 'h-10 px-3 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer">
                <option value="Semua">Semua Slot</option>
                <option value="tanpa">Berlaku Semua Slot</option>
                @foreach($slotList as $slot)
                    <option value="{{ $slot->id }}">{{ $slot->kunci }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusDipilih" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple' : 'h-10 px-3 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer">
                <option value="Semua">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
                <option value="tayang">Aktif &amp; Masuk Jadwal</option>
                <option value="terjadwal">Terjadwal (belum tayang)</option>
            </select>

            <select wire:model.live="perPage" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple' : 'h-10 px-3 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer">
                <option value="10">10 / hal</option>
                <option value="25">25 / hal</option>
                <option value="50">50 / hal</option>
            </select>

            @php $filterAktif = ($cari ? 1 : 0) + ($slotDipilih !== 'Semua' ? 1 : 0) + ($sumberDipilih !== 'Semua' ? 1 : 0) + ($statusDipilih !== 'Semua' ? 1 : 0); @endphp
            @if($filterAktif > 0)
                <button type="button" wire:click="resetSemuaFilter"
                    class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-600 border border-gray-200 text-[11.5px] font-medium' : 'h-10 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-xs font-bold shadow-2xs' }} transition-all flex items-center gap-1.5 cursor-pointer active:scale-95 shrink-0">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                    <span class="w-4 h-4 rounded-full bg-rose-200 text-rose-800 text-[10px] font-black flex items-center justify-center">{{ $filterAktif }}</span>
                </button>
            @endif
        </x-slot:actions>
    </x-table.filter-bar>

    <!-- 4. BULK ACTIONS -->
    <x-table.bulk-bar :count="count($selectedIklan)" label="iklan dipilih" reset-action="resetSelection">
        <button type="button" wire:click="bulkAktifkan" class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-green hover:bg-hpanel-green/5 cursor-pointer inline-flex items-center gap-1.5' : 'px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5' }}">
            <i data-lucide="toggle-right" class="w-3.5 h-3.5"></i>
            <span>Aktifkan</span>
        </button>
        <button type="button" wire:click="bulkNonaktifkan" class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-text hover:bg-gray-50 cursor-pointer inline-flex items-center gap-1.5' : 'px-3 py-1.5 rounded-xl bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5' }}">
            <i data-lucide="toggle-left" class="w-3.5 h-3.5"></i>
            <span>Nonaktifkan</span>
        </button>
        <button type="button" wire:click="bulkDelete" wire:confirm="Yakin menghapus {{ count($selectedIklan) }} iklan terpilih? Iklan disembunyikan dari daftar (hapus lunak) — data &amp; statistik harian tetap tersimpan."
            class="{{ $hp ? 'px-3 py-1.5 rounded-xl bg-white border border-gray-200 text-[12px] font-semibold text-hpanel-red hover:bg-hpanel-red/5 cursor-pointer inline-flex items-center gap-1.5' : 'px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5' }}">
            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            <span>Hapus Terpilih</span>
        </button>
    </x-table.bulk-bar>

    <!-- 5. TABEL DATA -->
    <x-table.card>
        <x-table.table loading-target="cari, slotDipilih, statusDipilih, sumberDipilih, perPage, sortBy, nextPage, previousPage">
            <x-table.thead>
                <tr>
                    <x-table.th align="center" class="w-12 !px-4">
                        <input type="checkbox" wire:model.live="pilihSemua" class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer' }}">
                    </x-table.th>
                    <x-table.th sortable sort-field="judul" :current-sort="$sortField" :current-direction="$sortDirection">Iklan &amp; Pengiklan</x-table.th>
                    <x-table.th>Slot &amp; Ukuran</x-table.th>
                    <x-table.th>Sumber</x-table.th>
                    <x-table.th sortable sort-field="prioritas" :current-sort="$sortField" :current-direction="$sortDirection">Prioritas / Bobot</x-table.th>
                    <x-table.th>Jadwal Tayang</x-table.th>
                    <x-table.th sortable sort-field="impresi_total" :current-sort="$sortField" :current-direction="$sortDirection">Impresi / Klik / CTR</x-table.th>
                    <x-table.th align="center">Status</x-table.th>
                    <x-table.th align="right">Aksi</x-table.th>
                </tr>
            </x-table.thead>
            <x-table.tbody>
                @forelse($iklanList as $item)
                    @php
                        $sumber = $sumberLabel[$item->sumber] ?? $sumberLabel['banner'];
                        $jadwal = $jadwalLabel[$item->statusJadwal()] ?? $jadwalLabel['tayang'];
                        $preview = $item->urlGambar();
                    @endphp
                    <x-table.tr wire:key="baris-iklan-{{ $item->id }}" :selected="in_array($item->id, $selectedIklan)">
                        <x-table.td align="center" class="!px-3.5 w-10">
                            <input type="checkbox" wire:model.live="selectedIklan" value="{{ $item->id }}" class="{{ $hp ? 'h-checkbox cursor-pointer' : 'w-4 h-4 rounded text-[#0049B8] focus:ring-[#0049B8] cursor-pointer' }}">
                        </x-table.td>

                        <x-table.td>
                            <div class="flex items-start gap-3 max-w-sm">
                                <div class="w-16 h-11 rounded-lg border border-slate-200/80 bg-slate-50 overflow-hidden flex items-center justify-center shrink-0">
                                    @if($preview)
                                        <img src="{{ $preview }}" alt="{{ $item->alt_teks ?: $item->judul }}" class="w-full h-full object-cover" loading="lazy">
                                    @elseif($item->sumber === \App\Models\Content\Iklan::SUMBER_KODE)
                                        <i data-lucide="code-2" class="w-4 h-4 text-purple-500"></i>
                                    @else
                                        <i data-lucide="image-off" class="w-4 h-4 text-slate-300"></i>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="{{ $hp ? 'font-semibold text-hpanel-text text-[13px]' : 'font-extrabold text-slate-900 text-xs' }} line-clamp-1">{{ $item->judul }}</p>
                                    <p class="text-[10px] text-slate-500 mt-0.5">{{ $item->pengiklan ?: 'Tanpa pengiklan' }}@if($item->imprint) · {{ $item->imprint }}@endif</p>
                                    @if($item->url_tujuan)
                                        <p class="text-[10px] text-slate-400 font-mono truncate max-w-[220px]">{{ $item->url_tujuan }}</p>
                                    @endif
                                </div>
                            </div>
                        </x-table.td>

                        <x-table.td>
                            @if($item->slot)
                                <p class="text-[11px] font-bold text-slate-800">{{ $item->slot->nama }}</p>
                                <p class="text-[10px] font-mono text-slate-500">{{ $item->slot->kunci }}</p>
                                <p class="text-[10px] text-slate-400">{{ $item->slot->ukuranTeks() }} · {{ $item->slot->format }}</p>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-[10px] font-extrabold text-slate-600">Semua slot</span>
                            @endif
                        </x-table.td>

                        <x-table.td>
                            <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-extrabold {{ $sumber['kelas'] }}">{{ $sumber['teks'] }}</span>
                        </x-table.td>

                        <x-table.td>
                            <p class="text-[11px] font-bold text-slate-800">P{{ (int) $item->prioritas }}</p>
                            <p class="text-[10px] text-slate-500">Bobot {{ max(1, (int) $item->bobot) }}</p>
                        </x-table.td>

                        <x-table.td>
                            <span class="inline-flex px-2 py-0.5 rounded-full border text-[10px] font-extrabold {{ $jadwal['kelas'] }}">{{ $jadwal['teks'] }}</span>
                            <p class="text-[10px] text-slate-500 mt-1 whitespace-nowrap">
                                {{ $item->tanggal_mulai ? $item->tanggal_mulai->format('d M Y H:i') : 'langsung' }}
                                → {{ $item->tanggal_selesai ? $item->tanggal_selesai->format('d M Y H:i') : 'tanpa batas' }}
                            </p>
                            @if($item->batas_impresi)
                                <p class="text-[10px] text-slate-400">Cap {{ number_format($item->batas_impresi) }}</p>
                            @endif
                        </x-table.td>

                        <x-table.td>
                            <div class="flex items-center gap-2 whitespace-nowrap">
                                <span class="text-[11px] font-bold text-slate-800" title="Impresi">{{ number_format($item->impresi_total) }}</span>
                                <i data-lucide="arrow-right" class="w-3 h-3 text-slate-300"></i>
                                <span class="text-[11px] font-bold text-slate-800" title="Klik">{{ number_format($item->klik_total) }}</span>
                                <span class="px-1.5 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-[10px] font-black text-slate-700">{{ $item->ctr() }}%</span>
                            </div>
                        </x-table.td>

                        <x-table.td align="center">
                            <button type="button" wire:click="toggleStatusAktif('{{ $item->id }}')" title="Alih status tayang"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold cursor-pointer border transition-all {{ $item->status_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $item->status_aktif ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                                {{ $item->status_aktif ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </x-table.td>

                        <x-table.td align="right">
                            <div class="flex items-center justify-end gap-1">
                                <x-table.action-btn size="sm" variant="info" icon="bar-chart-3" loading-target="bukaStatistik('{{ $item->id }}')" wire:click="bukaStatistik('{{ $item->id }}')" title="Statistik harian" />
                                <x-table.action-btn size="sm" variant="indigo" icon="edit-3" loading-target="bukaFormEdit('{{ $item->id }}')" wire:click="bukaFormEdit('{{ $item->id }}')" title="Edit iklan" />
                                <x-table.action-btn size="sm" variant="danger" icon="trash-2" loading-target="hapus('{{ $item->id }}')" wire:click="hapus('{{ $item->id }}')" wire:confirm="Hapus iklan &quot;{{ $item->judul }}&quot;? Iklan disembunyikan dari daftar (hapus lunak) — data &amp; statistik harian tetap tersimpan." title="Hapus iklan" />
                            </div>
                        </x-table.td>
                    </x-table.tr>
                @empty
                    <x-table.empty colspan="9" icon="megaphone" title="Belum ada iklan terdaftar" description="Jalankan seeder placement key lalu tambahkan banner internal atau kode jaringan untuk slot yang tersedia." reset-action="resetSemuaFilter" reset-text="Reset Semua Filter" />
                @endforelse
            </x-table.tbody>
        </x-table.table>

        <div class="{{ $hp ? 'px-5 py-3 border-t border-gray-100 bg-white' : 'px-6 py-4 border-t border-slate-100 bg-slate-50/50' }}">
            {{ $iklanList->links() }}
        </div>
    </x-table.card>

    <!-- ========================================================= -->
    <!-- MODAL FORM TAMBAH / UBAH IKLAN                            -->
    <!-- ========================================================= -->
    @if($mode === 'form')
        <x-ui.dialog
            :title="$iklanId ? 'Ubah Data Iklan' : 'Tambah Iklan Baru'"
            subtitle="Banner internal punya gambar + URL tujuan. Kode jaringan memakai snippet dari jaringan iklan."
            max-width="max-w-[860px]"
            on-close="kembaliKeTabel">
            <form wire:submit="simpan" class="space-y-4">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Judul Iklan *</label>
                        <input type="text" wire:model="judul" placeholder="Contoh: Promo HUT Jabar" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        @error('judul') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pengiklan / Mitra</label>
                        <input type="text" wire:model="pengiklan" placeholder="Nama instansi atau merek" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        @error('pengiklan') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Sumber Materi *</label>
                        <select wire:model.live="sumber" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] cursor-pointer">
                            <option value="banner">Banner internal (gambar + URL)</option>
                            <option value="kode">Kode jaringan (snippet)</option>
                        </select>
                        @error('sumber') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Slot Penempatan</label>
                        <select wire:model="slot_id" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] cursor-pointer">
                            <option value="">Semua slot (rotasi global)</option>
                            @foreach($slotList as $slot)
                                <option value="{{ $slot->id }}" @if(!$slot->status_aktif) disabled @endif>
                                    {{ $slot->kunci }} — {{ $slot->nama }}{{ $slot->status_aktif ? '' : ' (nonaktif)' }}
                                </option>
                            @endforeach
                        </select>
                        @error('slot_id') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Label Imprint</label>
                        <input type="text" wire:model="imprint" placeholder="Mitra / Iklan / Rekomendasi" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        @error('imprint') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Blok banner -->
                @if($sumber === \App\Models\Content\Iklan::SUMBER_BANNER)
                    <div class="space-y-3 p-4 rounded-2xl bg-slate-50/70 border border-slate-200/80">
                        <p class="text-[11px] font-black uppercase tracking-wider text-slate-500">Materi Banner</p>

                        <x-form.image-upload
                            :upload="$uploadGambar"
                            :savedPath="$gambar"
                            name="uploadGambar"
                            inputId="uploadGambarIklan"
                            placeholderText="Pilih gambar banner"
                            aspectRatio="h-28 sm:h-32"
                        />
                        @error('uploadGambar') <p class="text-rose-600 text-[11px] font-bold">{{ $message }}</p> @enderror

                        @if(!empty($gambar))
                            <button type="button" wire:click="hapusGambar" class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">Hapus banner tersimpan</button>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">URL Tujuan</label>
                                <input type="url" wire:model="url_tujuan" placeholder="https://example.com/halaman-mitra" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                                @error('url_tujuan') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Teks Alt (SEO &amp; aksesibilitas)</label>
                                <input type="text" wire:model="alt_teks" placeholder="Deskripsi singkat banner" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                                @error('alt_teks') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                @else
                    <div class="space-y-2 p-4 rounded-2xl bg-purple-50/60 border border-purple-200/70">
                        <p class="text-[11px] font-black uppercase tracking-wider text-purple-700">Snippet Kode Jaringan</p>
                        <textarea wire:model="kode_iklan" rows="7" placeholder="&lt;ins class=&quot;adsbygoogle&quot; ...&gt;&lt;/ins&gt;" class="w-full px-4 py-3 bg-white border border-purple-200 rounded-xl text-[11.5px] font-mono text-slate-800 focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400 resize-y"></textarea>
                        @error('kode_iklan') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                        <p class="text-[10.5px] text-purple-800/80 leading-snug">Tempel hanya kode dari jaringan iklan yang Anda percayai. impresi/klik banner AdSense dihitung jaringan, sedangkan piksel sistem menghitung tayangan internal.</p>
                    </div>
                @endif

                <!--ROTASI & CAP -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Prioritas</label>
                        <input type="number" min="0" max="999" wire:model="prioritas" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        <p class="text-[10px] text-slate-500 mt-1">Angka lebih besar tampil lebih dulu.</p>
                        @error('prioritas') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Bobot Rotasi</label>
                        <input type="number" min="1" max="999" wire:model="bobot" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        <p class="text-[10px] text-slate-500 mt-1">Peluang terpilih di lapisan prioritas sama.</p>
                        @error('bobot') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Batas Impresi (opsional)</label>
                        <input type="number" min="1" wire:model="batas_impresi" placeholder="Kosongkan = tanpa batas" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        @error('batas_impresi') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- JADWAL -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Mulai Tayang</label>
                        <x-form.datepicker wire:model="tanggal_mulai" name="tanggal_mulai" placeholder="Langsung mulai" />
                        <p class="text-[10px] text-slate-500 mt-1">Kosong = langsung tayang setelah diaktifkan.</p>
                        @error('tanggal_mulai') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Selesai Tayang</label>
                        <x-form.datepicker wire:model="tanggal_selesai" name="tanggal_selesai" placeholder="Tanpa batas waktu" />
                        @error('tanggal_selesai') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Catatan Internal</label>
                    <textarea wire:model="catatan" rows="2" placeholder="Brief mitra, tanggal Nego, dsb. (tidak ditampilkan ke publik)" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] resize-none"></textarea>
                    @error('catatan') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-start gap-3 p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200/80 cursor-pointer">
                    <input type="checkbox" wire:model="status_aktif" class="mt-0.5 rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]">
                    <span>
                        <span class="block text-xs font-extrabold text-emerald-900">Iklan aktif &amp; siap tayang</span>
                        <span class="block text-[10.5px] text-emerald-800/80 mt-0.5">Nonaktif bila hanya ingin menyimpan draft materi.</span>
                    </span>
                </label>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                    <button type="button" wire:click="kembaliKeTabel" class="px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-2.5 rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-black text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 cursor-pointer active:scale-95">
                        {{ $iklanId ? 'Simpan Perubahan' : 'Simpan Iklan' }}
                    </button>
                </div>
            </form>
        </x-ui.dialog>
    @endif

    <!-- ========================================================= -->
    <!-- MODAL STATISTIK HARIAN                                    -->
    <!-- ========================================================= -->
    @if($tampilkanStatistik)
        <x-ui.dialog
            title="Statistik Iklan"
            subtitle="{{ $statistikJudul }}"
            max-width="max-w-[640px]"
            on-close="tutupStatistik">
            <div class="space-y-4">
                <div class="grid grid-cols-3 gap-2.5">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-center">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Impresi</p>
                        <p class="text-xl font-black text-slate-900">{{ number_format($statistikRingkas['impresi'] ?? 0) }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-center">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Klik</p>
                        <p class="text-xl font-black text-slate-900">{{ number_format($statistikRingkas['klik'] ?? 0) }}</p>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-center">
                        <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">CTR</p>
                        <p class="text-xl font-black text-emerald-800">{{ $statistikRingkas['ctr'] ?? 0 }}%</p>
                    </div>
                </div>

                <p class="text-[11px] text-slate-500">
                    Slot: <span class="font-bold text-slate-700">{{ $statistikRingkas['slot'] ?? '-' }}</span>
                    (<span class="font-mono">{{ $statistikRingkas['kunci'] ?? '-' }}</span>) ·
                    Sumber: <span class="font-bold text-slate-700">{{ $statistikRingkas['mode'] ?? '-' }}</span>
                </p>

                @if(!empty($statistikRingkas['pratinjau']['gambar']))
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <img src="{{ $statistikRingkas['pratinjau']['gambar'] }}" alt="Pratinjau banner" class="h-12 w-auto rounded-md object-cover border border-slate-200">
                        <p class="text-[11px] text-slate-500 break-all">{{ $statistikRingkas['pratinjau']['url'] ?? 'Tanpa URL tujuan' }}</p>
                    </div>
                @endif

                <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80">
                            <tr class="text-[10px] font-black uppercase tracking-wider text-slate-500">
                                <th class="px-3 py-2">Tanggal</th>
                                <th class="px-3 py-2 text-right">Impresi</th>
                                <th class="px-3 py-2 text-right">Klik</th>
                                <th class="px-3 py-2 text-right">CTR</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($statistikHarian as $baris)
                                <tr>
                                    <td class="px-3 py-2 text-[11px] font-bold text-slate-700">{{ $baris['tanggal'] }}</td>
                                    <td class="px-3 py-2 text-[11px] text-right text-slate-600">{{ number_format($baris['impresi']) }}</td>
                                    <td class="px-3 py-2 text-[11px] text-right text-slate-600">{{ number_format($baris['klik']) }}</td>
                                    <td class="px-3 py-2 text-[11px] text-right font-bold text-slate-700">{{ $baris['impresi'] > 0 ? round($baris['klik'] / $baris['impresi'] * 100, 2) : 0 }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-8 text-center text-[11px] text-slate-500">Belum ada impresi/klik tercatat untuk iklan ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <p class="text-[10.5px] text-slate-500 leading-snug">Anggaran rekap 14 hari terakhir. Kolom impresi/klik pada tabel adalah nilai kumulatif seluruh periode.</p>
            </div>
        </x-ui.dialog>
    @endif
</div>
