@php
    $hp = \App\Support\TemaPanel::hostinger();
    $ctrGlobal = $totalImpresi > 0 ? round($totalKlik / $totalImpresi * 100, 2) : 0;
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

    <!-- 1. HEADER -->
    <x-table.header
        title="Slot dan Pengaturan Iklan"
        subtitle="Placement key tiap posisi iklan di halaman publik, ukuran unit, fallback jaringan, dan master switch modul."
        badge="Manajemen Iklan • Konfigurasi"
        icon="layout-template"
        color="idds"
    >
        <x-slot:actions>
            <a href="{{ route('admin.iklan') }}" wire:navigate
                class="{{ $hp ? 'h-9 px-3.5 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] inline-flex items-center gap-2 cursor-pointer' : 'px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-white border border-slate-200 hover:border-[#0049B8]/40 text-slate-700 font-bold text-xs uppercase tracking-wider inline-flex items-center gap-2' }}">
                <i data-lucide="megaphone" class="w-4 h-4"></i>
                <span>Data Iklan</span>
            </a>
            <button type="button" wire:click="isiDefaultSemua"
                wire:confirm="Isi default semua slot yang masih kosong? Nilai yang sudah Anda isi (ukuran, urutan, lazy load, ad_client, ad_slot, kode_jaringan) tidak ditimpa."
                class="{{ $hp ? 'h-9 px-3.5 rounded-lg bg-white border border-hpanel-purple/30 hover:bg-hpanel-purple/5 text-hpanel-purple font-semibold text-[13px] inline-flex items-center gap-2 cursor-pointer' : 'px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-white border border-purple-200 hover:border-purple-400 text-purple-700 font-bold text-xs uppercase tracking-wider shadow-xs inline-flex items-center gap-2 cursor-pointer active:scale-95' }}">
                <i data-lucide="wand-sparkles" class="w-4 h-4"></i>
                <span wire:loading.remove wire:target="isiDefaultSemua">Isi Default Semua Slot</span>
                <span wire:loading wire:target="isiDefaultSemua">Mengisi default...</span>
            </button>
            <button type="button" wire:click="bukaFormTambah"
                class="{{ $hp ? 'h-9 px-3.5 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] inline-flex items-center gap-2 cursor-pointer' : 'px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 inline-flex items-center gap-2 cursor-pointer active:scale-95' }}">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Tambah Slot</span>
            </button>
        </x-slot:actions>
    </x-table.header>

    <!-- 2. MASTER TOGGLE & PENGATURAN UMUM -->
    <form wire:submit="simpanPengaturan" class="bg-white dark:bg-forest-card rounded-2xl border border-slate-200/80 p-4 sm:p-5 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Master Toggle Iklan</h2>
                <p class="text-[11px] text-slate-500">Saat dimatikan, seluruh slot berhenti menampilkan unit iklan di halaman publik (data &amp; statistik tetap tersimpan).</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[10px] font-extrabold {{ $masterAktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $masterAktif ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                {{ $masterAktif ? 'Iklan aktif situs-wide' : 'Iklan dimatikan' }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50/80 border border-slate-200/80 cursor-pointer">
                <input type="checkbox" wire:model="iklan_master_aktif" value="1" class="mt-0.5 rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]">
                <span>
                    <span class="block text-[11px] font-extrabold text-slate-800">Tampilkan iklan</span>
                    <span class="block text-[10px] text-slate-500 mt-0.5">kunci iklan_master_aktif</span>
                </span>
            </label>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Ad Client default</label>
                <input type="text" wire:model="iklan_ad_client" placeholder="ca-pub-XXXXXXXXXXXX" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                @error('iklan_ad_client') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Label unit iklan</label>
                <input type="text" wire:model="iklan_label" placeholder="Iklan" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                @error('iklan_label') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Cache (detik)</label>
                <input type="number" min="0" max="3600" wire:model="iklan_cache_detik" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                @error('iklan_cache_detik') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Paragraf min. in-article</label>
                <input type="number" min="1" max="50" wire:model="iklan_paragraf_min" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                @error('iklan_paragraf_min') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Zona waktu laporan</label>
                <select wire:model="iklan_tz_pelaporan" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                    @foreach($zonaPelaporanList as $zona)
                        <option value="{{ $zona }}">{{ $zona }}</option>
                    @endforeach
                </select>
                @error('iklan_tz_pelaporan') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                <p class="text-[10px] text-slate-500 mt-1">Zona pembentuk tanggal laporan harian.</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0049B8] hover:bg-[#003580] text-white text-[11px] font-extrabold cursor-pointer disabled:opacity-60">
                <i data-lucide="save" class="w-3.5 h-3.5"></i>
                <span wire:loading.remove wire:target="simpanPengaturan">Simpan Pengaturan</span>
                <span wire:loading wire:target="simpanPengaturan">Menyimpan...</span>
            </button>
            <button type="button" wire:click="kosongkanCache" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-[11px] font-extrabold cursor-pointer">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                <span>Kosongkan cache iklan</span>
            </button>
            <p class="text-[10.5px] text-slate-500">Nilai disimpan pada <span class="font-mono">sys_pengaturan_situs</span> kelompok <span class="font-mono">iklan</span>.</p>
        </div>
    </form>

    <!-- 2b. PETA POSISI SLOT -->
    <x-form.card title="Peta Posisi Slot" subtitle="Skema zona tiap halaman publik, mengikuti urutan render nyata." icon="map" :badge="'Terpetakan ' . count($petaKunciTerpetakan) . ' kunci'">
        <p class="text-[11px] text-slate-500 leading-snug">
            Diagram di bawah menunjukkan posisi tiap <span class="font-mono">placement key</span> di halaman publik beserta statusnya.
            Klik kotak iklan untuk memfilter tabel slot per kelompok.
        </p>
        <x-ui.peta-slot :halaman="$petaHalaman" :slot-map="$slotPeta" :master-aktif="$masterAktif" :bisa-filter="true" />
    </x-form.card>

    <!-- 3. RINGKASAN -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-3">
        <x-table.stats-card title="Total Slot" :value="number_format($totalSlot)" unit="Placement" subtitle="Semua kelompok halaman" icon="layout-template" color="idds" :active="$kelompokDipilih === 'Semua'" loading-target="resetSemuaFilter" wire:click="resetSemuaFilter" />
        <x-table.stats-card title="Slot Aktif" :value="number_format($totalSlotAktif)" unit="Tersedia" subtitle="Restu tayang halaman publik" icon="toggle-right" color="emerald" :active="$statusDipilih === 'aktif'" loading-target="setFilterStatus" wire:click="setFilterStatus('aktif')" />
        <x-table.stats-card title="Iklan Global" :value="number_format($iklanTanpaSlot)" unit="Aktif" subtitle="Berlaku untuk semua slot" icon="globe" color="indigo" loading-target="setFilterSlot" wire:click="setFilterSlot('tanpa')" />
        <x-table.stats-card title="Fallback Kode" :value="number_format($slotList->filter(fn ($s) => $s->kode_jaringan || $s->ad_client || $s->ad_slot)->count())" unit="Slot" subtitle="Punya snippet jaringan" icon="code-2" color="slate" />
        <x-table.stats-card title="Impresi" :value="number_format($totalImpresi)" unit="Tayangan" subtitle="Rekap seluruh slot" icon="eye" color="cyan" />
        <x-table.stats-card title="Klik / CTR" :value="number_format($totalKlik)" unit="Klik" :subtitle="'CTR ' . $ctrGlobal . '%'" icon="mouse-pointer-click" color="amber" />
    </div>

    <!-- 4. FILTER -->
    <x-table.filter-bar search-placeholder="Cari placement key atau nama slot..." search-model="cari">
        <x-slot:top>
            <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none">
                <button type="button" wire:click="setFilterKelompok('Semua')" class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium' : 'px-3.5 py-1.5 rounded-xl text-xs font-bold' }} transition-all cursor-pointer whitespace-nowrap shrink-0 {{ $kelompokDipilih === 'Semua' ? ($hp ? 'bg-hpanel-purple text-white shadow-sm' : 'bg-slate-900 text-white shadow-sm ring-1 ring-slate-900/20') : ($hp ? 'text-hpanel-muted hover:bg-gray-100' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600 border border-slate-200/70') }}">
                    Semua Kelompok
                </button>
                @foreach($kelompokList as $kelompok)
                    <button type="button" wire:click="setFilterKelompok('{{ $kelompok }}')" class="{{ $hp ? 'px-2.5 py-1 rounded-lg text-[12px] font-medium' : 'px-3.5 py-1.5 rounded-xl text-xs font-bold capitalize' }} transition-all cursor-pointer whitespace-nowrap shrink-0 {{ $kelompokDipilih === $kelompok ? ($hp ? 'bg-hpanel-purple text-white shadow-sm' : 'bg-slate-900 text-white shadow-sm ring-1 ring-slate-900/20') : ($hp ? 'text-hpanel-muted hover:bg-gray-100' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600 border border-slate-200/70') }}">
                        {{ $kelompok }}
                    </button>
                @endforeach
            </div>
        </x-slot:top>

        <x-slot:actions>
            <select wire:model.live="statusDipilih" class="{{ $hp ? 'h-8 pl-3 pr-7 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple' : 'h-10 px-3 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] shadow-2xs' }} transition-all cursor-pointer">
                <option value="Semua">Semua Status</option>
                <option value="aktif">Slot Aktif</option>
                <option value="nonaktif">Slot Nonaktif</option>
            </select>

            @if($cari || $kelompokDipilih !== 'Semua' || $statusDipilih !== 'Semua')
                <button type="button" wire:click="resetSemuaFilter" class="{{ $hp ? 'h-8 px-2.5 rounded-lg bg-white hover:bg-rose-50 text-rose-600 border border-gray-200 text-[11.5px] font-medium' : 'h-10 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-xs font-bold shadow-2xs' }} transition-all flex items-center gap-1.5 cursor-pointer active:scale-95 shrink-0">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </button>
            @endif
        </x-slot:actions>
    </x-table.filter-bar>

    <!-- 5. TABEL SLOT -->
    <x-table.card>
        <x-table.table loading-target="cari, kelompokDipilih, statusDipilih, bukaFormEdit">
            <x-table.thead>
                <tr>
                    <x-table.th>Placement Key</x-table.th>
                    <x-table.th>Nama &amp; Kelompok</x-table.th>
                    <x-table.th>Ukuran (Desktop / Mobile)</x-table.th>
                    <x-table.th>Fallback Jaringan</x-table.th>
                    <x-table.th align="center">Iklan Aktif</x-table.th>
                    <x-table.th align="right">Impresi / Klik / CTR</x-table.th>
                    <x-table.th align="center">Status</x-table.th>
                    <x-table.th align="right">Aksi</x-table.th>
                </tr>
            </x-table.thead>
            <x-table.tbody>
                @forelse($slotList as $slot)
                    @php
                        $stat = $statistikSlot[$slot->id] ?? ['impresi' => 0, 'klik' => 0];
                        $ctr = $stat['impresi'] > 0 ? round($stat['klik'] / $stat['impresi'] * 100, 2) : 0;
                        $punyaJaringan = !empty($slot->kode_jaringan) || !empty($slot->ad_client) || !empty($slot->ad_slot);
                    @endphp
                    <x-table.tr wire:key="baris-slot-{{ $slot->id }}">
                        <x-table.td>
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-mono text-[11px] font-bold border border-slate-200/80 inline-block">
                                {{ $slot->kunci }}
                            </span>
                            <p class="text-[10px] text-slate-400 mt-1">Kunci tidak dapat diubah (dirujuk blade)</p>
                        </x-table.td>

                        <x-table.td>
                            <p class="text-xs font-extrabold text-slate-900">{{ $slot->nama }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">
                                <span class="capitalize font-bold">{{ $slot->kelompok }}</span> · {{ $slot->labelFormat() }} · urutan {{ (int) $slot->urutan }}
                            </p>
                        </x-table.td>

                        <x-table.td>
                            <p class="text-[11px] font-bold text-slate-800">{{ $slot->ukuranTeks() }}</p>
                            <p class="text-[10px] text-slate-500">
                                Mobile: {{ $slot->lebar_mobile && $slot->tinggi_mobile ? $slot->lebar_mobile . 'x' . $slot->tinggi_mobile : 'menyesuaikan' }}
                            </p>
                        </x-table.td>

                        <x-table.td>
                            @if($punyaJaringan)
                                <span class="inline-flex px-2 py-0.5 rounded-full bg-purple-50 border border-purple-200 text-[10px] font-extrabold text-purple-700">Terisi</span>
                                <p class="text-[10px] text-slate-500 mt-1 font-mono truncate max-w-[180px]">
                                    {{ $slot->ad_client ?: ($slot->kode_jaringan ? 'snippet mentah' : 'tanpa client') }}
                                </p>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-[10px] font-extrabold text-slate-500">Banner saja</span>
                            @endif
                        </x-table.td>

                        <x-table.td align="center">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black border shadow-2xs {{ $slot->iklan_aktif_count > 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                {{ number_format($slot->iklan_aktif_count) }}
                            </span>
                        </x-table.td>

                        <x-table.td align="right">
                            <p class="text-[11px] font-bold text-slate-800 whitespace-nowrap">
                                {{ number_format($stat['impresi']) }} / {{ number_format($stat['klik']) }}
                            </p>
                            <p class="text-[10px] text-slate-500">CTR {{ $ctr }}%</p>
                        </x-table.td>

                        <x-table.td align="center">
                            <div class="flex flex-col items-center gap-1.5">
                                <button type="button" wire:click="toggleStatusAktif('{{ $slot->id }}')" title="Alih status slot"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold cursor-pointer border transition-all {{ $slot->status_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $slot->status_aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ $slot->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                </button>
                                <button type="button" wire:click="toggleMuatLazy('{{ $slot->id }}')" title="Alih lazy load"
                                    class="text-[10px] font-bold text-slate-500 hover:text-[#0049B8] cursor-pointer">
                                    Lazy: {{ $slot->muat_lazy ? 'on' : 'off' }}
                                </button>
                            </div>
                        </x-table.td>

                        <x-table.td align="right">
                            <div class="flex items-center justify-end gap-1">
                                <x-table.action-btn size="sm" variant="indigo" icon="edit-3" loading-target="bukaFormEdit('{{ $slot->id }}')" wire:click="bukaFormEdit('{{ $slot->id }}')" title="Ubah slot" />
                                <x-table.action-btn size="sm" variant="danger" icon="trash-2" loading-target="hapus('{{ $slot->id }}')" wire:click="hapus('{{ $slot->id }}')" wire:confirm="Hapus slot {{ $slot->kunci }}? Iklan yang tertaut akan kehilangan slot-nya." title="Hapus slot" />
                            </div>
                        </x-table.td>
                    </x-table.tr>
                @empty
                    <x-table.empty colspan="8" icon="layout-template" title="Belum ada slot iklan" description="Jalankan php artisan db:seed --class=IklanSeeder untuk memuat placement key default, atau tambahkan slot manually." reset-action="resetSemuaFilter" reset-text="Reset Semua Filter" />
                @endforelse
            </x-table.tbody>
        </x-table.table>

        <div class="{{ $hp ? 'px-5 py-3 border-t border-gray-100 bg-white' : 'px-6 py-4 border-t border-slate-100 bg-slate-50/50' }}">
            <p class="text-[11px] text-slate-500">
                Iklan tanpa slot ikut dihitung: <span class="font-bold text-slate-700">{{ number_format($iklanTanpaSlot) }} iklan aktif</span> ·
                impresi/klik: <span class="font-mono">{{ number_format($statistikTanpaSlot['impresi']) }}/{{ number_format($statistikTanpaSlot['klik']) }}</span>
            </p>
        </div>
    </x-table.card>

    <!-- ========================================================= -->
    <!-- MODAL FORM SLOT                                           -->
    <!-- ========================================================= -->
    @if($tampilkanForm)
        <x-ui.dialog
            :title="$slotId ? 'Ubah Slot Iklan' : 'Tambah Slot Iklan'"
            subtitle="Ukuran dipakai komponen slot untuk menahan tinggi area dan mencegah CLS."
            max-width="max-w-[760px]"
            on-close="tutupForm">
            <form wire:submit="simpan" class="space-y-4">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Placement Key *</label>
                        @if($slotId)
                            <div class="w-full px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-600 select-none">{{ $kunci }}</div>
                            <p class="text-[10px] text-slate-500 mt-1">Key dikunci karena sudah dirujuk komponen halaman publik.</p>
                        @else
                            <input type="text" wire:model="kunci" placeholder="beranda.side-widget" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                            <p class="text-[10px] text-slate-500 mt-1">Format: kelompok.lokasi (huruf kecil, titik, strip).</p>
                        @endif
                        @error('kunci') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nama Slot *</label>
                        <input type="text" wire:model="nama" placeholder="Detail Berita — Sidebar" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        @error('nama') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kelompok Halaman *</label>
                        <select wire:model="kelompok" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] cursor-pointer">
                            @foreach($kelompokList as $kelompok)
                                <option value="{{ $kelompok }}" class="capitalize">{{ ucfirst($kelompok) }}</option>
                            @endforeach
                        </select>
                        @error('kelompok') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Format Unit *</label>
                        <select wire:model="format" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] cursor-pointer">
                            @foreach($formatList as $format)
                                <option value="{{ $format }}">{{ ucwords(str_replace('-', ' ', $format)) }}</option>
                            @endforeach
                        </select>
                        @error('format') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Urutan Tampil</label>
                        <input type="number" min="0" max="9999" wire:model="urutan" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                        @error('urutan') <p class="text-rose-600 text-[11px] mt-1 font-bold">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <p class="text-[11px] font-black uppercase tracking-wider text-slate-500 mb-2">Ukuran Unit (px)</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Lebar desktop</label>
                            <input type="number" min="1" max="4000" wire:model="lebar" placeholder="728" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                            @error('lebar') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Tinggi desktop</label>
                            <input type="number" min="1" max="4000" wire:model="tinggi" placeholder="90" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                            @error('tinggi') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Lebar mobile</label>
                            <input type="number" min="1" max="4000" wire:model="lebar_mobile" placeholder="320" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                            @error('lebar_mobile') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Tinggi mobile</label>
                            <input type="number" min="1" max="4000" wire:model="tinggi_mobile" placeholder="100" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]">
                            @error('tinggi_mobile') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="space-y-3 p-4 rounded-2xl bg-purple-50/60 border border-purple-200/70">
                    <p class="text-[11px] font-black uppercase tracking-wider text-purple-700">Fallback Kode Jaringan</p>
                    <p class="text-[10.5px] text-purple-800/80 leading-snug">Dipakai bila slot tidak punya banner internal aktif. Snippet mentah lebih diprioritaskan daripada tag terstruktur.</p>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Snippet HTML (kode_jaringan)</label>
                        <textarea wire:model="kode_jaringan" rows="4" placeholder="&lt;script async src=&quot;https://pagead2.googlesyndication.com/...&quot;&gt;&lt;/script&gt;" class="w-full px-3.5 py-2.5 bg-white border border-purple-200 rounded-xl text-[11.5px] font-mono text-slate-800 focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400 resize-y"></textarea>
                        @error('kode_jaringan') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">ad_client</label>
                            <input type="text" wire:model="ad_client" placeholder="ca-pub-XXXXXXXX" class="w-full px-3 py-2 bg-white border border-purple-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400">
                            @error('ad_client') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">ad_slot</label>
                            <input type="text" wire:model="ad_slot" placeholder="1234567890" class="w-full px-3 py-2 bg-white border border-purple-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400">
                            @error('ad_slot') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">ad_format</label>
                            <input type="text" wire:model="ad_format" placeholder="auto / fluid / rectangle" class="w-full px-3 py-2 bg-white border border-purple-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-400">
                            @error('ad_format') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-start gap-3 p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200/80 cursor-pointer">
                        <input type="checkbox" wire:model="status_aktif" class="mt-0.5 rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]">
                        <span>
                            <span class="block text-xs font-extrabold text-emerald-900">Slot aktif</span>
                            <span class="block text-[10.5px] text-emerald-800/80 mt-0.5">Nonaktif = unit tidak dirender walau ada kandidat iklan.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-3 p-3.5 rounded-xl bg-sky-50/70 border border-sky-200/80 cursor-pointer">
                        <input type="checkbox" wire:model="muat_lazy" class="mt-0.5 rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]">
                        <span>
                            <span class="block text-xs font-extrabold text-sky-900">Lazy load</span>
                            <span class="block text-[10.5px] text-sky-800/80 mt-0.5">Muat unit saat mendekati viewport (lebih baik untuk Core Web Vitals).</span>
                        </span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                    <button type="button" wire:click="tutupForm" class="px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-2.5 rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-black text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20 cursor-pointer active:scale-95">
                        {{ $slotId ? 'Simpan Perubahan' : 'Simpan Slot' }}
                    </button>
                </div>
            </form>
        </x-ui.dialog>
    @endif

    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 p-4 text-[11px] text-slate-600 leading-relaxed">
        <p class="font-extrabold text-slate-700 mb-1">Cara pakai placement key</p>
        <ul class="list-disc pl-4 space-y-1">
            <li>Komponen slot frontend memanggil <span class="font-mono">IklanService::tampil('kunci.slot')</span>; payload berisi mode banner/kode, ukuran, serta URL impresi &amp; klik.</li>
            <li>Ukuran tinggi dipakai untuk menahan area (min-height) supaya layout tidak bergeser saat unit dimuat.</li>
            <li>Perubahan data iklan atau slot otomatis membersihkan cache <span class="font-mono">iklan:*</span>; nilai <span class="font-mono">iklan_cache_detik</span> mengatur lama cache resolusi.</li>
            <li>Impresi dicatat sekali per 30 menit untuk kombinasi iklan + penempatan + pengunjung yang sama.</li>
            <li>Metrik impresi &amp; klik bergranularitas <span class="font-mono">iklan × penempatan</span> (URL tracking membawa kunci slot pada param <span class="font-mono">s</span>) dan hanya mengukur materi internal (banner/kode iklan milik admin); <span class="font-mono">kode_jaringan</span> slot tidak menghasilkan pencatatan.</li>
            <li>Baris <span class="font-mono">slot_id = NULL</span> berarti materi lintas slot yang dirender tanpa kunci penempatan, bukan satu slot tertentu. Kolom <span class="font-mono">tanggal</span> berbucket <span class="font-mono">iklan_tz_pelaporan</span>, bukan UTC.</li>
        </ul>
    </div>
</div>
