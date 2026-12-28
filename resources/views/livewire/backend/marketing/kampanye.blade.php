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
    $teks = $hp
        ? 'w-full px-2.5 py-2 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium leading-relaxed focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10'
        : 'w-full px-2.5 py-2 bg-white border border-slate-200 text-slate-800 rounded-lg text-[11.5px] font-medium leading-relaxed focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8]';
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
    $waktuWib = fn ($w) => $w ? \Carbon\Carbon::parse($w)->timezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') . ' WIB' : '—';
    $rupiah = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $tahapUrut = ['baru', 'dihubungi', 'merespons', 'tertarik', 'sepakat', 'mengumpulkan_bahan', 'draf', 'terbit'];
@endphp

<div class="space-y-4">

    {{-- Umpan balik untuk daftar, wizard, maupun detail. --}}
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

    @if($menyusun)
        {{-- ================= WIZARD 4 TAHAP ================= --}}
        @php
            $tautan = [
                1 => ['label' => 'Identitas', 'icon' => 'clipboard-type'],
                2 => ['label' => 'Target', 'icon' => 'users'],
                3 => ['label' => 'Pesan', 'icon' => 'message-square-text'],
                4 => ['label' => 'Jadwal & konfirmasi', 'icon' => 'calendar-clock'],
            ];
        @endphp
        <div class="{{ $panel }} p-3 sm:p-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-[13px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $editId ? 'Sunting kampanye' : 'Kampanye baru' }}</h3>
                <button type="button" wire:click="tutup" class="{{ $btnSecondary }} !h-7 !px-2.5">
                    <i data-lucide="x" class="h-3.5 w-3.5"></i><span>Tutup</span>
                </button>
            </div>
            <ol class="mt-3 grid grid-cols-2 gap-1.5 sm:grid-cols-4">
                @foreach($tautan as $nomor => $satu)
                    <li>
                        <button type="button" wire:click="lompat({{ $nomor }})"
                                class="flex w-full items-center gap-1.5 rounded-lg border px-2 py-1.5 text-left transition-colors cursor-pointer
                                {{ $langkah === $nomor ? ($hp ? 'border-hpanel-purple bg-hpanel-purpleLight text-hpanel-purple' : 'border-[#0049B8]/30 bg-blue-50 text-[#0049B8]') : ($hp ? 'border-gray-200/90 text-gray-500 hover:bg-gray-50' : 'border-slate-200 text-slate-500 hover:bg-slate-50') }}">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-[10px] font-bold {{ $langkah > $nomor ? 'bg-emerald-50 text-emerald-700' : 'bg-white border border-inherit' }}">
                                @if($langkah > $nomor)<i data-lucide="check" class="h-3 w-3"></i>@else{{ $nomor }}@endif
                            </span>
                            <span class="min-w-0 truncate text-[11px] font-semibold">{{ $satu['label'] }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
        </div>

        @if($langkah === 1)
            <div class="{{ $panel }} space-y-3 p-3 sm:p-3.5">
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                    <div>
                        <label for="kp-nama" class="{{ $label }} mb-1 block">Nama kampanye *</label>
                        <input type="text" id="kp-nama" wire:model="form.nama" class="{{ $input }}" placeholder="mis. Publikasi Kesehatan Desa 2026">
                        @error('form.nama')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="kp-paket" class="{{ $label }} mb-1 block">Paket *</label>
                        <select id="kp-paket" wire:model.live="form.paket_id" class="{{ $input }}">
                            <option value="">— pilih paket —</option>
                            @foreach($pakets as $paket)
                                <option value="{{ $paket->id }}">{{ $paket->nama }} — {{ $paket->jenis === 'gratis' ? 'gratis' : $rupiah($paket->harga) }}</option>
                            @endforeach
                        </select>
                        @error('form.paket_id')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                        @if($pakets->isEmpty())<p class="mt-1 text-[10.5px] font-medium text-amber-700">Belum ada paket aktif; buat paket terlebih dahulu di tab Paket Publikasi.</p>@endif
                    </div>
                    <div class="lg:col-span-2">
                        <label for="kp-tujuan" class="{{ $label }} mb-1 block">Tujuan kampanye *</label>
                        <textarea id="kp-tujuan" rows="3" wire:model="form.tujuan" class="{{ $teks }}" placeholder="Apa yang ingin dicapai, misalnya 20 profil desa terbit dalam sebulan."></textarea>
                        @error('form.tujuan')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="kp-jadwal" class="{{ $label }} mb-1 block">Mulai kirim (opsional)</label>
                        <input type="datetime-local" id="kp-jadwal" wire:model="form.jadwal" class="{{ $input }}">
                        <p class="{{ $muted }} mt-1">Kosongkan untuk mengirim secepatnya pada jam kerja Asia/Jakarta.</p>
                        @error('form.jadwal')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex justify-end border-t pt-3 {{ $divider }}">
                    <button type="button" wire:click="lanjut" class="{{ $btnPrimary }}"><span>Lanjut</span><i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></button>
                </div>
            </div>

        @elseif($langkah === 2)
            <div class="{{ $panel }} space-y-3 p-3 sm:p-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-[12.5px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Sasaran penerima</h3>
                        <p class="{{ $muted }}">Kontak aktif, layak, tidak sedang didekati kampanye lain, dan di luar jeda antar kampanye.</p>
                    </div>
                    <div class="relative min-w-0 flex-1 sm:max-w-[260px]">
                        <i data-lucide="search" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                        <label for="kp-cari-kontak" class="sr-only">Cari kontak</label>
                        <input type="search" id="kp-cari-kontak" wire:model.live.debounce.300ms="cariKontak" class="{{ $input }} pl-8" placeholder="nama / instansi">
                    </div>
                </div>

                <div class="max-h-[340px] space-y-1 overflow-y-auto overscroll-contain pr-0.5">
                    @forelse($kontakLayak as $kontak)
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border bg-white px-2 py-1.5 {{ $divider }}">
                            <input type="checkbox" wire:model.live="form.kontak_ids" value="{{ $kontak->id }}" class="mt-0.5 {{ $cek }}">
                            <span class="min-w-0">
                                <span class="block truncate text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $kontak->nama }}</span>
                                <span class="{{ $muted }} block truncate">{{ $kontak->jabatan }} · {{ $kontak->instansi }} · <span class="font-mono">{{ $kontak->nomor_whatsapp }}</span></span>
                            </span>
                        </label>
                    @empty
                        <p class="{{ $muted }} py-3 text-center">Tidak ada kontak layak. Tinjau kontak di tab Kontak atau longgarkan jeda antar kampanye.</p>
                    @endforelse
                </div>

                @php $terpilih = count($form['kontak_ids'] ?? []); @endphp
                <div class="{{ $softBox }} flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $terpilih }} dipilih · {{ count($layak) }} layak dikirim</p>
                    <p class="{{ $muted }}">{{ count($alasan) }} kontak dikecualikan</p>
                </div>

                @if($alasan !== [])
                    <details class="{{ $softBox }}">
                        <summary class="cursor-pointer text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Lihat {{ count($alasan) }} kontak yang dikecualikan</summary>
                        <ul class="mt-1.5 space-y-1">
                            @foreach($alasan as $id => $info)
                                <li class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                                    <span class="min-w-0 truncate {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ $info['nama'] }} · {{ $info['instansi'] }}</span>
                                    <span class="shrink-0 rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">{{ $info['alasan'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
                @error('form.kontak_ids')<p class="text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror

                <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3 {{ $divider }}">
                    <button type="button" wire:click="kembali" class="{{ $btnSecondary }}"><i data-lucide="arrow-left" class="h-3.5 w-3.5"></i><span>Kembali</span></button>
                    <button type="button" wire:click="lanjut" class="{{ $btnPrimary }}"><span>Lanjut</span><i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></button>
                </div>
            </div>

        @elseif($langkah === 3)
            <div class="{{ $panel }} space-y-3 p-3 sm:p-3.5">
                <div>
                    <h3 class="text-[12.5px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Pesan penawaran &amp; pengingat</h3>
                    <p class="{{ $muted }}">Placeholder yang tersedia: {sapaan} {nama} {jabatan} {instansi} {nama_situs} {url_situs} {nama_paket} {harga_paket} {manfaat_paket} {contoh_artikel}.</p>
                </div>
                <div class="space-y-2.5">
                    @foreach(['penawaran'=>'Penawaran awal *','followup_1'=>'Pengingat 1 (opsional)','followup_2'=>'Pengingat 2 (opsional)'] as $kunci => $judul)
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="kp-{{ $kunci }}" class="{{ $label }} mb-1 block">{{ $judul }}</label>
                                @if($kunci === 'penawaran')
                                    <button type="button" wire:click="templateAi" wire:loading.attr="disabled" wire:target="templateAi" class="{{ $btnSecondary }} !h-7 !px-2.5">
                                        <i data-lucide="loader-2" class="h-3.5 w-3.5 animate-spin" wire:loading wire:target="templateAi"></i>
                                        <i data-lucide="sparkles" class="h-3.5 w-3.5" wire:loading.remove wire:target="templateAi"></i>
                                        <span>Susun dengan AI</span>
                                    </button>
                                @endif
                            </div>
                            <textarea id="kp-{{ $kunci }}" rows="{{ $kunci === 'penawaran' ? 6 : 4 }}" wire:model.blur="form.templates.{{ $kunci }}" class="{{ $teks }}"></textarea>
                            @error('form.templates.{{ $kunci }}')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>

                <div class="{{ $softBox }} space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="{{ $label }}">Pratinjau personal</p>
                        @if($pratinjauKontakList->count() > 1)
                            <div class="flex flex-wrap items-center gap-1">
                                @foreach($pratinjauKontakList as $kontak)
                                    <button type="button" wire:click="ubahPratinjau('{{ $kontak->id }}')"
                                            class="rounded-md border px-1.5 py-0.5 text-[10px] font-semibold cursor-pointer {{ $pratinjauKontak === $kontak->id ? 'border-[#0049B8] bg-blue-50 text-[#0049B8]' : ($hp ? 'border-gray-200 bg-white text-gray-500' : 'border-slate-200 bg-white text-slate-500') }}">
                                        {{ \Illuminate\Support\Str::limit($kontak->nama, 18) }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @if($pratinjau === [])
                        <p class="{{ $muted }}">Isi penawaran awal lalu lanjutkan tahap untuk melihat hasil personalisasi.</p>
                    @else
                        @foreach($pratinjau as $jenis => $isi)
                            <div>
                                <p class="{{ $label }} mb-1">{{ \Illuminate\Support\Str::headline((string) $jenis) }}</p>
                                <p class="whitespace-pre-line rounded-lg border bg-white p-2 text-[11.5px] leading-relaxed {{ $divider }} {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ $isi }}</p>
                            </div>
                        @endforeach
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3 {{ $divider }}">
                    <button type="button" wire:click="kembali" class="{{ $btnSecondary }}"><i data-lucide="arrow-left" class="h-3.5 w-3.5"></i><span>Kembali</span></button>
                    <button type="button" wire:click="lanjut" class="{{ $btnPrimary }}"><span>Lanjut</span><i data-lucide="arrow-right" class="h-3.5 w-3.5"></i></button>
                </div>
            </div>

        @else
            <div class="{{ $panel }} space-y-3 p-3 sm:p-3.5">
                <h3 class="text-[12.5px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Jadwal &amp; konfirmasi</h3>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div class="{{ $softBox }}">
                        <p class="{{ $label }}">Penerima layak</p>
                        <p class="mt-0.5 text-[15px] font-bold tabular-nums {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ count($layak) }}</p>
                    </div>
                    <div class="{{ $softBox }}">
                        <p class="{{ $label }}">Kuota tersisa hari ini</p>
                        <p class="mt-0.5 text-[15px] font-bold tabular-nums {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ number_format($estimasi['sisa']) }}</p>
                    </div>
                    <div class="{{ $softBox }}">
                        <p class="{{ $label }}">Perkiraan selesai</p>
                        <p class="mt-0.5 text-[12px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $estimasi['selesai'] ? $waktuWib($estimasi['selesai']) : '—' }}</p>
                        <p class="{{ $muted }}">{{ $estimasi['hari'] }} hari kerja (kuota {{ $estimasi['hari'] }} × pengaturan)</p>
                    </div>
                </div>
                <div class="{{ $softBox }} space-y-1 text-[11.5px] {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">
                    <p class="flex items-center justify-between gap-2"><span>Nama</span><span class="font-semibold">{{ $form['nama'] }}</span></p>
                    <p class="flex items-center justify-between gap-2"><span>Paket</span><span class="font-semibold">{{ collect($pakets)->firstWhere('id', $form['paket_id'])->nama ?? '—' }}</span></p>
                    <p class="flex items-center justify-between gap-2"><span>Mulai</span><span class="font-semibold">{{ $form['jadwal'] ? $waktuWib(\Illuminate\Support\Carbon::parse($form['jadwal'])) : 'secepatnya pada jam kerja' }}</span></p>
                    <p class="flex items-center justify-between gap-2"><span>Dikecualikan</span><span class="font-semibold">{{ count($alasan ?? []) }} kontak</span></p>
                </div>
                <p class="{{ $muted }}">Mengaktifkan membekukan daftar penerima, identitas, paket, dan template ke dalam snapshot kampanye. Setelah aktif, ubah isi dengan menduplikasi kampanye.</p>
                @if(! $settings['dispatch_aktif'])
                    <p class="rounded-md border border-amber-200/80 bg-amber-50 px-2 py-1.5 text-[11px] font-medium text-amber-800">Pengiriman otomatis sedang dimatikan di Pengaturan Marketing — kampanye akan terjadwal tetapi tidak ada pesan yang terkirim sampai diaktifkan.</p>
                @endif
                <div class="flex flex-wrap items-center gap-2 border-t pt-3 {{ $divider }}">
                    <button type="button" wire:click="kembali" class="{{ $btnSecondary }}"><i data-lucide="arrow-left" class="h-3.5 w-3.5"></i><span>Kembali</span></button>
                    <button type="button" wire:click="simpan" class="{{ $btnSecondary }}"><i data-lucide="save" class="h-3.5 w-3.5"></i><span>Simpan sebagai draf</span></button>
                    <button type="button" wire:click="simpanAktifkan" wire:loading.attr="disabled" wire:confirm="Aktifkan kampanye dan antrekan penawaran ke {{ count($layak) }} penerima?" class="{{ $btnPrimary }}">
                        <i data-lucide="rocket" class="h-3.5 w-3.5"></i><span>Simpan &amp; aktifkan</span>
                    </button>
                </div>
            </div>
        @endif

    @elseif($detail)
        {{-- ================= DETAIL & MONITORING ================= --}}
        @php
            $jumlahTerkirim = (int) $detail->penerima()->whereHas('pengiriman', fn ($q) => $q->whereIn('status', ['diterima_gateway', 'terkirim', 'dibaca']))->count();
        @endphp
        <div class="{{ $panel }} space-y-3 p-3 sm:p-3.5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <h3 class="text-[13px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $detail->nama }}</h3>
                        <span class="rounded-md border px-1.5 py-0.5 text-[9.5px] font-bold uppercase tracking-wider {{ $statusMeta[$detail->status]['chip'] ?? $chipNetral }}">{{ $statusMeta[$detail->status]['label'] ?? $detail->status }}</span>
                    </div>
                    <p class="{{ $muted }} mt-0.5">{{ $detail->tujuan }}</p>
                    <p class="{{ $muted }}">Paket {{ $detail->paket->nama ?? '—' }} · dibuat {{ $waktuWib($detail->dibuat_pada) }} · diaktifkan {{ $waktuWib($detail->diaktifkan_pada) }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" wire:click="buka('{{ $detail->id }}')" class="{{ $btnSecondary }}">
                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i><span>Sunting</span>
                    </button>
                    @if($detail->status === 'draft')
                        <button type="button" wire:click="aktifkan" wire:loading.attr="disabled" class="{{ $btnPrimary }}" wire:confirm="Aktifkan kampanye dan bekukan snapshot penerima?">
                            <i data-lucide="rocket" class="h-3.5 w-3.5"></i><span>Aktifkan</span>
                        </button>
                    @endif
                    @if(in_array($detail->status, ['terjadwal', 'berjalan'], true))
                        <button type="button" wire:click="ubahStatus('dijeda')" class="{{ $btnSecondary }}"><i data-lucide="pause" class="h-3.5 w-3.5"></i><span>Jeda</span></button>
                    @elseif($detail->status === 'dijeda')
                        <button type="button" wire:click="ubahStatus('berjalan')" class="{{ $btnPrimary }}"><i data-lucide="play" class="h-3.5 w-3.5"></i><span>Lanjutkan</span></button>
                    @endif
                    @if(in_array($detail->status, ['draft', 'terjadwal', 'berjalan', 'dijeda'], true))
                        <button type="button" wire:click="ubahStatus('dibatalkan')" wire:confirm="Batalkan kampanye? Seluruh antrean pengirimannya dibatalkan." class="{{ $btnSecondary }}"><i data-lucide="ban" class="h-3.5 w-3.5"></i><span>Batalkan</span></button>
                    @endif
                    @if($detail->status !== 'draft')
                        <button type="button" wire:click="gandakan" class="{{ $btnSecondary }}"><i data-lucide="copy" class="h-3.5 w-3.5"></i><span>Duplikasi</span></button>
                    @endif
                    <a href="{{ route('admin.laporan.marketing.unduh', ['kampanye', 'kampanye' => $detail->id]) }}" class="{{ $btnSecondary }}">
                        <i data-lucide="download" class="h-3.5 w-3.5"></i><span>Ekspor CSV</span>
                    </a>
                    <button type="button" wire:click="pilihKampanye(null)" class="{{ $iconBtn }}" title="Kembali ke daftar"><i data-lucide="list" class="h-3.5 w-3.5"></i></button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                @foreach(['Penerima' => $detail->penerima()->count(), 'Terkirim' => $jumlahTerkirim, 'Merespons' => $detail->penerima()->whereNotNull('balasan_pertama_pada')->count(), 'Terbit' => $detail->penerima()->whereNotNull('berita_id')->count()] as $nama => $nilai)
                    <div class="{{ $softBox }}">
                        <p class="{{ $label }}">{{ $nama }}</p>
                        <p class="mt-0.5 text-[15px] font-bold tabular-nums {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ number_format($nilai) }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="{{ $panel }} overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5 py-2.5 {{ $divider }}">
                <p class="{{ $label }}">Monitoring penerima</p>
                <p class="{{ $muted }}">{{ $penerima->count() }} tampilkan pertama · urut terbaru</p>
            </div>
            @if($penerima->isEmpty())
                <p class="px-3.5 py-8 text-center text-[11.5px] {{ $muted }}">Belum ada penerima. Aktifkan kampanye untuk membekukan daftar sasaran.</p>
            @else
                <ul class="divide-y {{ $divider }}">
                    @foreach($penerima as $p)
                        @php
                            $posisi = array_search($p->tahap, $tahapUrut, true);
                            $terakhir = $p->pengiriman->first();
                        @endphp
                        <li class="space-y-2 px-3 py-2.5">
                            <div class="flex flex-wrap items-start gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[12px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">
                                        {{ $p->kontak->nama ?? ($p->identitas['nama'] ?? 'Kontak') }}
                                        <span class="{{ $muted }} font-medium">· {{ $p->identitas['instansi'] ?? '' }}</span>
                                    </p>
                                    <p class="truncate {{ $muted }}"><span class="font-mono">{{ $p->identitas['nomor_whatsapp'] ?? '—' }}</span> · {{ \Illuminate\Support\Str::headline((string) $p->tahap) }} · {{ $p->status === 'aktif' ? 'aktif' : 'selesai' }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    @if($p->chat_id)
                                        <a href="{{ route('admin.laporan', ['tab' => 'bot', 'sub' => 'percakapan', 'chat' => $p->chat_id]) }}" class="{{ $iconBtn }}" title="Buka percakapan"><i data-lucide="messages-square" class="h-3.5 w-3.5"></i></a>
                                    @endif
                                    @if($p->berita_id && ($tautanArtikel[$p->id] ?? null))
                                        <a href="{{ $tautanArtikel[$p->id] }}" target="_blank" rel="noopener" class="{{ $iconBtn }}" title="Artikel tautan"><i data-lucide="external-link" class="h-3.5 w-3.5"></i></a>
                                    @endif
                                </div>
                            </div>

                            {{-- pipeline tahap --}}
                            <div class="flex items-center gap-1">
                                @foreach(array_slice($tahapUrut, 0, 8) as $i => $satu)
                                    <span class="h-1 flex-1 rounded-full {{ $posisi !== false && $i <= $posisi ? ($hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]') : ($hp ? 'bg-gray-100' : 'bg-slate-100') }}" title="{{ \Illuminate\Support\Str::headline($satu) }}"></span>
                                @endforeach
                            </div>

                            @if($p->perlu_admin && $p->status === 'aktif')
                                <p class="rounded-md border border-amber-200/80 bg-amber-50 px-2 py-1 text-[11px] font-medium text-amber-800">{{ $p->alasan_admin ?: 'Menunggu tindakan admin.' }}</p>
                            @endif

                            @if($p->kesepakatan)
                                <p class="{{ $muted }}">Kesepakatan: {{ $p->kesepakatan['nama_paket'] ?? '—' }} · {{ $rupiah($p->kesepakatan['harga_rupiah'] ?? 0) }}{{ ($p->kesepakatan['menyimpang'] ?? false) ? ' (menyimpang: '.$p->kesepakatan['alasan'].')' : '' }} · {{ $waktuWib($p->kesepakatan['dikonfirmasi_pada'] ?? null) }}</p>
                            @endif

                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($terakhir)
                                    <span class="{{ $chipNetral }}">{{ \Illuminate\Support\Str::headline((string) $terakhir->jenis) }}: {{ $terakhir->status }}</span>
                                    @if($terakhir->kesalahan)<span class="{{ $muted }}">{{ $terakhir->kesalahan }}</span>@endif
                                    @if($terakhir->status === 'tidak_pasti')
                                        <button type="button" wire:click="kirimUlang('{{ $terakhir->id }}')" class="{{ $btnSecondary }} !h-7 !px-2.5" title="Kirim ulang setelah status tidak pasti">
                                            <i data-lucide="refresh-ccw" class="h-3.5 w-3.5"></i><span>Kirim ulang</span>
                                        </button>
                                    @endif
                                @endif
                                @if($p->status === 'aktif' && $p->kesepakatan && ! $p->berita_id)
                                    <button type="button" wire:click="kirimPratinjau('{{ $p->id }}')" wire:loading.attr="disabled" wire:target="kirimPratinjau" class="{{ $btnSecondary }} !h-7 !px-2.5">
                                        <i data-lucide="file-pen-line" class="h-3.5 w-3.5"></i><span>Buat pratinjau draf</span>
                                    </button>
                                @endif
                                @if($p->berita_id)
                                    <span class="rounded-md border px-1.5 py-0.5 text-[9.5px] font-bold uppercase tracking-wider {{ $p->berita->status_publikasi === 'published' ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                        {{ $p->berita->status_publikasi === 'published' ? 'Artikel terbit' : 'Draf menunggu redaksi' }}
                                    </span>
                                @endif
                            </div>

                            @if($draftPenerima === $p->id && $draftPratinjau)
                                <div class="{{ $softBox }} space-y-1.5">
                                    <p class="{{ $label }}">Pratinjau draf berita</p>
                                    <p class="text-[12px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $draftPratinjau['judul'] ?? '—' }}</p>
                                    <p class="text-[11px] leading-relaxed {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ \Illuminate\Support\Str::limit(strip_tags((string) ($draftPratinjau['ringkasan'] ?? '')), 220) }}</p>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button" wire:click="simpanDraf('{{ $p->id }}')" wire:loading.attr="disabled" class="{{ $btnPrimary }} !h-7 !px-2.5">
                                            <i data-lucide="save" class="h-3.5 w-3.5"></i><span>Simpan sebagai draf</span>
                                        </button>
                                        <button type="button" wire:click="$set('draftPenerima',null)" class="{{ $btnSecondary }} !h-7 !px-2.5">Tutup</button>
                                    </div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

    @else
        {{-- ================= DAFTAR KAMPANYE ================= --}}
        <div class="{{ $panel }} flex flex-wrap items-center justify-between gap-2 p-3 sm:p-3.5">
            <div class="min-w-0">
                <h3 class="text-[13px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Kampanye</h3>
                <p class="{{ $muted }}">Status berjalan sesuai kuota harian, jam kerja, dan jarak antar pesan.</p>
            </div>
            <button type="button" wire:click="buka(null)" class="{{ $btnPrimary }}">
                <i data-lucide="plus" class="h-3.5 w-3.5"></i><span>Kampanye baru</span>
            </button>
        </div>

        <div class="{{ $panel }} overflow-hidden">
            @if($daftar->isEmpty())
                <p class="px-3.5 py-8 text-center text-[11.5px] {{ $muted }}">Belum ada kampanye. Mulai dari paket dan daftar kontak yang sudah layak.</p>
            @else
                <ul class="divide-y {{ $divider }}">
                    @foreach($daftar as $c)
                        <li class="flex flex-wrap items-start gap-2 px-3 py-2.5">
                            <div class="min-w-0 flex-1">
                                <button type="button" wire:click="pilihKampanye('{{ $c->id }}')" class="truncate text-left text-[12.5px] font-semibold hover:underline {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}">{{ $c->nama }}</button>
                                <p class="truncate {{ $muted }}">{{ $c->tujuan }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    <span class="rounded-md border px-1.5 py-0.5 text-[9.5px] font-bold uppercase tracking-wider {{ $statusMeta[$c->status]['chip'] ?? $chipNetral }}">{{ $statusMeta[$c->status]['label'] ?? $c->status }}</span>
                                    <span class="{{ $chipNetral }}">{{ $c->penerima_count }} penerima</span>
                                    <span class="{{ $chipNetral }}">{{ $c->paket->nama ?? '—' }}</span>
                                    <span class="{{ $muted }}">{{ $waktuWib($c->jadwal ?: $c->dibuat_pada) }}</span>
                                </div>
                            </div>
                            <button type="button" wire:click="pilihKampanye('{{ $c->id }}')" class="{{ $iconBtn }}" title="Buka monitoring"><i data-lucide="list-checks" class="h-3.5 w-3.5"></i></button>
                        </li>
                    @endforeach
                </ul>
                @if($daftar->hasPages())
                    <div class="border-t px-3 py-2.5 {{ $divider }}">{{ $daftar->links() }}</div>
                @endif
            @endif
        </div>
    @endif
</div>
