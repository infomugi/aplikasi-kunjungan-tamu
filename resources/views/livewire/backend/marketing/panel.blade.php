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
    $cek = 'h-4 w-4 rounded border-slate-300 text-[#0049B8] focus:ring-[#0049B8]/20';
    $angka = $hp ? 'text-[19px] font-semibold text-hpanel-text' : 'text-[17px] font-bold text-slate-900';

    $nadaTahun = fn ($umur, $batas) => $umur === null ? 'rose' : ($umur <= $batas ? 'emerald' : 'amber');
    $nadaChip = [
        'emerald' => $hp ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'amber' => $hp ? 'bg-amber-50 text-amber-700 border-amber-200/70' : 'bg-amber-50 text-amber-700 border-amber-200/80',
        'rose' => $hp ? 'bg-rose-50 text-rose-700 border-rose-200/70' : 'bg-rose-50 text-rose-700 border-rose-200/80',
    ];
    $gatewayLabel = match ($gateway['state'] ?? 'unknown') {
        'open', 'connected' => ['Terhubung', 'emerald'],
        'connecting' => ['Menghubungkan', 'amber'],
        'close', 'disconnected', 'error' => ['Terputus', 'rose'],
        default => ['Belum diketahui', 'rose'],
    };
    $waktuWib = fn ($w) => $w ? \Carbon\Carbon::parse($w)->timezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') . ' WIB' : '—';
@endphp

<div class="space-y-4">

    {{-- Flash khusus aksi panel ini (form Pengaturan). Bagian lain menampilkan
         umpan baliknya sendiri di subtree komponen anak agar tidak dobel. --}}
    @if(session()->has('marketing_ok') && $bagian === 'pengaturan')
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

    @if($errors->has('settings'))
        <div class="rounded-lg border border-rose-200/80 bg-rose-50 px-3 py-2 text-[11.5px] font-medium text-rose-800">{{ $errors->first('settings') }}</div>
    @endif

    {{-- ================= NAVIGASI BAGIAN ================= --}}
    <div class="{{ $hp ? 'border-b border-gray-200' : 'border-b border-slate-200' }}">
        <nav class="scrollbar-none -mb-px flex items-center gap-4 overflow-x-auto sm:gap-5" role="tablist" aria-label="Bagian marketing">
            @foreach($sectionNames as $kunci => $nama)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $bagian === $kunci ? 'true' : 'false' }}"
                    wire:click="pilih('{{ $kunci }}')"
                    class="inline-flex cursor-pointer items-center gap-1.5 whitespace-nowrap border-b-2 border-transparent pb-2.5 pt-1 text-[12.5px] font-semibold transition-colors {{ $bagian === $kunci ? ($hp ? 'text-hpanel-purple border-hpanel-purple' : '') : ($hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800') }}"
                    @if(!$hp) style="{{ $bagian === $kunci ? 'color: var(--cms-primary); border-color: var(--cms-primary);' : '' }}" @endif
                >
                    <i data-lucide="{{ ['ringkasan'=>'layout-dashboard','kontak'=>'users','paket'=>'package','kampanye'=>'rocket','pengaturan'=>'sliders-horizontal'][$kunci] ?? 'circle' }}" class="h-3.5 w-3.5"></i>
                    <span>{{ $nama }}</span>
                    @if($kunci === 'kontak')
                        <span class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ number_format($counts['Kontak layak'] + $counts['Belum ditinjau']) }}</span>
                    @endif
                </button>
            @endforeach
        </nav>
    </div>

    @if($bagian === 'ringkasan')
        {{-- ================= METRIK ================= --}}
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            @foreach($counts as $nama => $jumlah)
                <div class="{{ $panel }} px-3 py-2.5">
                    <p class="{{ $label }}">{{ $nama }}</p>
                    <p class="{{ $angka }} mt-1 tabular-nums">{{ number_format($jumlah) }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($rates as $nama => $persen)
                <div class="{{ $panel }} px-3 py-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="{{ $label }}">Rasio {{ \Illuminate\Support\Str::lower($nama) }}</p>
                        <span class="{{ $chipNetral }}">{{ $nama }}</span>
                    </div>
                    <p class="{{ $angka }} mt-1 tabular-nums">{{ number_format($persen, 1) }}%</p>
                    <div class="mt-1.5 h-1 overflow-hidden rounded-full {{ $hp ? 'bg-gray-100' : 'bg-slate-100' }}">
                        <div class="h-full rounded-full {{ $hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]' }}" style="width: {{ min(100, max(0, $persen)) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="space-y-4">
                {{-- ================= PERLU ADMIN ================= --}}
                <div class="{{ $panel }} overflow-hidden">
                    <div class="flex items-center justify-between gap-2 border-b px-3.5 py-2.5 {{ $divider }}">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border {{ $hp ? 'border-amber-200/80 bg-amber-50 text-amber-600' : 'border-amber-200/80 bg-amber-50 text-amber-600' }}">
                                <i data-lucide="user-alert" class="h-3.5 w-3.5"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Perlu tindakan admin</p>
                                <p class="{{ $muted }}">Percakapan marketing yang menunggu keputusan redaksi</p>
                            </div>
                        </div>
                        <span class="{{ $chipNetral }}">{{ $needsAdmin->count() }}</span>
                    </div>
                    @if($needsAdmin->isEmpty())
                        <p class="px-3.5 py-6 text-center text-[11.5px] {{ $muted }}">Tidak ada antrean admin. Balasan AI sedang menangani percakapan aktif.</p>
                    @else
                        <ul class="divide-y {{ $divider }}">
                            @foreach($needsAdmin as $p)
                                <li class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[12px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">
                                            {{ $p->kontak->nama ?? ($p->identitas['nama'] ?? 'Kontak') }}
                                            <span class="{{ $muted }} font-medium">· {{ $p->kampanye->nama ?? 'Kampanye dihapus' }}</span>
                                        </p>
                                        <p class="truncate {{ $muted }}">{{ $p->alasan_admin ?: 'Menunggu pemeriksaan admin' }} · {{ \Illuminate\Support\Str::ucfirst($p->tahap) }}</p>
                                    </div>
                                    @if($p->chat_id)
                                        <a href="{{ route('admin.laporan', ['tab' => 'bot', 'sub' => 'percakapan', 'chat' => $p->chat_id]) }}"
                                           class="{{ $btnSecondary }} shrink-0 !h-7 !px-2.5">
                                            <i data-lucide="messages-square" class="h-3.5 w-3.5"></i>
                                            <span>Buka percakapan</span>
                                        </a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- ================= STATUS KAMPANYE & PENGIRIMAN ================= --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="{{ $panel }} p-3.5">
                        <p class="{{ $label }} mb-2">Kampanye per status</p>
                        @forelse($campaignCounts as $status => $jumlah)
                            <div class="flex items-center justify-between gap-2 border-b py-1.5 last:border-0 {{ $divider }}">
                                <span class="{{ $chipNetral }} {{ \App\Livewire\Backend\Marketing\MarketingKampanye::STATUS[$status]['chip'] ?? '' }}">{{ \App\Livewire\Backend\Marketing\MarketingKampanye::STATUS[$status]['label'] ?? $status }}</span>
                                <span class="text-[12px] font-semibold tabular-nums {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ number_format($jumlah) }}</span>
                            </div>
                        @empty
                            <p class="py-2 text-[11.5px] {{ $muted }}">Belum ada kampanye.</p>
                        @endforelse
                    </div>
                    <div class="{{ $panel }} p-3.5">
                        <p class="{{ $label }} mb-2">Pengiriman per status</p>
                        @forelse($sendCounts as $status => $jumlah)
                            <div class="flex items-center justify-between gap-2 border-b py-1.5 last:border-0 {{ $divider }}">
                                <span class="{{ $chipNetral }}">{{ \Illuminate\Support\Str::headline((string) $status) }}</span>
                                <span class="text-[12px] font-semibold tabular-nums {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ number_format($jumlah) }}</span>
                            </div>
                        @empty
                            <p class="py-2 text-[11.5px] {{ $muted }}">Belum ada pesan yang dikirim.</p>
                        @endforelse
                        @if($ambigu > 0)
                            <div class="{{ $softBox }} mt-2 flex items-center justify-between gap-2 text-[11px] font-medium text-rose-700">
                                <span>{{ $ambigu }} pengiriman tidak pasti — kirim ulang manual dari detail kampanye.</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="{{ $panel }} flex flex-wrap items-center justify-between gap-2 px-3.5 py-3">
                    <div class="min-w-0">
                        <p class="{{ $label }}">Nilai kesepakatan terkonfirmasi</p>
                        <p class="{{ $angka }} mt-0.5 tabular-nums">Rp {{ number_format($value, 0, ',', '.') }}</p>
                    </div>
                    <button type="button" wire:click="pilih('kampanye')" class="{{ $btnSecondary }}">
                        <i data-lucide="list-checks" class="h-3.5 w-3.5"></i><span>Buka monitoring kampanye</span>
                    </button>
                </div>
            </div>

            {{-- ================= KESEHATAN SISTEM ================= --}}
            <div class="space-y-2.5">
                <div class="{{ $panel }} p-3.5">
                    <p class="{{ $label }} mb-2">Kuota harian</p>
                    <div class="flex items-end justify-between gap-2">
                        <p class="{{ $angka }} tabular-nums">{{ number_format($kuota['sisa']) }}<span class="{{ $muted }} font-medium"> / {{ number_format($settings['kuota']) }} tersisa</span></p>
                        <span class="{{ $chipNetral }}">{{ number_format($kuota['pakai']) }} terpakai</span>
                    </div>
                    <div class="mt-2 h-1 overflow-hidden rounded-full {{ $hp ? 'bg-gray-100' : 'bg-slate-100' }}">
                        @php $pakaiPersen = $settings['kuota'] > 0 ? min(100, $kuota['pakai'] / $settings['kuota'] * 100) : 0; @endphp
                        <div class="h-full rounded-full {{ $pakaiPersen >= 100 ? 'bg-rose-500' : ($hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]') }}" style="width: {{ $pakaiPersen }}%"></div>
                    </div>
                    <p class="{{ $muted }} mt-1.5">Terhitung sejak 00.00 WIB dan bertahan meski cache dibersihkan.</p>
                </div>

                <div class="{{ $panel }} divide-y {{ $divider }}">
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <p class="{{ $label }}">Gateway WhatsApp</p>
                        <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[10px] font-bold {{ $nadaChip[$gatewayLabel[1]] }}">{{ $gatewayLabel[0] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <p class="{{ $label }}">Pekerja antrean</p>
                        @php $nada = $workerHidup ? 'emerald' : ($settings['dispatch_aktif'] ? 'rose' : 'amber'); @endphp
                        <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[10px] font-bold {{ $nadaChip[$nada] }}">
                            {{ $workerHidup ? 'Hidup' : 'Tidak terdeteksi' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <p class="{{ $label }}">Penjadwal</p>
                        <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[10px] font-bold {{ $nadaChip[$nadaTahun($schedulerUmur, 900)] }}">
                            {{ $schedulerUmur === null ? 'Belum berjalan' : $schedulerUmur.' dtk lalu' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <p class="{{ $label }}">Detik terakhir pekerja</p>
                        <span class="text-[11px] font-semibold tabular-nums {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ $workerUmur === null ? '—' : number_format($workerUmur) }}</span>
                    </div>
                    @if($inboxErrors > 0)
                        <div class="px-3.5 py-2.5">
                            <p class="text-[11px] font-medium text-rose-700">{{ $inboxErrors }} peristiwa webhook gagal diproses setelah percobaan maksimum. Periksa log atau aktifkan pekerja antrean.</p>
                        </div>
                    @endif
                    @if(! $workerHidup)
                        <div class="px-3.5 py-2.5">
                            <p class="text-[11px] font-medium {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">
                                {{ config('whatsapp_bot.webhook.inline_fallback') ? 'Pekerja antrean tidak terdeteksi — peristiwa webhook diproses langsung di dalam request agar pesan tidak hilang.' : 'Pekerja antrean tidak terdeteksi dan fallback inline dimatikan — pesan akan menunggu pekerja.' }}
                            </p>
                        </div>
                    @endif
                </div>

                <div class="{{ $panel }} p-3.5">
                    <p class="{{ $label }} mb-1.5">Bot &amp; pengiriman</p>
                    <div class="space-y-1.5 text-[11.5px] {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">
                        <p class="flex items-center justify-between gap-2"><span>Bot marketing</span><span class="{{ $chipNetral }} {{ $botAktif ? 'bg-emerald-50 text-emerald-700' : '' }}">{{ $botAktif ? 'Aktif' : 'Nonaktif' }}</span></p>
                        <p class="flex items-center justify-between gap-2"><span>Pengiriman otomatis</span><span class="{{ $chipNetral }} {{ $settings['dispatch_aktif'] ? 'bg-emerald-50 text-emerald-700' : '' }}">{{ $settings['dispatch_aktif'] ? 'Aktif' : 'Jeda' }}</span></p>
                        <p class="flex items-center justify-between gap-2"><span>Balasan AI</span><span class="{{ $chipNetral }} {{ $settings['ai_aktif'] ? 'bg-emerald-50 text-emerald-700' : '' }}">{{ $settings['ai_aktif'] ? 'Aktif' : 'Nonaktif' }}</span></p>
                        <p class="flex items-center justify-between gap-2"><span>Jam kirim</span><span>{{ $settings['jam_mulai'] }}–{{ $settings['jam_selesai'] }} WIB</span></p>
                    </div>
                    <button type="button" wire:click="pilih('pengaturan')" class="{{ $btnSecondary }} mt-2.5 w-full">
                        <i data-lucide="sliders-horizontal" class="h-3.5 w-3.5"></i><span>Ubah pengaturan marketing</span>
                    </button>
                </div>
            </div>
        </div>

    @elseif($bagian === 'kontak')
        <livewire:backend.marketing.marketing-kontak />

    @elseif($bagian === 'paket')
        <livewire:backend.marketing.marketing-paket />

    @elseif($bagian === 'kampanye')
        <livewire:backend.marketing.marketing-kampanye />

    @else
        {{-- ================= PENGATURAN MARKETING ================= --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start">
            <form wire:submit="simpan" class="{{ $panel }} space-y-4 p-3.5 sm:p-4">
                <div>
                    <h3 class="text-[13px] font-bold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Pengaturan Marketing</h3>
                    <p class="{{ $muted }} mt-0.5">Jam kirim memakai zona Asia/Jakarta, hari Senin–Jumat.</p>
                </div>

                <div class="space-y-2.5">
                    <label class="flex items-start gap-2.5 {{ $softBox }}">
                        <input type="checkbox" wire:model.live="botAktif" class="mt-0.5 {{ $cek }}">
                        <span class="min-w-0">
                            <span class="block text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Bot Marketing aktif</span>
                            <span class="block {{ $muted }}">Menentukan apakah percakapan marketing ditangani bot ini.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 {{ $softBox }}">
                        <input type="checkbox" wire:model.live="settings.dispatch_aktif" class="mt-0.5 {{ $cek }}">
                        <span class="min-w-0">
                            <span class="block text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Pengiriman otomatis</span>
                            <span class="block {{ $muted }}">Jika dimatikan, antrean penawaran dan follow-up ditahan tanpa membatalkan.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-2.5 {{ $softBox }}">
                        <input type="checkbox" wire:model.live="settings.ai_aktif" class="mt-0.5 {{ $cek }}">
                        <span class="min-w-0">
                            <span class="block text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Balasan AI</span>
                            <span class="block {{ $muted }}">Balasan AI selalu lewat antrean; STOP tetap diproses meski AI nonaktif.</span>
                        </span>
                    </label>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="mk-jam-mulai" class="{{ $label }} mb-1 block">Jam mulai</label>
                        <input type="time" id="mk-jam-mulai" wire:model="settings.jam_mulai" class="{{ $input }}">
                        @error('settings.jam_mulai')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-jam-selesai" class="{{ $label }} mb-1 block">Jam selesai</label>
                        <input type="time" id="mk-jam-selesai" wire:model="settings.jam_selesai" class="{{ $input }}">
                        @error('settings.jam_selesai')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-kuota" class="{{ $label }} mb-1 block">Kuota harian</label>
                        <input type="number" min="1" max="500" id="mk-kuota" wire:model="settings.kuota" class="{{ $input }}">
                        @error('settings.kuota')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-interval" class="{{ $label }} mb-1 block">Jarak antar pesan (detik)</label>
                        <input type="number" min="60" max="3600" id="mk-interval" wire:model="settings.interval" class="{{ $input }}">
                        @error('settings.interval')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-fu1" class="{{ $label }} mb-1 block">Follow-up 1 (hari)</label>
                        <input type="number" min="1" max="30" id="mk-fu1" wire:model="settings.followup_1" class="{{ $input }}">
                        @error('settings.followup_1')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-fu2" class="{{ $label }} mb-1 block">Follow-up 2 (hari)</label>
                        <input type="number" min="2" max="60" id="mk-fu2" wire:model="settings.followup_2" class="{{ $input }}">
                        @error('settings.followup_2')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-cooldown" class="{{ $label }} mb-1 block">Jeda antar kampanye (hari)</label>
                        <input type="number" min="1" max="365" id="mk-cooldown" wire:model="settings.cooldown" class="{{ $input }}">
                        @error('settings.cooldown')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-konteks" class="{{ $label }} mb-1 block">Masa konteks (hari)</label>
                        <input type="number" min="1" max="90" id="mk-konteks" wire:model="settings.konteks_hari" class="{{ $input }}">
                        @error('settings.konteks_hari')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mk-batas-ai" class="{{ $label }} mb-1 block">Batas balasan AI / kontak / hari</label>
                        <input type="number" min="1" max="100" id="mk-batas-ai" wire:model="settings.batas_ai" class="{{ $input }}">
                        @error('settings.batas_ai')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="mk-faq" class="{{ $label }} mb-1 block">FAQ untuk balasan AI</label>
                    <textarea id="mk-faq" rows="5" wire:model="settings.faq" class="{{ $input }} h-auto py-2 leading-relaxed" placeholder="Jawaban resmi atas pertanyaan yang sering muncul. Kosongkan bila tidak dipakai."></textarea>
                    @error('settings.faq')<p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3 {{ $divider }}">
                    <p class="{{ $muted }} min-w-0 flex-1">Token webhook harus tersedia di Pengaturan Bot sebelum pengiriman dapat diaktifkan.</p>
                    <button type="submit" class="{{ $btnPrimary }}" wire:loading.attr="disabled">
                        <i data-lucide="save" class="h-3.5 w-3.5"></i><span>Simpan pengaturan</span>
                    </button>
                </div>
            </form>

            <div class="space-y-2.5">
                <div class="{{ $panel }} p-3.5">
                    <p class="{{ $label }} mb-1.5">Pratinjau jadwal</p>
                    <p class="text-[11.5px] leading-relaxed {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">
                        Penawaran berikutnya dijadwalkan pada {{ $waktuWib(\App\Services\Marketing\MarketingSettings::slot(now())) }}.
                    </p>
                    <p class="{{ $muted }} mt-1.5">Slot di luar Senin–Jumat atau melewati jam selesai digeser ke jam kerja berikutnya.</p>
                </div>
                <div class="{{ $panel }} p-3.5">
                    <p class="{{ $label }} mb-1.5">Pengiriman terakhir</p>
                    <p class="text-[11.5px] {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ $waktuWib(\App\Services\Marketing\MarketingState::terkirimTerakhir()) }}</p>
                </div>
            </div>
        </div>
    @endif
</div>
