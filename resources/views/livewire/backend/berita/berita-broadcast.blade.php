@php
    $hp = \App\Support\TemaPanel::hostinger();

    $panel = $hp ? 'bg-white border border-gray-200/90 rounded-xl' : 'bg-white border border-slate-200/80 rounded-2xl';
    $teksUtama = $hp ? 'text-hpanel-text' : 'text-slate-900';
    $teksMuted = $hp ? 'text-[11.5px] text-hpanel-muted' : 'text-[11.5px] text-slate-500';
    $label = $hp ? 'text-[10.5px] font-medium uppercase tracking-wide text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400';
    $pembatas = $hp ? 'border-gray-100' : 'border-slate-100';
    $btnPrimary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-lg bg-hpanel-purple hover:bg-hpanel-purpleHover text-white text-[12px] font-semibold border border-hpanel-purple shadow-sm transition-all cursor-pointer active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100'
        : 'inline-flex items-center justify-center gap-1.5 h-9 px-3.5 rounded-lg bg-[#0049B8] hover:bg-[#003580] text-white text-[11.5px] font-bold shadow-sm transition-all cursor-pointer active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100';
    $btnSecondary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg bg-white border border-gray-200/90 text-hpanel-text text-[12px] font-semibold hover:bg-gray-50 transition-colors cursor-pointer'
        : 'inline-flex items-center justify-center gap-1.5 h-8 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 text-[11px] font-bold hover:bg-slate-50 transition-colors cursor-pointer';
    $input = $hp
        ? 'w-full h-9 px-3 rounded-lg bg-white border border-gray-200/90 text-[12.5px] text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15 transition-colors'
        : 'w-full h-9 px-3 rounded-lg bg-white border border-slate-200 text-[12px] text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/15 transition-colors';
    $inputSm = $hp
        ? 'w-full h-8 pl-8 pr-2 rounded-md bg-white border border-gray-200/90 text-[12px] text-hpanel-text placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/15 transition-colors'
        : 'w-full h-8 pl-8 pr-2 rounded-md bg-white border border-slate-200 text-[11.5px] text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#0049B8] focus:ring-2 focus:ring-[#0049B8]/15 transition-colors';
    $chip = $hp
        ? 'inline-flex items-center gap-1 px-2.5 h-7 rounded-md border border-gray-200/90 bg-white text-[11px] font-semibold text-hpanel-text hover:border-hpanel-purple hover:text-hpanel-purple transition-colors cursor-pointer'
        : 'inline-flex items-center gap-1 px-2.5 h-7 rounded-md border border-slate-200 bg-white text-[10.5px] font-bold text-slate-600 hover:border-[#0049B8] hover:text-[#0049B8] transition-colors cursor-pointer';
    $chipAktif = $hp
        ? 'inline-flex items-center gap-1 px-2.5 h-7 rounded-md border border-hpanel-purple/40 bg-hpanel-purpleLight text-[11px] font-semibold text-hpanel-purple'
        : 'inline-flex items-center gap-1 px-2.5 h-7 rounded-md border border-[#0049B8]/30 bg-[#EDF8FF] text-[10.5px] font-bold text-[#0049B8]';

    $artikelDipilih = $daftarBerita->firstWhere('id', $beritaId);
    $panjangPesan = mb_strlen($pesanManual);
    $jumlahDipilih = count($targetIds);
    $jumlahKontakDipilih = count($kontakDipilih);
    $konfirmasiKirim = $modeTarget === 'kontak'
        ? $jumlahKontakDipilih . ' kontak personal'
        : ($modeTarget === 'pilih' ? $jumlahDipilih . ' target terpilih' : $jumlahAktif . ' target aktif');

    $tabs = [
        'target' => ['label' => 'Target Siaran', 'icon' => 'users', 'badge' => $jumlahAktif],
        'kirim' => ['label' => 'Kirim Manual', 'icon' => 'send', 'badge' => null],
        'riwayat' => ['label' => 'Riwayat', 'icon' => 'history', 'badge' => $riwayat->count()],
        'pengaturan' => ['label' => 'Pengaturan', 'icon' => 'settings-2', 'badge' => null],
    ];

    $modeTab = $hp
        ? 'px-3 py-1.5 rounded-lg text-[12.5px] font-semibold transition-colors flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap'
        : 'px-3.5 sm:px-4 py-2 rounded-xl text-[11px] font-bold uppercase tracking-wider transition-all flex items-center gap-2 cursor-pointer shrink-0 whitespace-nowrap';
    $modeTabAktif = $hp
        ? 'bg-hpanel-purpleLight text-hpanel-purple'
        : 'shadow-sm text-white';
    $modeTabIdle = $hp
        ? 'text-gray-500 hover:text-hpanel-text hover:bg-gray-50'
        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80';
@endphp

<div class="space-y-4">

    {{-- Notifikasi --}}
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

    {{-- Header --}}
    <x-table.header
        title="Broadcast WhatsApp Berita"
        subtitle="Siarkan artikel terbit ke nomor dan grup WhatsApp pilihan, otomatis saat publikasi atau manual dari halaman ini."
        badge="Publikasi Media • Siaran WhatsApp"
        icon="message-circle"
        color="idds"
    >
        <x-slot:actions>
            <div class="flex items-center gap-2 flex-wrap justify-end">
                <a href="{{ route('admin.berita') }}" wire:navigate class="{{ $btnSecondary }}">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Berita</span>
                </a>

                <button type="button" wire:click="sinkronGrup" class="{{ $btnPrimary }}" wire:loading.attr="disabled" wire:target="sinkronGrup">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5" wire:loading.class="animate-spin" wire:target="sinkronGrup"></i>
                    <span wire:loading.remove wire:target="sinkronGrup">Sinkron Grup WA</span>
                    <span wire:loading wire:target="sinkronGrup">Menyinkronkan...</span>
                </button>
            </div>
        </x-slot:actions>
    </x-table.header>

    {{-- Ringkasan --}}
    <div class="hidden sm:grid grid-cols-2 xl:grid-cols-4 gap-2.5 sm:gap-3">
        <x-table.stats-card
            title="Target Aktif"
            :value="number_format($jumlahAktif)"
            unit="Tujuan"
            subtitle="Siap menerima siaran"
            icon="users"
            color="emerald"
            :active="$tab === 'target' && $filterTipe === 'semua'"
            :pulse="$jumlahAktif > 0"
            loading-target="lihatTarget, simpanTarget, hapusTarget, toggleAktifTarget"
            wire:click="lihatTarget('semua')"
        />
        <x-table.stats-card
            title="Nomor WhatsApp"
            :value="number_format($jumlahNomor)"
            unit="Nomor"
            subtitle="Kontak perorangan"
            icon="smartphone"
            color="idds"
            :active="$tab === 'target' && $filterTipe === 'nomor'"
            loading-target="lihatTarget"
            wire:click="lihatTarget('nomor')"
        />
        <x-table.stats-card
            title="Grup WhatsApp"
            :value="number_format($jumlahGrup)"
            unit="Grup"
            subtitle="Hasil sinkron gateway"
            icon="messages-square"
            color="cyan"
            :active="$tab === 'target' && $filterTipe === 'grup'"
            loading-target="lihatTarget, sinkronGrup"
            wire:click="lihatTarget('grup')"
        />
        <x-table.stats-card
            title="Broadcast Otomatis"
            :value="$otomatis ? 'Aktif' : 'Nonaktif'"
            :subtitle="$otomatis ? 'Terpicu saat artikel publish' : 'Siaran hanya manual'"
            icon="zap"
            :color="$otomatis ? 'emerald' : 'slate'"
            :active="$tab === 'pengaturan'"
            :pulse="$otomatis"
            loading-target="setTab, simpanPengaturan"
            wire:click="setTab('pengaturan')"
        />
    </div>

    {{-- Tabs --}}
    <div class="{{ $hp ? 'bg-white p-1 rounded-xl border border-gray-200/90 shadow-[0_1px_2px_rgba(0,0,0,0.02)]' : 'bg-white p-1.5 rounded-2xl border border-slate-200/80 shadow-xs' }}">
        <div class="flex items-center gap-1 overflow-x-auto scrollbar-none" role="tablist" aria-label="Bagian broadcast WhatsApp">
            @foreach ($tabs as $kunci => $item)
                <button type="button" role="tab" aria-selected="{{ $tab === $kunci ? 'true' : 'false' }}"
                    wire:click="setTab('{{ $kunci }}')"
                    @if(!$hp && $tab === $kunci) style="background-color: var(--cms-primary);" @endif
                    class="{{ $modeTab }} {{ $tab === $kunci ? $modeTabAktif : $modeTabIdle }}">
                    <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 {{ $tab === $kunci ? ($hp ? 'text-hpanel-purple' : 'text-white') : 'text-slate-400' }}"></i>
                    <span>{{ $item['label'] }}</span>
                    @if($item['badge'] !== null)
                        <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold leading-none {{ $tab === $kunci ? ($hp ? 'bg-white/80 text-hpanel-purple' : 'bg-white/20 text-white') : ($hp ? 'bg-gray-100 text-gray-500' : 'bg-slate-100 text-slate-500') }}">
                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                        </span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- ================= TAB TARGET ================= --}}
    @if ($tab === 'target')
        <div class="{{ $panel }} overflow-hidden">
            <div class="px-4 py-3 border-b {{ $pembatas }} space-y-2.5">
                <div class="flex items-start sm:items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[13px] font-bold {{ $teksUtama }}">Daftar Target</p>
                        <p class="text-[11px] {{ $teksMuted }}">{{ $daftarTarget->count() }} ditampilkan · {{ $jumlahAktif }} aktif menerima siaran</p>
                    </div>
                    <button type="button" wire:click="bukaFormTarget" class="{{ $btnPrimary }} shrink-0">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Tambah Target</span>
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                    <div class="relative flex-1 sm:max-w-xs">
                        <i data-lucide="search" class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" wire:model.live.debounce.400ms="cariTarget" placeholder="Cari nama atau nomor..." class="{{ $input }} pl-8 pr-8">
                        @if ($cariTarget !== '')
                            <button type="button" wire:click="$set('cariTarget', '')" class="absolute right-2 top-1/2 -translate-y-1/2 p-0.5 rounded text-slate-400 hover:text-slate-600 cursor-pointer" aria-label="Hapus pencarian">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        @endif
                    </div>
                    <div class="flex items-center gap-1">
                        @foreach (['semua' => 'Semua', 'nomor' => 'Nomor', 'grup' => 'Grup'] as $nilai => $teks)
                            <button type="button" wire:click="$set('filterTipe', '{{ $nilai }}')" class="{{ $filterTipe === $nilai ? $chipAktif : $chip }}">{{ $teks }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Form inline --}}
            @if ($formTargetTerbuka)
                <div class="px-4 py-3 border-b {{ $pembatas }} {{ $hp ? 'bg-gray-50/60' : 'bg-slate-50/60' }}">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <p class="text-[12.5px] font-bold {{ $teksUtama }}">{{ $targetId ? 'Ubah target siaran' : 'Target siaran baru' }}</p>
                        <button type="button" wire:click="tutupFormTarget" class="p-1 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer" aria-label="Tutup formulir target">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                        <div class="lg:col-span-4">
                            <label class="{{ $label }} block mb-1">Nama Target</label>
                            <input type="text" wire:model="namaTarget" placeholder="Contoh: Redaksi Kormi" class="{{ $input }}">
                            @error('namaTarget') <p class="mt-1 text-[10.5px] font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="lg:col-span-2">
                            <label class="{{ $label }} block mb-1">Tipe</label>
                            <select wire:model.live="tipeTarget" class="{{ $input }}">
                                <option value="nomor">Nomor WhatsApp</option>
                                <option value="grup">Grup WhatsApp</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-6">
                            <label class="{{ $label }} block mb-1">{{ $tipeTarget === 'grup' ? 'ID Grup (…@g.us)' : 'Nomor WhatsApp' }}</label>
                            <input type="text" wire:model="tujuanTarget" placeholder="{{ $tipeTarget === 'grup' ? '1203630xxxxx@g.us' : '0812xxxxxxx atau 62812xxxxxxx' }}" class="{{ $input }}">
                            @error('tujuanTarget') <p class="mt-1 text-[10.5px] font-semibold text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 lg:col-span-6">
                            <label class="{{ $label }} block mb-1">Keterangan <span class="normal-case font-normal">(opsional)</span></label>
                            <input type="text" wire:model="keteranganTarget" placeholder="Catatan internal" class="{{ $input }}">
                        </div>
                        <div class="lg:col-span-3 flex lg:items-end">
                            <label class="inline-flex items-center gap-2 h-9 text-[12px] font-semibold {{ $teksUtama }} cursor-pointer">
                                <input type="checkbox" wire:model="aktifTarget" class="w-4 h-4 rounded border-slate-300 {{ $hp ? 'text-hpanel-purple focus:ring-hpanel-purple' : 'text-[#0049B8] focus:ring-[#0049B8]' }}">
                                Aktif menerima broadcast
                            </label>
                        </div>
                        <div class="lg:col-span-3 flex items-end gap-2 lg:justify-end">
                            <button type="button" wire:click="simpanTarget" class="{{ $btnPrimary }}">{{ $targetId ? 'Simpan Perubahan' : 'Tambah Target' }}</button>
                            <button type="button" wire:click="tutupFormTarget" class="{{ $btnSecondary }}">Batal</button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="divide-y {{ $hp ? 'divide-gray-100' : 'divide-slate-100' }}">
                @forelse ($daftarTarget as $t)
                    <div class="px-4 py-2.5 flex items-center gap-3 transition-colors {{ $hp ? 'hover:bg-gray-50/60' : 'hover:bg-slate-50/60' }}">
                        <div class="w-8 h-8 rounded-lg border {{ $hp ? 'border-gray-200/90 bg-gray-50 text-gray-500' : 'border-slate-200/80 bg-slate-50 text-slate-500' }} flex items-center justify-center shrink-0">
                            <i data-lucide="{{ $t->adalahGrup() ? 'messages-square' : 'smartphone' }}" class="w-3.5 h-3.5"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <p class="text-[12.5px] font-semibold {{ $teksUtama }} truncate">{{ $t->nama }}</p>
                                <span class="inline-flex items-center gap-1 text-[9.5px] font-semibold uppercase tracking-wide text-slate-500 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $t->adalahGrup() ? 'bg-sky-500' : 'bg-emerald-500' }}"></span>
                                    {{ $t->adalahGrup() ? 'Grup' : 'Nomor' }}
                                </span>
                                @if (!$t->aktif)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase tracking-wide bg-slate-100 text-slate-500 shrink-0">Nonaktif</span>
                                @endif
                            </div>
                            <p class="text-[11px] {{ $teksMuted }} truncate font-mono">{{ $t->tujuan }}@if ($t->keterangan)<span class="font-sans"> · {{ $t->keterangan }}</span>@endif</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" wire:click="toggleAktifTarget('{{ $t->id }}')" role="switch" aria-checked="{{ $t->aktif ? 'true' : 'false' }}"
                                title="{{ $t->aktif ? 'Nonaktifkan target' : 'Aktifkan target' }}"
                                class="relative w-8 h-[18px] rounded-full transition-colors shrink-0 cursor-pointer {{ $t->aktif ? ($hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]') : 'bg-slate-200 hover:bg-slate-300' }}">
                                <span class="absolute top-[2px] left-0 w-3.5 h-3.5 rounded-full bg-white shadow-[0_1px_2px_rgba(0,0,0,0.15)] transition-transform {{ $t->aktif ? 'translate-x-[16px]' : 'translate-x-[2px]' }}"></span>
                            </button>
                            <x-table.action-btn variant="default" size="sm" icon="pencil" wire:click="bukaFormTarget('{{ $t->id }}')" title="Ubah target" aria-label="Ubah target {{ $t->nama }}" />
                            <x-table.action-btn variant="danger" size="sm" icon="trash-2" wire:click="hapusTarget('{{ $t->id }}')" wire:confirm="Hapus target {{ $t->nama }}?" title="Hapus target" aria-label="Hapus target {{ $t->nama }}" />
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-12 text-center">
                        <div class="w-12 h-12 rounded-full {{ $hp ? 'bg-gray-50 border border-gray-200 text-gray-400' : 'bg-slate-50 border border-slate-200 text-slate-400' }} flex items-center justify-center mx-auto">
                            <i data-lucide="{{ $cariTarget !== '' || $filterTipe !== 'semua' ? 'search-x' : 'users' }}" class="w-5 h-5"></i>
                        </div>
                        <h3 class="mt-3 text-[13px] font-bold {{ $teksUtama }}">{{ $cariTarget !== '' || $filterTipe !== 'semua' ? 'Target tidak ditemukan' : 'Belum ada target broadcast' }}</h3>
                        <p class="mt-1 text-[11.5px] {{ $teksMuted }} max-w-sm mx-auto">{{ $cariTarget !== '' || $filterTipe !== 'semua' ? 'Ubah kata kunci atau reset filter untuk melihat seluruh target.' : 'Tambahkan nomor manual atau sinkronkan grup WhatsApp yang sudah diikuti gateway.' }}</p>
                        <div class="mt-4 flex items-center justify-center gap-2 flex-wrap">
                            @if ($cariTarget !== '' || $filterTipe !== 'semua')
                                <button type="button" wire:click="lihatTarget('semua')" class="{{ $btnSecondary }}">
                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                    <span>Reset Filter</span>
                                </button>
                            @else
                                <button type="button" wire:click="bukaFormTarget" class="{{ $btnPrimary }}">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                    <span>Tambah Target</span>
                                </button>
                                <button type="button" wire:click="sinkronGrup" class="{{ $btnSecondary }}">
                                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                    <span>Sinkron Grup</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- ================= TAB KIRIM ================= --}}
    @if ($tab === 'kirim')
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-3 items-start">
            <div class="lg:col-span-3 {{ $panel }} overflow-hidden">
                <div class="px-4 py-3 border-b {{ $pembatas }}">
                    <p class="text-[13px] font-bold {{ $teksUtama }}">Susun Broadcast Manual</p>
                    <p class="text-[11px] {{ $teksMuted }}">Pilih artikel, tentukan penerima, lalu periksa pesan sebelum dikirim.</p>
                </div>

                <div class="p-4 space-y-3.5">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="{{ $label }}">Artikel Berita</label>
                            @if ($artikelDipilih)
                                <a href="{{ route('berita.detail', $artikelDipilih->slug) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[10.5px] font-semibold {{ $hp ? 'text-hpanel-purple hover:underline' : 'text-[#0049B8] hover:underline' }}">
                                    <i data-lucide="external-link" class="w-3 h-3"></i>
                                    Lihat artikel
                                </a>
                            @endif
                        </div>
                        <select wire:model.live="beritaId" class="{{ $input }}">
                            <option value="">— Pilih artikel terbit —</option>
                            @foreach ($daftarBerita as $b)
                                <option value="{{ $b->id }}">{{ \Illuminate\Support\Str::limit($b->judul, 90) }}</option>
                            @endforeach
                        </select>
                        @error('beritaId') <p class="mt-1 text-[10.5px] font-semibold text-rose-600">{{ $message }}</p> @enderror
                        @if ($artikelDipilih?->tanggal_publikasi)
                            <p class="mt-1 text-[10.5px] {{ $teksMuted }}">Terbit {{ $artikelDipilih->tanggal_publikasi->locale('id')->translatedFormat('d F Y') }}</p>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="{{ $label }}">Target Penerima</label>
                            @if ($modeTarget === 'pilih' || $modeTarget === 'kontak')
                                <span class="text-[10.5px] font-semibold {{ ($jumlahDipilih + $jumlahKontakDipilih) > 0 ? ($hp ? 'text-hpanel-purple' : 'text-[#0049B8]') : 'text-slate-400' }}">
                                    {{ $modeTarget === 'kontak' ? $jumlahKontakDipilih : $jumlahDipilih }} dipilih
                                </span>
                            @endif
                        </div>
                        <div class="grid grid-cols-3 gap-1 p-1 rounded-lg {{ $hp ? 'bg-gray-100/80' : 'bg-slate-100' }}">
                            <button type="button" wire:click="$set('modeTarget', 'semua')"
                                class="inline-flex items-center justify-center gap-1 h-8 px-1 rounded-md text-[11px] font-semibold transition-all cursor-pointer truncate {{ $modeTarget === 'semua' ? ($hp ? 'bg-white text-hpanel-purple shadow-sm' : 'bg-white text-[#0049B8] shadow-sm') : 'text-slate-500 hover:text-slate-800' }}">
                                <i data-lucide="users" class="w-3.5 h-3.5 shrink-0"></i>
                                <span class="truncate">Semua ({{ $jumlahAktif }})</span>
                            </button>
                            <button type="button" wire:click="$set('modeTarget', 'pilih')"
                                class="inline-flex items-center justify-center gap-1 h-8 px-1 rounded-md text-[11px] font-semibold transition-all cursor-pointer truncate {{ $modeTarget === 'pilih' ? ($hp ? 'bg-white text-hpanel-purple shadow-sm' : 'bg-white text-[#0049B8] shadow-sm') : 'text-slate-500 hover:text-slate-800' }}">
                                <i data-lucide="check-square" class="w-3.5 h-3.5 shrink-0"></i>
                                <span class="truncate">Pilih target</span>
                            </button>
                            <button type="button" wire:click="pilihModeKontak" wire:loading.attr="disabled" wire:target="pilihModeKontak, muatKontak"
                                class="inline-flex items-center justify-center gap-1 h-8 px-1 rounded-md text-[11px] font-semibold transition-all cursor-pointer truncate disabled:opacity-70 {{ $modeTarget === 'kontak' ? ($hp ? 'bg-white text-hpanel-purple shadow-sm' : 'bg-white text-[#0049B8] shadow-sm') : 'text-slate-500 hover:text-slate-800' }}">
                                <i data-lucide="contact-round" class="w-3.5 h-3.5 shrink-0"></i>
                                <span class="truncate">Kontak personal</span>
                            </button>
                        </div>

                        @if ($modeTarget === 'pilih')
                            <div class="mt-2 rounded-lg border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} overflow-hidden">
                                <div class="max-h-52 overflow-y-auto divide-y {{ $hp ? 'divide-gray-100' : 'divide-slate-100' }}">
                                    @forelse (\App\Models\Content\WaBroadcastTarget::aktif()->orderBy('tipe')->orderBy('nama')->get() as $t)
                                        <label class="flex items-center gap-2.5 px-2.5 py-2 text-[11.5px] {{ $teksUtama }} cursor-pointer {{ $hp ? 'hover:bg-gray-50' : 'hover:bg-slate-50' }}">
                                            <input type="checkbox" wire:model="targetIds" value="{{ $t->id }}" class="w-3.5 h-3.5 rounded border-slate-300 {{ $hp ? 'text-hpanel-purple focus:ring-hpanel-purple' : 'text-[#0049B8] focus:ring-[#0049B8]' }}">
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate font-semibold">{{ $t->nama }}</span>
                                                <span class="block truncate text-[10px] {{ $teksMuted }} font-mono">{{ $t->tujuan }}</span>
                                            </span>
                                            <span class="inline-flex items-center gap-1 text-[9px] font-semibold uppercase tracking-wide shrink-0 {{ $t->adalahGrup() ? 'text-sky-600' : 'text-emerald-600' }}"><span class="w-1 h-1 rounded-full bg-current"></span>{{ $t->adalahGrup() ? 'Grup' : 'Nomor' }}</span>
                                        </label>
                                    @empty
                                        <p class="px-2.5 py-3 text-[11px] {{ $teksMuted }}">Belum ada target aktif. Tambahkan dulu di tab Target Siaran.</p>
                                    @endforelse
                                </div>
                            </div>
                            <div class="flex items-center gap-2 mt-1.5">
                                <button type="button" wire:click="pilihSemuaTarget" class="text-[10.5px] font-semibold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }} hover:underline cursor-pointer">Pilih semua</button>
                                <button type="button" wire:click="kosongkanTarget" class="text-[10.5px] font-semibold text-slate-500 hover:underline cursor-pointer">Kosongkan</button>
                                @if ($jumlahDipilih === 0)
                                    <span class="ml-auto text-[10px] {{ $teksMuted }}">Belum ada target dipilih</span>
                                @endif
                            </div>
                            @error('targetIds') <p class="mt-1 text-[10.5px] font-semibold text-rose-600">{{ $message }}</p> @enderror
                        @elseif ($modeTarget === 'kontak')
                            <div class="mt-2 space-y-2">
                                <div wire:loading wire:target="pilihModeKontak, muatKontak" class="rounded-lg border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} p-4 flex items-center justify-center gap-2 text-[11.5px] {{ $teksMuted }}">
                                    <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin"></i>
                                    Memuat kontak dari WhatsApp...
                                </div>

                                @if (! $kontakSiap)
                                    <div wire:loading.remove wire:target="pilihModeKontak, muatKontak" class="rounded-lg border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} p-4 text-center">
                                        <p class="text-[11.5px] font-semibold {{ $teksUtama }}">Kontak personal belum dimuat</p>
                                        <p class="text-[10.5px] {{ $teksMuted }} mt-0.5">Ambil buku alamat dari gateway WhatsApp untuk memilih penerima.</p>
                                        <button type="button" wire:click="muatKontak(true)" class="{{ $btnSecondary }} mt-2">
                                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                            <span>Muat Kontak</span>
                                        </button>
                                    </div>
                                @else
                                    <div class="rounded-lg border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} overflow-hidden">
                                        <div class="flex items-center gap-2 px-2.5 py-2 border-b {{ $pembatas }} {{ $hp ? 'bg-gray-50/60' : 'bg-slate-50/60' }}">
                                            <div class="relative flex-1">
                                                <i data-lucide="search" class="w-3.5 h-3.5 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                                <input type="text" wire:model.live.debounce.300ms="cariKontak" placeholder="Cari nama atau nomor kontak..." class="{{ $inputSm }}">
                                            </div>
                                            <x-table.action-btn variant="default" size="sm" icon="refresh-cw" wire:click="muatKontak(true)" wire:loading.attr="disabled" wire:target="muatKontak" title="Muat ulang kontak" aria-label="Muat ulang daftar kontak" />
                                        </div>

                                        <div class="max-h-56 overflow-y-auto divide-y {{ $hp ? 'divide-gray-100' : 'divide-slate-100' }}">
                                            @forelse ($kontakTampil as $k)
                                                <label class="flex items-center gap-2.5 px-2.5 py-2 text-[11.5px] {{ $teksUtama }} cursor-pointer {{ $hp ? 'hover:bg-gray-50' : 'hover:bg-slate-50' }}">
                                                    <input type="checkbox" wire:model="kontakDipilih" value="{{ $k['nomor'] }}" class="w-3.5 h-3.5 rounded border-slate-300 {{ $hp ? 'text-hpanel-purple focus:ring-hpanel-purple' : 'text-[#0049B8] focus:ring-[#0049B8]' }}">
                                                    <span class="w-7 h-7 rounded-full border {{ $hp ? 'border-gray-200/90 bg-gray-50 text-gray-500' : 'border-slate-200/80 bg-slate-50 text-slate-500' }} flex items-center justify-center text-[10px] font-semibold shrink-0">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($k['nama'], 0, 1)) }}</span>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block truncate font-semibold">{{ $k['nama'] }}</span>
                                                        <span class="block truncate text-[10px] {{ $teksMuted }} font-mono">+{{ $k['nomor'] }}</span>
                                                    </span>
                                                </label>
                                            @empty
                                                <p class="px-2.5 py-6 text-center text-[11px] {{ $teksMuted }}">{{ $cariKontak !== '' ? 'Kontak tidak ditemukan. Coba kata kunci lain.' : 'Tidak ada kontak personal tersimpan di WhatsApp.' }}</p>
                                            @endforelse
                                        </div>

                                        <div class="flex items-center gap-2 flex-wrap px-2.5 py-2 border-t {{ $pembatas }} {{ $hp ? 'bg-gray-50/60' : 'bg-slate-50/60' }}">
                                            <span class="text-[10.5px] font-semibold {{ $teksUtama }}">{{ $jumlahKontakDipilih }} dipilih</span>
                                            <span class="h-3 w-px bg-slate-200"></span>
                                            <button type="button" wire:click="pilihSemuaKontak" class="text-[10.5px] font-semibold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }} hover:underline cursor-pointer">Pilih tampil ({{ count($kontakTampil) }})</button>
                                            <button type="button" wire:click="kosongkanKontak" class="text-[10.5px] font-semibold text-slate-500 hover:underline cursor-pointer">Kosongkan</button>
                                            <button type="button" wire:click="simpanKontakTarget" @disabled($jumlahKontakDipilih === 0)
                                                class="inline-flex items-center gap-1 text-[10.5px] font-semibold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }} hover:underline cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed disabled:no-underline">
                                                <i data-lucide="bookmark-plus" class="w-3 h-3"></i>
                                                Simpan ke target
                                            </button>
                                            <span class="ml-auto text-[10px] {{ $teksMuted }}">{{ number_format($jumlahKontakTersedia) }} kontak · {{ number_format($jumlahKontakHasil) }} hasil</span>
                                        </div>
                                    </div>

                                    <label class="inline-flex items-center gap-2 text-[10.5px] {{ $teksMuted }} cursor-pointer select-none">
                                        <input type="checkbox" wire:model="simpanKontakSebagaiTarget" class="w-3.5 h-3.5 rounded border-slate-300 {{ $hp ? 'text-hpanel-purple focus:ring-hpanel-purple' : 'text-[#0049B8] focus:ring-[#0049B8]' }}">
                                        <span>Simpan kontak terpilih sebagai target siaran saat mengirim</span>
                                    </label>
                                @endif

                                @error('kontakDipilih') <p class="text-[10.5px] font-semibold text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="{{ $label }}">Pesan Broadcast</label>
                            <span class="text-[10px] font-semibold {{ $panjangPesan > 3800 ? 'text-rose-500' : $teksMuted }}">{{ $panjangPesan }}/4000</span>
                        </div>
                        <textarea wire:model.live.debounce.500ms="pesanManual" rows="7" placeholder="Pilih artikel untuk mengisi pesan dari template, atau tulis pesan sendiri..." class="{{ $input }} !h-auto py-2 leading-relaxed"></textarea>
                        @error('pesanManual') <p class="mt-1 text-[10.5px] font-semibold text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="px-4 py-3 border-t {{ $pembatas }} flex flex-col sm:flex-row sm:items-center gap-2">
                    <p class="text-[10.5px] {{ $teksMuted }} sm:mr-auto">Pengiriman berjalan langsung setelah tombol ditekan.</p>
                    <button type="button" wire:click="kirimBroadcast"
                        wire:confirm="Kirim broadcast WhatsApp ke {{ $konfirmasiKirim }}? Pastikan penerima sudah benar."
                        @disabled($beritaId === '' || trim($pesanManual) === '' || ($modeTarget === 'pilih' && $jumlahDipilih === 0) || ($modeTarget === 'kontak' && $jumlahKontakDipilih === 0))
                        class="{{ $btnPrimary }} w-full sm:w-auto" wire:loading.attr="disabled" wire:target="kirimBroadcast">
                        <i data-lucide="send" class="w-3.5 h-3.5" wire:loading.class="animate-pulse" wire:target="kirimBroadcast"></i>
                        <span wire:loading.remove wire:target="kirimBroadcast">Kirim Sekarang</span>
                        <span wire:loading wire:target="kirimBroadcast">Mengirim...</span>
                    </button>
                </div>
            </div>

            <div class="lg:col-span-2 space-y-3">
                <div class="{{ $panel }} overflow-hidden">
                    <div class="px-4 py-3 border-b {{ $pembatas }} flex items-center gap-2">
                        <i data-lucide="message-circle" class="w-3.5 h-3.5 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}"></i>
                        <p class="text-[12.5px] font-bold {{ $teksUtama }}">Pratinjau Pesan</p>
                        <span class="ml-auto text-[10px] {{ $teksMuted }}">WhatsApp</span>
                    </div>
                    <div class="p-3">
                        <div class="rounded-lg overflow-hidden border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }}">
                            <div class="px-3 py-2 bg-[#075E54] text-white flex items-center gap-2">
                                <i data-lucide="users-round" class="w-3.5 h-3.5"></i>
                                <span class="text-[11.5px] font-semibold truncate">Broadcast Siaran</span>
                                <span class="ml-auto text-[9px] uppercase tracking-wide text-white/70">Pratinjau</span>
                            </div>
                            <div class="bg-[#ECE5DD] p-3 min-h-44">
                                @if ($pesanManual !== '')
                                    <div class="bg-white rounded-lg rounded-tl-none p-2.5 shadow-sm text-[12px] leading-relaxed text-slate-800 whitespace-pre-line break-words">{{ $pesanManual }}</div>
                                @else
                                    <div class="h-28 flex items-center justify-center text-center px-4">
                                        <p class="text-[11px] text-slate-500">Pilih artikel atau tulis pesan untuk melihat pratinjau.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <p class="mt-2 text-[10.5px] {{ $teksMuted }} leading-relaxed">Placeholder didukung: <code class="font-mono">{judul}</code>, <code class="font-mono">{ringkasan}</code>, <code class="font-mono">{kategori}</code>, <code class="font-mono">{url}</code>.</p>

                        <div class="mt-3 pt-2.5 border-t {{ $pembatas }} space-y-1.5">
                            <div class="flex items-start gap-2">
                                <i data-lucide="zap" class="w-3.5 h-3.5 mt-0.5 shrink-0 {{ $otomatis ? 'text-emerald-500' : 'text-slate-400' }}"></i>
                                <p class="text-[10.5px] {{ $teksMuted }} leading-relaxed">Broadcast otomatis <span class="font-semibold {{ $teksUtama }}">{{ $otomatis ? 'aktif' : 'nonaktif' }}</span>. {{ $otomatis ? 'Saat artikel publish, semua target aktif juga menerima pesan.' : 'Aktifkan di tab Pengaturan agar artikel publish terkirim otomatis.' }}</p>
                            </div>
                            <div class="flex items-start gap-2">
                                <i data-lucide="clock-3" class="w-3.5 h-3.5 mt-0.5 shrink-0 text-slate-400"></i>
                                <p class="text-[10.5px] {{ $teksMuted }} leading-relaxed">Pastikan gateway WhatsApp tersambung sebelum mengirim agar tidak ada penerima yang gagal.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ================= TAB RIWAYAT ================= --}}
    @if ($tab === 'riwayat')
        <div class="space-y-2">
            @forelse ($riwayat as $r)
                @php
                    $warnaStatus = match ($r->status) {
                        'selesai' => 'bg-emerald-50 text-emerald-700',
                        'gagal' => 'bg-rose-50 text-rose-700',
                        'diproses' => 'bg-amber-50 text-amber-700',
                        default => 'bg-slate-100 text-slate-600',
                    };
                @endphp
                <div class="{{ $panel }} overflow-hidden">
                    <div class="px-4 py-2.5 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg {{ $r->sumber === 'otomatis' ? 'bg-amber-50 text-amber-600' : ($hp ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'bg-[#EDF8FF] text-[#0049B8]') }} flex items-center justify-center shrink-0">
                            <i data-lucide="{{ $r->sumber === 'otomatis' ? 'zap' : 'send' }}" class="w-3.5 h-3.5"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <p class="text-[12.5px] font-semibold {{ $teksUtama }} truncate">{{ $r->judul }}</p>
                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-semibold uppercase tracking-wide {{ $warnaStatus }}"><span class="w-1 h-1 rounded-full bg-current"></span>{{ $r->labelStatus() }}</span>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded border {{ $hp ? 'border-gray-200/90 text-gray-500' : 'border-slate-200 text-slate-500' }} text-[9px] font-semibold uppercase tracking-wide">{{ $r->sumber }}</span>
                            </div>
                            <p class="text-[10.5px] {{ $teksMuted }}">{{ $r->dibuat_pada?->locale('id')->translatedFormat('d M Y H:i') }} · {{ $r->total_berhasil }} terkirim / {{ $r->total_gagal }} gagal / {{ $r->total_target }} target</p>
                        </div>
                        <button type="button" wire:click="lihatDetail('{{ $r->id }}')" class="{{ $btnSecondary }} shrink-0" aria-expanded="{{ $detailBroadcastId === $r->id ? 'true' : 'false' }}">
                            <i data-lucide="{{ $detailBroadcastId === $r->id ? 'chevron-up' : 'chevron-down' }}" class="w-3.5 h-3.5"></i>
                            <span class="hidden sm:inline">Detail</span>
                        </button>
                    </div>

                    @if ($detailBroadcastId === $r->id && $detailBroadcast && $detailBroadcast->id === $r->id)
                        <div class="px-4 py-3 border-t {{ $pembatas }} {{ $hp ? 'bg-gray-50/60' : 'bg-slate-50/60' }} space-y-2.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="inline-flex items-center gap-1 px-2 h-6 rounded-md bg-white border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} text-[10px] font-semibold {{ $teksUtama }}">
                                    <i data-lucide="users" class="w-3 h-3 text-slate-400"></i>
                                    {{ $detailBroadcast->total_target }} target
                                </span>
                                <span class="inline-flex items-center gap-1 px-2 h-6 rounded-md bg-white border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} text-[10px] font-semibold text-emerald-600">
                                    <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                                    {{ $detailBroadcast->total_berhasil }} terkirim
                                </span>
                                <span class="inline-flex items-center gap-1 px-2 h-6 rounded-md bg-white border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} text-[10px] font-semibold {{ $detailBroadcast->total_gagal > 0 ? 'text-rose-600' : 'text-slate-500' }}">
                                    <i data-lucide="x-circle" class="w-3 h-3"></i>
                                    {{ $detailBroadcast->total_gagal }} gagal
                                </span>
                            </div>

                            <div class="space-y-1">
                                <p class="text-[9.5px] font-semibold uppercase tracking-wide {{ $teksMuted }}">Pesan</p>
                                <div class="rounded-lg bg-white border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} p-2.5 text-[11.5px] leading-relaxed text-slate-700 whitespace-pre-line max-h-40 overflow-y-auto">{{ $detailBroadcast->pesan }}</div>
                            </div>

                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[9.5px] font-semibold uppercase tracking-wide {{ $teksMuted }}">Penerima</p>
                                    <span class="text-[10px] {{ $teksMuted }}">{{ $detailBroadcast->penerima->count() }} penerima</span>
                                </div>
                                <div class="divide-y {{ $pembatas }} rounded-lg bg-white border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} max-h-64 overflow-y-auto">
                                    @foreach ($detailBroadcast->penerima as $p)
                                        <div class="px-2.5 py-2 flex items-center gap-2">
                                            <i data-lucide="{{ $p->status === 'terkirim' ? 'check-circle-2' : ($p->status === 'gagal' ? 'x-circle' : 'clock') }}" class="w-3.5 h-3.5 shrink-0 {{ $p->status === 'terkirim' ? 'text-emerald-500' : ($p->status === 'gagal' ? 'text-rose-500' : 'text-slate-400') }}"></i>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-[11.5px] font-semibold {{ $teksUtama }} truncate">{{ $p->nama ?: $p->tujuan }}</p>
                                                @if ($p->pesan_error)
                                                    <p class="text-[10px] text-rose-500 truncate">{{ $p->pesan_error }}</p>
                                                @endif
                                            </div>
                                            <span class="inline-flex items-center gap-1 text-[9px] font-semibold uppercase tracking-wide {{ $p->tipe === 'grup' ? 'text-sky-600' : 'text-emerald-600' }}"><span class="w-1 h-1 rounded-full bg-current"></span>{{ $p->tipe }}</span>
                                            <span class="text-[10px] {{ $teksMuted }} font-mono truncate max-w-[40%] hidden sm:block">{{ $p->tujuan }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @if ($detailBroadcast->total_gagal > 0)
                                <div class="flex justify-end">
                                    <button type="button" wire:click="kirimUlang('{{ $detailBroadcast->id }}')" class="{{ $btnPrimary }}" wire:loading.attr="disabled" wire:target="kirimUlang">
                                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5" wire:loading.class="animate-spin" wire:target="kirimUlang"></i>
                                        <span>Kirim Ulang yang Gagal</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="{{ $panel }} px-4 py-12 text-center">
                    <div class="w-12 h-12 rounded-full {{ $hp ? 'bg-gray-50 border border-gray-200 text-gray-400' : 'bg-slate-50 border border-slate-200 text-slate-400' }} flex items-center justify-center mx-auto">
                        <i data-lucide="history" class="w-5 h-5"></i>
                    </div>
                    <h3 class="mt-3 text-[13px] font-bold {{ $teksUtama }}">Belum ada riwayat broadcast</h3>
                    <p class="mt-1 text-[11.5px] {{ $teksMuted }} max-w-sm mx-auto">Broadcast manual maupun otomatis akan tercatat di sini beserta status tiap penerima.</p>
                    <div class="mt-4">
                        <button type="button" wire:click="setTab('kirim')" class="{{ $btnPrimary }}">
                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            <span>Kirim Broadcast Pertama</span>
                        </button>
                    </div>
                </div>
            @endforelse
        </div>
    @endif

    {{-- ================= TAB PENGATURAN ================= --}}
    @if ($tab === 'pengaturan')
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-3 items-start">
            <div class="lg:col-span-3 {{ $panel }} overflow-hidden">
                <div class="px-4 py-3 border-b {{ $pembatas }}">
                    <p class="text-[13px] font-bold {{ $teksUtama }}">Otomatisasi & Template</p>
                    <p class="text-[11px] {{ $teksMuted }}">Atur pengiriman otomatis dan format pesan yang dipakai untuk semua siaran.</p>
                </div>

                <div class="p-4 space-y-4">
                    <div class="flex items-start justify-between gap-3 pb-3 border-b {{ $pembatas }}">
                        <div class="min-w-0">
                            <p class="text-[12.5px] font-bold {{ $teksUtama }}">Broadcast otomatis saat artikel terbit</p>
                            <p class="text-[11px] {{ $teksMuted }} mt-0.5 leading-relaxed">Kirim pesan otomatis ke semua target aktif ketika status artikel berubah menjadi terbit (published).</p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0 mt-0.5">
                            <input type="checkbox" wire:model.live="otomatis" class="sr-only peer">
                            <div class="w-10 h-5 rounded-full bg-slate-200 {{ $hp ? 'peer-checked:bg-hpanel-purple' : 'peer-checked:bg-[#0049B8]' }} transition-colors"></div>
                            <div class="absolute left-0.5 top-0.5 w-4 h-4 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></div>
                        </label>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="{{ $label }}">Template Pesan</label>
                            <button type="button" wire:click="pakaiTemplateBawaan" class="text-[10.5px] font-semibold {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }} hover:underline cursor-pointer">Pakai template bawaan</button>
                        </div>
                        <textarea wire:model.live.debounce.500ms="template" rows="9" class="{{ $input }} !h-auto py-2 font-mono text-[11.5px] leading-relaxed"></textarea>
                        @error('template') <p class="mt-1 text-[10.5px] font-semibold text-rose-600">{{ $message }}</p> @enderror
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach ([
                                '{judul}' => 'Judul artikel',
                                '{ringkasan}' => 'Ringkasan artikel',
                                '{kategori}' => 'Nama kategori',
                                '{penulis}' => 'Nama penulis',
                                '{tanggal}' => 'Tanggal publikasi',
                                '{url}' => 'Tautan artikel',
                                '{situs}' => 'Nama situs',
                            ] as $ph => $ket)
                                <span title="{{ $ket }}" class="inline-flex px-1.5 py-0.5 rounded-md bg-white border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }} text-[9.5px] font-semibold text-slate-500 font-mono cursor-help">{{ $ph }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="px-4 py-3 border-t {{ $pembatas }} flex items-center justify-between gap-2">
                    <p class="text-[10.5px] {{ $teksMuted }}">Perubahan berlaku untuk siaran berikutnya.</p>
                    <button type="button" wire:click="simpanPengaturan" class="{{ $btnPrimary }}" wire:loading.attr="disabled" wire:target="simpanPengaturan">
                        <i data-lucide="save" class="w-3.5 h-3.5" wire:loading.class="animate-pulse" wire:target="simpanPengaturan"></i>
                        <span>Simpan Pengaturan</span>
                    </button>
                </div>
            </div>

            <div class="lg:col-span-2 space-y-3">
                <div class="{{ $panel }} overflow-hidden">
                    <div class="px-4 py-3 border-b {{ $pembatas }} flex items-center gap-2">
                        <i data-lucide="eye" class="w-3.5 h-3.5 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}"></i>
                        <p class="text-[12.5px] font-bold {{ $teksUtama }}">Contoh Hasil Template</p>
                    </div>
                    <div class="p-3">
                        <div class="rounded-lg overflow-hidden border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }}">
                            <div class="px-3 py-2 bg-[#075E54] text-white flex items-center gap-2">
                                <i data-lucide="users-round" class="w-3.5 h-3.5"></i>
                                <span class="text-[11.5px] font-semibold truncate">Broadcast Siaran</span>
                            </div>
                            <div class="bg-[#ECE5DD] p-3 min-h-44">
                                @if ($contohPesan)
                                    <div class="bg-white rounded-lg rounded-tl-none p-2.5 shadow-sm text-[12px] leading-relaxed text-slate-800 whitespace-pre-line break-words">{{ $contohPesan }}</div>
                                @else
                                    <div class="h-28 flex items-center justify-center text-center px-4">
                                        <p class="text-[11px] text-slate-500">Belum ada artikel terbit sebagai contoh.</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 pt-2.5 border-t {{ $pembatas }} space-y-1.5">
                            <div class="flex items-start gap-2">
                                <i data-lucide="file-check-2" class="w-3.5 h-3.5 mt-0.5 shrink-0 text-slate-400"></i>
                                <p class="text-[10.5px] {{ $teksMuted }} leading-relaxed">Dikirim hanya saat artikel berubah menjadi terbit dari editor berita: simpan, ubah status, atau toggle publikasi.</p>
                            </div>
                            <div class="flex items-start gap-2">
                                <i data-lucide="database-backup" class="w-3.5 h-3.5 mt-0.5 shrink-0 text-slate-400"></i>
                                <p class="text-[10.5px] {{ $teksMuted }} leading-relaxed">Impor Excel massal tidak memicu broadcast otomatis untuk mencegah pengiriman beruntun.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>