@php
    $hp = \App\Support\TemaPanel::hostinger();
@endphp

<div class="space-y-6">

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

    @if(session()->has('error'))
        <div class="{{ $hp ? 'p-3.5 rounded-xl bg-white border border-hpanel-red/25 text-hpanel-text text-[13px] flex items-center justify-between shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'p-4 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-800 text-xs sm:text-sm font-bold flex items-center justify-between shadow-xs animate-in fade-in slide-in-from-top-2 duration-200' }}">
            <div class="flex items-center gap-3">
                <div class="{{ $hp ? 'w-7 h-7 rounded-lg bg-hpanel-red/10 text-hpanel-red flex items-center justify-center shrink-0' : 'w-7 h-7 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0' }}">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </div>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="{{ $hp ? 'text-gray-400 hover:text-hpanel-red p-1.5 rounded-lg transition-colors cursor-pointer' : 'text-rose-500 hover:text-rose-800 p-1.5 rounded-lg transition-colors cursor-pointer' }}">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <x-table.header
        title="Kategori Laporan"
        subtitle="Kelola taksonomi laporan warga. Kategori aktif tampil pada form Lapor Jabar dan filter laporan."
        badge="Master Data • Jurnalisme Warga"
        icon="tags"
        color="idds"
    >
        <x-slot:actions>
            <a
                href="{{ route('admin.laporan') }}"
                wire:navigate
                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $hp ? 'bg-white hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] border border-gray-200 hover:border-hpanel-purple shadow-sm' : 'sm:px-5 sm:py-2.5 sm:rounded-2xl bg-white hover:bg-slate-50 text-[#0049B8] font-extrabold text-xs uppercase tracking-wider border border-slate-200 shadow-sm' }} transition-all cursor-pointer active:scale-95"
            >
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Daftar Laporan</span>
            </a>
            <button
                type="button"
                wire:click="bukaModalTambah"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl {{ $hp ? 'bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] border border-hpanel-purple shadow-sm' : 'sm:px-5 sm:py-2.5 sm:rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-extrabold text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20' }} transition-all cursor-pointer active:scale-95 group"
            >
                <i data-lucide="plus-circle" class="w-4 h-4 transition-transform group-hover:rotate-90 duration-200"></i>
                <span>Tambah Kategori</span>
            </button>
        </x-slot:actions>
    </x-table.header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 w-full">
        <x-table.stats-card title="Total Kategori" :value="$totalKategori" unit="Kategori" subtitle="Seluruh taksonomi" icon="tags" color="idds" />
        <x-table.stats-card title="Aktif" :value="$totalAktif" unit="Kategori" subtitle="Tampil di form publik" icon="check-circle-2" color="emerald" />
        <x-table.stats-card title="Nonaktif" :value="$totalNonaktif" unit="Kategori" subtitle="Disembunyikan dari publik" icon="eye-off" color="amber" />
        <x-table.stats-card title="Laporan Masuk" :value="$totalLaporan" unit="Laporan" subtitle="Total laporan warga" icon="megaphone" color="cyan" />
    </div>

    <x-table.filter-bar search-placeholder="Cari nama, slug, atau deskripsi kategori..." search-model="cari" />

    <x-table.card>
        <x-table.table loading-target="cari,simpan,toggleAktif,eksekusiHapus">
            <x-table.thead>
                <tr>
                    <x-table.th align="center">Urutan</x-table.th>
                    <x-table.th>Kategori</x-table.th>
                    <x-table.th>Slug</x-table.th>
                    <x-table.th align="center">Dipakai</x-table.th>
                    <x-table.th align="center">Status</x-table.th>
                    <x-table.th align="right">Aksi</x-table.th>
                </tr>
            </x-table.thead>
            <x-table.tbody>
                @forelse($kategoriList as $kategori)
                    <x-table.tr wire:key="row-kategori-laporan-{{ $kategori->id }}">
                        <x-table.td align="center">
                            <span class="{{ $hp ? 'inline-flex items-center justify-center min-w-7 h-7 px-2 rounded-lg bg-gray-50 border border-gray-200/90 text-[11px] font-semibold text-hpanel-muted' : 'inline-flex items-center justify-center min-w-7 h-7 px-2 rounded-lg bg-slate-100 border border-slate-200 text-[10.5px] font-black text-slate-500' }}">
                                {{ $kategori->urutan }}
                            </span>
                        </x-table.td>

                        <x-table.td>
                            <div class="flex items-start gap-2.5 min-w-0">
                                <span
                                    class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 border"
                                    style="background-color: {{ $kategori->kode_warna_hex }}12; color: {{ $kategori->kode_warna_hex }}; border-color: {{ $kategori->kode_warna_hex }}30;"
                                >
                                    <i data-lucide="{{ $kategori->ikon ?: 'tag' }}" class="w-4 h-4"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="{{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-xs font-bold text-slate-900' }}">{{ $kategori->nama_kategori }}</p>
                                    <p class="{{ $hp ? 'text-[11px] text-hpanel-muted line-clamp-1' : 'text-[10.5px] text-slate-400 font-medium line-clamp-1' }}">
                                        {{ $kategori->deskripsi ?: 'Tanpa deskripsi' }}
                                    </p>
                                </div>
                            </div>
                        </x-table.td>

                        <x-table.td>
                            <code class="{{ $hp ? 'text-[11px] font-mono text-hpanel-muted bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200/90' : 'text-[10.5px] font-mono font-bold text-slate-500 bg-slate-50 px-1.5 py-0.5 rounded border border-slate-200' }}">{{ $kategori->slug }}</code>
                        </x-table.td>

                        <x-table.td align="center">
                            <span class="{{ $hp ? 'text-[12px] font-semibold text-hpanel-text' : 'text-xs font-black text-slate-700' }}">{{ $kategori->laporan_count }}</span>
                            <span class="{{ $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10px] text-slate-400 font-medium' }}"> laporan</span>
                        </x-table.td>

                        <x-table.td align="center">
                            <button
                                type="button"
                                wire:click="toggleAktif('{{ $kategori->id }}')"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10.5px] font-bold border transition-all cursor-pointer hover:shadow-sm {{ $kategori->aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-slate-100 text-slate-500 border-slate-200' }}"
                                title="{{ $kategori->aktif ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan' }}"
                            >
                                <span class="w-1.5 h-1.5 rounded-full {{ $kategori->aktif ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $kategori->aktif ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </x-table.td>

                        <x-table.td align="right">
                            <div class="flex items-center justify-end gap-1.5">
                                <x-table.action-btn
                                    size="sm"
                                    variant="warning"
                                    icon="pencil"
                                    loading-target="bukaModalEdit('{{ $kategori->id }}')"
                                    wire:click="bukaModalEdit('{{ $kategori->id }}')"
                                    title="Edit kategori"
                                />
                                <x-table.action-btn
                                    size="sm"
                                    variant="danger"
                                    icon="trash-2"
                                    loading-target="konfirmasiHapus('{{ $kategori->id }}')"
                                    wire:click="konfirmasiHapus('{{ $kategori->id }}')"
                                    title="Hapus kategori"
                                />
                            </div>
                        </x-table.td>
                    </x-table.tr>
                @empty
                    <x-table.empty
                        colspan="6"
                        icon="tags"
                        title="Belum ada kategori laporan"
                        description="Tambahkan kategori agar laporan warga dapat diklasifikasikan."
                        resetAction="resetCari"
                    />
                @endforelse
            </x-table.tbody>
        </x-table.table>
    </x-table.card>

    {{-- MODAL FORM --}}
    @if($tampilkanModalForm)
        <x-ui.dialog
            :title="$editKategoriId ? 'Edit Kategori Laporan' : 'Tambah Kategori Laporan'"
            subtitle="Kategori aktif akan muncul pada form Lapor Jabar."
            max-width="max-w-[600px]"
            on-close="tutupModalForm"
            backdrop-close="tutupModalForm"
        >
            <form wire:submit.prevent="simpan" class="space-y-4 {{ $hp ? 'text-[13.5px]' : 'text-xs' }}">
                <div>
                    <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Nama Kategori *</label>
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="nama_kategori"
                        placeholder="Contoh: Lalu Lintas & Kecelakaan"
                        class="{{ $hp ? 'w-full h-10 px-3.5 bg-white border border-gray-200/90 rounded-xl text-[13.5px] font-normal text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all"
                        required
                    >
                    @error('nama_kategori') <p class="{{ $hp ? 'text-hpanel-red text-[11.5px] mt-1 font-medium' : 'text-rose-600 text-[11px] mt-1 font-bold' }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-bold text-slate-700 uppercase tracking-wider' }}">Slug *</label>
                        <button type="button" wire:click="setSlugManual" class="{{ $hp ? 'text-[11px] text-hpanel-purple font-medium hover:underline cursor-pointer' : 'text-[10px] text-[#0049B8] font-bold hover:underline cursor-pointer' }}">Edit Manual</button>
                    </div>
                    <input
                        type="text"
                        wire:model="slug"
                        placeholder="lalu-lintas"
                        class="{{ $hp ? 'w-full h-10 px-3.5 bg-white border border-gray-200/90 rounded-xl text-[13px] font-mono text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-mono font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all"
                        required
                    >
                    @error('slug') <p class="{{ $hp ? 'text-hpanel-red text-[11.5px] mt-1 font-medium' : 'text-rose-600 text-[11px] mt-1 font-bold' }}">{{ $message }}</p> @enderror
                    @if($editKategoriId)
                        <p class="{{ $hp ? 'text-[11px] text-hpanel-muted mt-1' : 'text-[10px] text-slate-400 font-medium mt-1' }}">Mengubah slug akan ikut memperbarui kategori pada laporan yang sudah ada.</p>
                    @endif
                </div>

                <div>
                    <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Ikon</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(\App\Livewire\Backend\Laporan\KategoriLaporanKelola::PILIHAN_IKON as $ikonPilihan)
                            <button
                                type="button"
                                wire:click="setIkon('{{ $ikonPilihan }}')"
                                class="w-9 h-9 rounded-lg border flex items-center justify-center transition-all cursor-pointer {{ $ikonPilihan === $ikon ? ($hp ? 'bg-hpanel-purpleLight border-hpanel-purple text-hpanel-purple' : 'bg-[#EDF8FF] border-[#0049B8] text-[#0049B8] ring-2 ring-[#0049B8]/20') : ($hp ? 'bg-white border-gray-200 text-hpanel-muted hover:border-gray-300' : 'bg-white border-slate-200 text-slate-500 hover:border-slate-300') }}"
                                title="{{ $ikonPilihan }}"
                            >
                                <i data-lucide="{{ $ikonPilihan }}" class="w-4 h-4"></i>
                            </button>
                        @endforeach
                    </div>
                    @error('ikon') <p class="{{ $hp ? 'text-hpanel-red text-[11.5px] mt-1 font-medium' : 'text-rose-600 text-[11px] mt-1 font-bold' }}">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Warna Aksen</label>
                    <div class="flex items-center gap-2 mb-3 flex-wrap">
                        @foreach(\App\Livewire\Backend\Laporan\KategoriLaporanKelola::PRESET_WARNA as $hex)
                            <button
                                type="button"
                                wire:click="setKodeWarna('{{ $hex }}')"
                                class="w-7 h-7 rounded-full transition-transform cursor-pointer shadow-2xs {{ $kode_warna_hex === $hex ? 'ring-3 ring-offset-2 ring-slate-900 scale-110' : 'hover:scale-105' }}"
                                style="background-color: {{ $hex }}"
                                title="{{ $hex }}"
                            ></button>
                        @endforeach
                        <input type="color" wire:model.live="kode_warna_hex" class="w-8 h-8 rounded-xl cursor-pointer border border-slate-200 p-0.5 bg-white shadow-2xs" title="Pilih warna kustom">
                    </div>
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

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Urutan Tampil</label>
                        <input
                            type="number"
                            min="0"
                            max="999"
                            wire:model="urutan"
                            class="{{ $hp ? 'w-full h-10 px-3.5 bg-white border border-gray-200/90 rounded-xl text-[13.5px] font-normal text-hpanel-text focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10' : 'w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]' }} transition-all"
                        >
                        @error('urutan') <p class="{{ $hp ? 'text-hpanel-red text-[11.5px] mt-1 font-medium' : 'text-rose-600 text-[11px] mt-1 font-bold' }}">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Status</label>
                        <label class="flex items-center gap-2.5 h-10 px-3.5 rounded-xl border {{ $hp ? 'bg-white border-gray-200/90' : 'bg-slate-50 border-slate-200' }} cursor-pointer">
                            <input type="checkbox" wire:model="aktif" class="w-4 h-4 rounded accent-[#0049B8] cursor-pointer">
                            <span class="{{ $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-bold text-slate-700' }}">Tampilkan di form publik</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="{{ $hp ? 'block text-[12.5px] font-medium text-hpanel-text mb-1.5' : 'block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5' }}">Deskripsi (Opsional)</label>
                    <textarea
                        wire:model="deskripsi"
                        rows="2"
                        placeholder="Keterangan singkat kategori ini..."
                        class="{{ $hp ? 'w-full px-3.5 py-2.5 bg-white border border-gray-200/90 rounded-xl text-[13.5px] font-normal text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 resize-none' : 'w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-medium text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] resize-none' }} transition-all"
                    ></textarea>
                    @error('deskripsi') <p class="{{ $hp ? 'text-hpanel-red text-[11.5px] mt-1 font-medium' : 'text-rose-600 text-[11px] mt-1 font-bold' }}">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-5">
                    <button type="button" wire:click="tutupModalForm" class="{{ $hp ? 'h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px]' : 'px-5 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider' }} transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="{{ $hp ? 'h-9 px-4 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white font-semibold text-[13px] shadow-sm' : 'px-6 py-2.5 rounded-2xl bg-[#0049B8] hover:bg-[#003580] text-white font-black text-xs uppercase tracking-wider shadow-md shadow-[#0049B8]/20' }} transition-all cursor-pointer active:scale-95">
                        {{ $editKategoriId ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                    </button>
                </div>
            </form>
        </x-ui.dialog>
    @endif

    {{-- MODAL HAPUS --}}
    @if($tampilkanModalHapus)
        <x-ui.dialog
            title="Hapus Kategori Laporan?"
            subtitle="Tindakan ini tidak dapat dibatalkan."
            max-width="max-w-[440px]"
            on-close="batalHapus"
        >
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
                            Terdapat <span class="font-semibold">{{ $hapusLinkedCount }} laporan</span> yang memakai kategori ini. Nonaktifkan saja jika tidak ingin ditampilkan di form publik.
                        </div>
                    </div>
                @endif

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="batalHapus" class="h-9 px-4 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-hpanel-text font-semibold text-[13px] transition-colors cursor-pointer">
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
