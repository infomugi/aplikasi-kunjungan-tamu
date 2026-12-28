@php
    $hp = \App\Support\TemaPanel::hostinger();
    $panel = $hp ? 'bg-white border border-gray-200/90 rounded-xl' : 'bg-white border border-slate-200/80 rounded-xl';
    $label = $hp ? 'text-[10.5px] font-medium uppercase tracking-wide text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400';
    $muted = $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10.5px] font-medium text-slate-400';
    $softBox = $hp ? 'rounded-lg border border-gray-200/90 bg-gray-50/60 p-2' : 'rounded-lg border border-slate-200/80 bg-slate-50/70 p-2';
    $divider = $hp ? 'border-gray-100' : 'border-slate-100';
    $input = $hp
        ? 'w-full h-8 px-2.5 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium placeholder:text-gray-400 focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10'
        : 'w-full h-8 px-2.5 bg-white border border-slate-200 text-slate-800 rounded-lg text-[11.5px] font-medium placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]';
    $btnSecondary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-white border border-gray-200/90 text-hpanel-purple text-[12px] font-semibold hover:bg-gray-50 transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none'
        : 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-white border border-slate-200 text-[#0049B8] text-[11px] font-bold hover:bg-slate-50 transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none';
    $btnPrimary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-hpanel-purple text-white text-[12px] font-semibold hover:bg-hpanel-purpleHover transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none'
        : 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-[#0049B8] text-white text-[11px] font-bold hover:bg-[#003580] transition-colors cursor-pointer disabled:opacity-50 disabled:pointer-events-none';
    $chipNetral = $hp
        ? 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-medium bg-gray-100 text-gray-600'
        : 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9.5px] font-bold uppercase tracking-wider bg-slate-100 text-slate-500';
    $iconBtn = $hp
        ? 'w-7 h-7 inline-flex items-center justify-center rounded-md border border-gray-200 bg-white text-gray-400 hover:text-hpanel-purple hover:border-hpanel-purple/40 hover:bg-gray-50 transition-colors cursor-pointer disabled:opacity-40'
        : 'w-7 h-7 inline-flex items-center justify-center rounded-md border border-slate-200 bg-white text-slate-400 hover:text-[#0049B8] hover:border-[#0049B8]/30 hover:bg-slate-50 transition-colors cursor-pointer disabled:opacity-40';
    $cek = 'h-4 w-4 rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]/20';

    $judul = [
        'nama' => 'Nama', 'jabatan' => 'Jabatan', 'instansi' => 'Instansi', 'nomor_whatsapp' => 'Nomor WhatsApp',
        'sapaan' => 'Sapaan', 'wilayah' => 'Wilayah', 'tag' => 'Tag', 'sumber' => 'Sumber', 'catatan' => 'Catatan',
    ];
    $wajib = ['nama', 'jabatan', 'instansi', 'nomor_whatsapp'];
    $chipStatus = [
        'aktif' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'arsip' => 'bg-slate-100 text-slate-600 border-slate-200',
        'jangan_hubungi' => 'bg-rose-50 text-rose-700 border-rose-200/80',
    ];
    $chipKelayakan = [
        'layak' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'belum_ditinjau' => 'bg-amber-50 text-amber-700 border-amber-200/80',
        'tidak_layak' => 'bg-slate-100 text-slate-600 border-slate-200',
    ];
    $waktuWib = fn ($w) => $w ? \Carbon\Carbon::parse($w)->timezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') . ' WIB' : '—';
@endphp

<div class="space-y-4">

    {{-- Umpan balik aksi komponen ini (flash Livewire hanya morph subtree kontak). --}}
    @if(session()->has('marketing_ok'))
        <div class="flex items-start gap-2 rounded-lg border border-emerald-200/80 bg-emerald-50 px-3 py-2 text-[11.5px] font-medium text-emerald-800">
            <i data-lucide="check-circle-2" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
            <span class="min-w-0 break-words">{{ session('marketing_ok') }}</span>
        </div>
    @endif

    @error('marketing')
        <div class="flex items-start gap-2 rounded-lg border border-rose-200/80 bg-rose-50 px-3 py-2 text-[11.5px] font-medium text-rose-800">
            <i data-lucide="alert-triangle" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
            <span class="min-w-0 break-words">{{ $message }}</span>
        </div>
    @enderror

    {{-- ================= FILTER & AKSI MASSAL ================= --}}
    <div class="{{ $panel }} space-y-2.5 p-3 sm:p-3.5" wire:ignore.self>
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-5">
            <div class="sm:col-span-2 xl:col-span-2">
                <label for="mk-cari" class="{{ $label }} mb-1 block">Cari</label>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                    <input type="search" id="mk-cari" wire:model.live.debounce.300ms="cari" class="{{ $input }} pl-8" placeholder="nama / jabatan / instansi / nomor">
                </div>
            </div>
            <div>
                <label for="mk-status" class="{{ $label }} mb-1 block">Status</label>
                <select id="mk-status" wire:model.live="status" class="{{ $input }}">
                    <option value="">Semua</option>
                    <option value="aktif">Aktif</option>
                    <option value="arsip">Arsip</option>
                    <option value="jangan_hubungi">Jangan hubungi</option>
                </select>
            </div>
            <div>
                <label for="mk-wilayah" class="{{ $label }} mb-1 block">Wilayah</label>
                <input type="text" id="mk-wilayah" wire:model.live.debounce.300ms="wilayah" class="{{ $input }}" placeholder="mis. Kota Bandung">
            </div>
            <div>
                <label for="mk-tag" class="{{ $label }} mb-1 block">Tag</label>
                <input type="text" id="mk-tag" wire:model.live.debounce.300ms="tag" class="{{ $input }}" placeholder="mis. Kesehatan">
            </div>
        </div>

        @if($cari !== '' || $status !== '' || $wilayah !== '' || $tag !== '')
            <button type="button" wire:click="bersihkanFilter" class="{{ $btnSecondary }} !h-7 !px-2.5 text-[11px]">
                <i data-lucide="x" class="h-3.5 w-3.5"></i><span>Bersihkan filter</span>
            </button>
        @endif

        <div class="flex flex-wrap items-center gap-2 border-t pt-2.5 {{ $divider }}">
            <button type="button" wire:click="edit(null)" class="{{ $btnPrimary }}">
                <i data-lucide="user-plus" class="h-3.5 w-3.5"></i><span>Tambah kontak</span>
            </button>
            <button type="button" wire:click="pilihSemua" class="{{ $btnSecondary }}">
                <i data-lucide="list-checks" class="h-3.5 w-3.5"></i><span>Pilih semua hasil filter</span>
            </button>
            @if($selected !== [])
                <button type="button" wire:click="tinjau" wire:confirm="Tandai {{ count($selected) }} kontak terpilih sebagai layak kirim?" class="{{ $btnSecondary }}">
                    <i data-lucide="badge-check" class="h-3.5 w-3.5"></i><span>Tandai layak ({{ count($selected) }})</span>
                </button>
                <button type="button" wire:click="$set('selected',[])" class="{{ $muted }} text-[11px] font-semibold underline">Kosongkan pilihan</button>
            @endif
            <span class="{{ $chipNetral }} ml-auto">
                <i data-lucide="users" class="h-3 w-3"></i>
                <span>{{ number_format($contacts->total()) }} kontak</span>
            </span>
        </div>
        @error('selected')<p class="text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
    </div>

    {{-- ================= FORM KONTAK (INLINE) ================= --}}
    @if($editing)
        <form wire:submit="simpan" class="{{ $panel }} space-y-3 p-3 sm:p-3.5">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-[13px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $editId ? 'Sunting kontak' : 'Kontak baru' }}</h3>
                <button type="button" wire:click="$set('editing',false)" class="{{ $iconBtn ?? $btnSecondary }} !h-7 !px-2.5">
                    <i data-lucide="x" class="h-3.5 w-3.5"></i><span>Tutup</span>
                </button>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach(['nama'=>'Nama','jabatan'=>'Jabatan','instansi'=>'Instansi'] as $kunci => $nama)
                    <div>
                        <label for="mk-{{ $kunci }}" class="{{ $label }} mb-1 block">{{ $nama }} *</label>
                        <input type="text" id="mk-{{ $kunci }}" wire:model="form.{{ $kunci }}" class="{{ $input }}">
                        @error('form.{{ $kunci }}')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <div>
                    <label for="mk-nomor" class="{{ $label }} mb-1 block">Nomor WhatsApp *</label>
                    <input type="text" id="mk-nomor" wire:model="form.nomor_whatsapp" class="{{ $input }} font-mono" placeholder="08xx… / +62…">
                    @error('form.nomor_whatsapp')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="mk-sapaan" class="{{ $label }} mb-1 block">Sapaan</label>
                    <select id="mk-sapaan" wire:model="form.sapaan" class="{{ $input }}">
                        <option value="">Bapak/Ibu (otomatis)</option>
                        <option value="Bapak">Bapak</option>
                        <option value="Ibu">Ibu</option>
                        <option value="Saudara">Saudara</option>
                    </select>
                    @error('form.sapaan')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="mk-wil" class="{{ $label }} mb-1 block">Wilayah</label>
                    <input type="text" id="mk-wil" wire:model="form.wilayah" class="{{ $input }}">
                    @error('form.wilayah')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="mk-tag-form" class="{{ $label }} mb-1 block">Tag (pisahkan dengan koma)</label>
                    <input type="text" id="mk-tag-form" wire:model="form.tag" class="{{ $input }}" placeholder="Kesehatan, Bandung">
                    @error('form.tag')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="mk-sumber" class="{{ $label }} mb-1 block">Sumber *</label>
                    <input type="text" id="mk-sumber" wire:model="form.sumber" class="{{ $input }}" placeholder="mis. Brosur Dinas 2026">
                    @error('form.sumber')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="mk-status-form" class="{{ $label }} mb-1 block">Status</label>
                    <select id="mk-status-form" wire:model="form.status" class="{{ $input }}">
                        <option value="aktif">Aktif</option>
                        <option value="arsip">Arsip</option>
                        <option value="jangan_hubungi">Jangan hubungi</option>
                    </select>
                    @error('form.status')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="mk-kelayakan" class="{{ $label }} mb-1 block">Kelayakan</label>
                    <select id="mk-kelayakan" wire:model="form.kelayakan" class="{{ $input }}">
                        <option value="belum_ditinjau">Belum ditinjau</option>
                        <option value="layak">Layak</option>
                    </select>
                    @error('form.kelayakan')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2 xl:col-span-3">
                    <label for="mk-catatan" class="{{ $label }} mb-1 block">Catatan internal</label>
                    <textarea id="mk-catatan" rows="3" wire:model="form.catatan" class="{{ $input }} h-auto py-2 leading-relaxed"></textarea>
                    @error('form.catatan')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="{{ $muted }}">Kontak berstatus “jangan hubungi” tetap terkunci pada status tersebut meski diedit atau diimpor ulang; pencabutan hanya lewat riwayat kontak.</p>
            <div class="flex flex-wrap items-center gap-2 border-t pt-3 {{ $divider }}">
                <button type="submit" class="{{ $btnPrimary }}" wire:loading.attr="disabled">
                    <i data-lucide="save" class="h-3.5 w-3.5"></i><span>Simpan kontak</span>
                </button>
                <button type="button" wire:click="$set('editing',false)" class="{{ $btnSecondary }}">Batal</button>
            </div>
        </form>
    @endif

    {{-- ================= DAFTAR KONTAK ================= --}}
    <div class="{{ $panel }} overflow-hidden">
        @if($contacts->isEmpty())
            <p class="px-3.5 py-8 text-center text-[11.5px] {{ $muted }}">Belum ada kontak yang cocok. Tambahkan manual atau gunakan impor CSV/XLSX.</p>
        @else
            <ul class="divide-y {{ $divider }}">
                @foreach($contacts as $c)
                    <li class="flex flex-wrap items-start gap-2 px-3 py-2.5">
                        <input type="checkbox" wire:model.live="selected" value="{{ $c->id }}" aria-label="Pilih {{ $c->nama }}" class="mt-1 {{ $cek }}">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[12.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">
                                {{ $c->nama }}
                                <span class="{{ $muted }} font-medium">· {{ $c->jabatan }}</span>
                            </p>
                            <p class="truncate {{ $muted }}">{{ $c->instansi }} · <span class="font-mono">{{ $c->nomor_whatsapp }}</span></p>
                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[9.5px] font-bold uppercase tracking-wider {{ $chipStatus[$c->status] ?? $chipNetral }}">{{ \Illuminate\Support\Str::headline((string) $c->status) }}</span>
                                <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[9.5px] font-bold uppercase tracking-wider {{ $chipKelayakan[$c->kelayakan] ?? $chipNetral }}">{{ \Illuminate\Support\Str::headline((string) $c->kelayakan) }}</span>
                                @foreach(array_slice($c->tag ?: [], 0, 4) as $tagKontak)
                                    <button type="button" wire:click="$set('tag','{{ $tagKontak }}')" class="{{ $chipNetral }} cursor-pointer hover:underline">{{ $tagKontak }}</button>
                                @endforeach
                                @if($c->wilayah)<span class="{{ $chipNetral }}">{{ $c->wilayah }}</span>@endif
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button type="button" wire:click="edit('{{ $c->id }}')" class="{{ $iconBtn }}" title="Sunting kontak"><i data-lucide="pencil" class="h-3.5 w-3.5"></i></button>
                            <button type="button" wire:click="riwayat('{{ $c->id }}')" class="{{ $iconBtn }}" title="Riwayat aktivitas"><i data-lucide="history" class="h-3.5 w-3.5"></i></button>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if($contacts->hasPages())
                <div class="border-t px-3 py-2.5 {{ $divider }}">{{ $contacts->links() }}</div>
            @endif
        @endif
    </div>

    {{-- ================= RIWAYAT KONTAK ================= --}}
    @if($riwayat)
        <div class="{{ $panel }} overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5 py-2.5 {{ $divider }}">
                <div class="min-w-0">
                    <p class="text-[12px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Riwayat · {{ $riwayat->nama }}</p>
                    <p class="{{ $muted }}">{{ $riwayat->instansi }} · dihentikan {{ $waktuWib($riwayat->dihentikan_pada) }} · penawaran terakhir {{ $waktuWib($riwayat->terakhir_penawaran_pada) }}</p>
                </div>
                <button type="button" wire:click="$set('riwayatId',null)" class="{{ $iconBtn }}" title="Tutup riwayat"><i data-lucide="x" class="h-3.5 w-3.5"></i></button>
            </div>

            @if($riwayat->status === 'jangan_hubungi')
                <div class="border-b px-3.5 py-3 {{ $divider }}">
                    <p class="{{ $label }} mb-1.5">Cabut penghentian</p>
                    <p class="{{ $muted }} mb-2">Alasan: {{ $riwayat->alasan_penghentian ?: '—' }}. Pencabutan membuat riwayat audit dan mengembalikan percakapan ke daftar “Perlu admin”.</p>
                    <div class="flex flex-wrap items-start gap-2">
                        <div class="min-w-0 flex-1">
                            <label for="mk-alasan-cabut" class="sr-only">Alasan pencabutan</label>
                            <input type="text" id="mk-alasan-cabut" wire:model="alasanCabut" class="{{ $input }}" placeholder="Alasan pencabutan (wajib)">
                            @error('alasanCabut')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <button type="button" wire:click="cabut" class="{{ $btnSecondary }}">
                            <i data-lucide="shield-check" class="h-3.5 w-3.5"></i><span>Cabut penghentian</span>
                        </button>
                    </div>
                </div>
            @endif

            @if($history->isEmpty())
                <p class="px-3.5 py-6 text-center text-[11.5px] {{ $muted }}">Belum ada aktivitas tercatat untuk kontak ini.</p>
            @else
                <ul class="divide-y {{ $divider }}">
                    @foreach($history as $a)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2">
                            <div class="min-w-0">
                                <p class="text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ \Illuminate\Support\Str::headline((string) $a->jenis) }}</p>
                                <p class="{{ $muted }} truncate">{{ $a->data ? implode(' · ', array_map(fn ($k, $v) => $k.'='.(is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'ya' : 'tidak') : (string) $v)), array_keys((array) $a->data), (array) $a->data)) : '—' }}</p>
                            </div>
                            <span class="{{ $muted }} shrink-0 tabular-nums">{{ $waktuWib($a->dibuat_pada) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    {{-- ================= IMPOR ================= --}}
    <div class="{{ $panel }} space-y-3 p-3 sm:p-3.5" x-data="{ buka: {{ $rawToken || $previewToken || $resultToken ? 'true' : 'false' }} }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <h3 class="text-[13px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Impor kontak</h3>
                <p class="{{ $muted }}">CSV atau XLSX, satu sheet, maksimal 5.000 baris dan 50 kolom. Semua baris diperiksa sebelum disimpan.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.laporan.marketing.unduh', 'template') }}" class="{{ $btnSecondary }}">
                    <i data-lucide="file-down" class="h-3.5 w-3.5"></i><span>Unduh template</span>
                </a>
                <button type="button" @click="buka = !buka" class="{{ $btnSecondary }}" :aria-expanded="buka.toString()" aria-controls="mk-impor">
                    <span x-text="buka ? 'Tutup' : 'Buka'">Buka</span>
                    <i data-lucide="chevron-down" class="h-3 transition-transform duration-200" :class="buka && 'rotate-180'"></i>
                </button>
            </div>
        </div>

        <div id="mk-impor" x-show="buka" x-cloak class="space-y-3">
            {{-- 1–2. unggah --}}
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                <div>
                    <label for="mk-file" class="{{ $label }} mb-1 block">1–2. Berkas CSV/XLSX</label>
                    <input type="file" id="mk-file" wire:model="file" accept=".csv,.txt,.xlsx" class="{{ $input }} h-auto py-1.5 file:mr-2 file:rounded-md file:border-0 file:bg-slate-100 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-slate-600">
                    @error('file')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    @if($file)<p wire:loading wire:target="file" class="{{ $muted }} mt-1">Mengunggah…</p>@endif
                </div>
                <button type="button" wire:click="unggah" wire:loading.attr="disabled" wire:target="file,unggah" class="{{ $btnPrimary }}">
                    <i data-lucide="upload" class="h-3.5 w-3.5" wire:loading.remove wire:target="unggah"></i>
                    <i data-lucide="loader-2" class="h-3.5 w-3.5 animate-spin" wire:loading wire:target="unggah"></i>
                    <span>Baca berkas</span>
                </button>
            </div>

            {{-- 3–5. petakan kolom + sumber + mode --}}
            @if($rawToken)
                <div class="{{ $softBox }} space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="{{ $label }}">3–5. Petakan kolom &amp; mode</p>
                        <span class="{{ $muted }}">{{ count($headers) }} kolom terbaca di baris pertama</span>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach(\App\Services\Marketing\ContactImportService::FIELDS as $field)
                            <div>
                                <label for="mk-map-{{ $field }}" class="{{ $label }} mb-1 block">{{ $judul[$field] }}{{ in_array($field, $wajib, true) ? ' *' : '' }}</label>
                                <select id="mk-map-{{ $field }}" wire:model.live="mapping.{{ $field }}" class="{{ $input }}">
                                    <option value="">— tidak dipakai —</option>
                                    @foreach($headers as $i => $head)
                                        <option value="{{ $i }}">{{ $i + 1 }}. {{ \Illuminate\Support\Str::limit((string) $head, 34) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        <div>
                            <label for="mk-sumber-impor" class="{{ $label }} mb-1 block">Sumber (bila kolom kosong)</label>
                            <input type="text" id="mk-sumber-impor" wire:model="sumberImpor" class="{{ $input }}" placeholder="mis. Import Dinkes">
                        </div>
                        <div>
                            <label for="mk-mode" class="{{ $label }} mb-1 block">Mode untuk nomor yang sudah ada</label>
                            <select id="mk-mode" wire:model.live="mode" class="{{ $input }}">
                                <option value="tambah">Lewati (jaga data lama)</option>
                                <option value="perbarui">Perbarui kolom yang terisi</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="pratinjau" wire:loading.attr="disabled" wire:target="pratinjau" class="{{ $btnPrimary }}">
                            <i data-lucide="scan-search" class="h-3.5 w-3.5"></i><span>Periksa baris</span>
                        </button>
                        <button type="button" wire:click="batal" class="{{ $btnSecondary }}">Batalkan impor</button>
                        @error('mode')<p class="text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endif

            {{-- 6. pratinjau --}}
            @if($preview)
                <div class="{{ $softBox }} space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="{{ $label }}">6. Pratinjau</p>
                        <span class="{{ $chipNetral }} bg-emerald-50 text-emerald-700">{{ count($preview['valid']) }} siap disimpan</span>
                        <span class="{{ $chipNetral }}">{{ number_format($preview['duplicates']) }} dilewati (duplikat)</span>
                        <span class="{{ $chipNetral }} {{ $preview['errors'] ? 'bg-rose-50 text-rose-700' : '' }}">{{ count($preview['errors']) }} baris bermasalah</span>
                        <span class="{{ $muted }}">mode {{ $preview['mode'] }}</span>
                    </div>
                    @foreach(array_slice($preview['valid'], 0, 5) as $satu)
                        <p class="truncate text-[11px] {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">
                            <span class="{{ $muted }} tabular-nums">baris {{ $satu['line'] }}</span>
                            · {{ $satu['data']['nama'] }} · {{ $satu['data']['nomor_whatsapp'] }} · {{ $satu['data']['instansi'] ?: '—' }}
                            @if($satu['id'])<span class="{{ $muted }}">(memperbarui)</span>@endif
                        </p>
                    @endforeach
                    @if(count($preview['valid']) > 5)<p class="{{ $muted }}">… {{ count($preview['valid']) - 5 }} baris siap lainnya tidak ditampilkan.</p>@endif
                    @foreach(array_slice($preview['errors'], 0, 8) as $galat)
                        <p class="truncate text-[11px] text-rose-700"><span class="tabular-nums">baris {{ $galat['baris'] }}</span> · {{ $galat['alasan'] }}</p>
                    @endforeach
                    @if(count($preview['errors']) > 8)<p class="{{ $muted }}">… {{ count($preview['errors']) - 8 }} galat lainnya.</p>@endif
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <button type="button" wire:click="impor" wire:loading.attr="disabled" wire:target="impor"
                                @disabled(count($preview['valid']) === 0)
                                class="{{ $btnPrimary }}">
                            <i data-lucide="database" class="h-3.5 w-3.5"></i><span>Simpan {{ count($preview['valid']) }} kontak</span>
                        </button>
                        <span class="{{ $muted }}">Baris galat tidak menghentikan simpan; status kontak yang sudah ada tidak diubah diam-diam.</span>
                    </div>
                </div>
            @endif

            {{-- 7. ringkasan --}}
            @if($hasil)
                <div class="{{ $softBox }} space-y-1.5">
                    <p class="{{ $label }}">7. Ringkasan impor</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="{{ $chipNetral }} bg-emerald-50 text-emerald-700">{{ number_format($hasil['saved']) }} tersimpan</span>
                        <span class="{{ $chipNetral }} {{ $hasil['errors'] ? 'bg-rose-50 text-rose-700' : '' }}">{{ count($hasil['errors']) }} gagal/dilewati</span>
                        @if($resultToken)
                            <a href="{{ route('admin.laporan.marketing.unduh', ['errors', 'token' => $resultToken]) }}" class="{{ $btnSecondary }} !h-7 !px-2.5">
                                <i data-lucide="download" class="h-3.5 w-3.5"></i><span>Unduh baris gagal</span>
                            </a>
                        @endif
                    </div>
                    @foreach(array_slice($hasil['errors'], 0, 8) as $galat)
                        <p class="truncate text-[11px] text-rose-700"><span class="tabular-nums">baris {{ $galat['baris'] }}</span> · {{ $galat['alasan'] }}</p>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
