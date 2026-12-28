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
    $teks = $hp
        ? 'w-full px-2.5 py-2 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium leading-relaxed focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10'
        : 'w-full px-2.5 py-2 bg-white border border-slate-200 text-slate-800 rounded-lg text-[11.5px] font-medium leading-relaxed focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]';
    $rupiah = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
@endphp

<div class="space-y-4">

    @if(session()->has('marketing_ok'))
        <div class="flex items-start gap-2 rounded-lg border border-emerald-200/80 bg-emerald-50 px-3 py-2 text-[11.5px] font-medium text-emerald-800">
            <i data-lucide="check-circle-2" class="mt-0.5 h-3.5 w-3.5 shrink-0"></i>
            <span class="min-w-0 break-words">{{ session('marketing_ok') }}</span>
        </div>
    @endif

    <div class="{{ $panel }} flex flex-wrap items-center justify-between gap-2 p-3 sm:p-3.5">
        <div class="min-w-0">
            <h3 class="text-[13px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Paket publikasi</h3>
            <p class="{{ $muted }}">Paket dibekukan ke dalam snapshot kampanye saat diaktifkan; perubahan setelah itu hanya berlaku lewat duplikasi kampanye.</p>
        </div>
        <button type="button" wire:click="edit(null)" class="{{ $btnPrimary }}">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i><span>Tambah paket</span>
        </button>
    </div>

    @if($editing)
        <form wire:submit="simpan" class="{{ $panel }} space-y-3 p-3 sm:p-3.5">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-[13px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $editId ? 'Sunting paket' : 'Paket baru' }}</h3>
                <button type="button" wire:click="$set('editing',false)" class="{{ $iconBtn }}" title="Tutup form"><i data-lucide="x" class="h-3.5 w-3.5"></i></button>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="pk-nama" class="{{ $label }} mb-1 block">Nama paket *</label>
                    <input type="text" id="pk-nama" wire:model="form.nama" class="{{ $input }}">
                    @error('form.nama')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="pk-jenis" class="{{ $label }} mb-1 block">Jenis *</label>
                    <select id="pk-jenis" wire:model.live="form.jenis" class="{{ $input }}">
                        <option value="gratis">Gratis</option>
                        <option value="berbayar">Berbayar</option>
                    </select>
                    @error('form.jenis')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="pk-harga" class="{{ $label }} mb-1 block">Harga (rupiah)</label>
                    <input type="number" min="0" step="10000" id="pk-harga" wire:model="form.harga" class="{{ $input }} tabular-nums" @disabled(($form['jenis'] ?? '') === 'gratis')>
                    @error('form.harga')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    @if(($form['jenis'] ?? '') === 'gratis')<p class="{{ $muted }} mt-1">Paket gratis selalu tersimpan dengan harga 0.</p>@endif
                </div>
                <div>
                    <label for="pk-estimasi" class="{{ $label }} mb-1 block">Estimasi waktu *</label>
                    <input type="text" id="pk-estimasi" wire:model="form.estimasi" class="{{ $input }}" placeholder="mis. 2–3 hari kerja">
                    @error('form.estimasi')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="pk-status" class="{{ $label }} mb-1 block">Status</label>
                    <select id="pk-status" wire:model="form.status" class="{{ $input }}">
                        <option value="aktif">Aktif</option>
                        <option value="arsip">Arsip</option>
                    </select>
                    @error('form.status')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                @foreach(['deskripsi'=>'Deskripsi paket *','manfaat'=>'Manfaat yang dibaca peserta (placeholder {manfaat_paket}) *','persyaratan'=>'Persyaratan *','ketentuan'=>'Ketentuan &amp; syarat berhenti *'] as $kunci => $judul)
                    <div>
                        <label for="pk-{{ $kunci }}" class="{{ $label }} mb-1 block">{!! $judul !!}</label>
                        <textarea id="pk-{{ $kunci }}" rows="3" wire:model="form.{{ $kunci }}" class="{{ $teks }}"></textarea>
                        @error('form.{{ $kunci }}')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>

            <div class="{{ $softBox }} space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="{{ $label }}">Contoh artikel terbit (maksimal 3)</p>
                    <div class="relative min-w-0 flex-1 sm:max-w-[260px]">
                        <i data-lucide="search" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                        <label for="pk-cari-berita" class="sr-only">Cari artikel</label>
                        <input type="search" id="pk-cari-berita" wire:model.live.debounce.300ms="cariBerita" class="{{ $input }} pl-8" placeholder="judul artikel">
                    </div>
                </div>
                <div class="max-h-[220px] space-y-1 overflow-y-auto overscroll-contain pr-0.5">
                    @forelse($articles as $artikel)
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border bg-white px-2 py-1.5 {{ $divider }}">
                            <input type="checkbox" wire:model.live="form.contoh_berita" value="{{ $artikel->id }}" class="mt-0.5 {{ $cek }}" @checked(in_array($artikel->id, $form['contoh_berita'] ?? [], true))>
                            <span class="min-w-0">
                                <span class="block truncate text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $artikel->judul }}</span>
                                <span class="{{ $muted }}">{{ \Illuminate\Support\Str::limit(strip_tags((string) $artikel->ringkasan), 90) }}</span>
                            </span>
                        </label>
                    @empty
                        <p class="{{ $muted }} py-2">Belum ada artikel terbit yang cocok dengan pencarian.</p>
                    @endforelse
                </div>
                <p class="{{ $muted }}">Terpilih: {{ count($form['contoh_berita'] ?? []) }}/3 — hanya artikel berstatus terbit yang boleh dipakai.</p>
                @error('form.contoh_berita')<p class="text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                @error('form.contoh_berita.0')<p class="text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>

            @error('marketing')<p class="text-[11px] font-medium text-rose-700">{{ $message }}</p>@enderror

            <div class="flex flex-wrap items-center gap-2 border-t pt-3 {{ $divider }}">
                <button type="submit" class="{{ $btnPrimary }}" wire:loading.attr="disabled">
                    <i data-lucide="save" class="h-3.5 w-3.5"></i><span>Simpan paket</span>
                </button>
                <button type="button" wire:click="$set('editing',false)" class="{{ $btnSecondary }}">Batal</button>
            </div>
        </form>
    @endif

    <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2 xl:grid-cols-3">
        @forelse($pakets as $paket)
            <div class="{{ $panel }} flex flex-col gap-2 p-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-[12.5px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $paket->nama }}</p>
                        <p class="{{ $muted }}">{{ $paket->jenis === 'gratis' ? 'Gratis' : $rupiah($paket->harga) }} · {{ $paket->estimasi }}</p>
                    </div>
                    <span class="shrink-0 rounded-md border px-1.5 py-0.5 text-[9.5px] font-bold uppercase tracking-wider {{ $paket->status === 'aktif' ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-slate-100 text-slate-600 border-slate-200' }}">{{ $paket->status === 'aktif' ? 'Aktif' : 'Arsip' }}</span>
                </div>
                <p class="line-clamp-2 text-[11px] leading-relaxed {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ $paket->deskripsi }}</p>
                <div class="flex flex-wrap items-center gap-1">
                    <span class="{{ $chipNetral }}">{{ $paket->kampanye_count }} kampanye</span>
                    <span class="{{ $chipNetral }}">{{ count($paket->contoh_berita ?: []) }} contoh</span>
                </div>
                <div class="mt-auto flex items-center gap-1.5 border-t pt-2 {{ $divider }}">
                    <button type="button" wire:click="edit('{{ $paket->id }}')" class="{{ $iconBtn }}" title="Sunting paket"><i data-lucide="pencil" class="h-3.5 w-3.5"></i></button>
                    <button type="button" wire:click="ubahStatus('{{ $paket->id }}')" class="{{ $iconBtn }}" title="{{ $paket->status === 'aktif' ? 'Arsipkan paket' : 'Aktifkan paket' }}">
                        <i data-lucide="{{ $paket->status === 'aktif' ? 'archive' : 'package-check' }}" class="h-3.5 w-3.5"></i>
                    </button>
                    @if($paket->kampanye_count === 0)
                        <button type="button" wire:click="hapus('{{ $paket->id }}')" wire:confirm="Hapus paket {{ $paket->nama }}? Tindakan ini tidak dapat dibatalkan." class="{{ $iconBtn }} ml-auto" title="Hapus paket">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="{{ $panel }} p-6 text-center text-[11.5px] {{ $muted }} md:col-span-2 xl:col-span-3">
                Belum ada paket. Tambahkan paket gratis atau berbayar sebelum membuat kampanye.
            </div>
        @endforelse
    </div>
</div>
