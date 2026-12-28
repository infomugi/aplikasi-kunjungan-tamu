@php
    $hp = \App\Support\TemaPanel::hostinger();
    $badgeTone = [
        'baru' => 'bg-sky-50 text-sky-700 border-sky-200/80',
        'diproses' => 'bg-amber-50 text-amber-700 border-amber-200/80',
        'diterbitkan' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200/80',
    ];
    $statusDesc = [
        'baru' => 'Belum ditangani',
        'diproses' => 'Sedang ditangani',
        'diterbitkan' => 'Tayang sebagai berita',
        'ditolak' => 'Tidak memenuhi kriteria',
    ];
    $meta = $statusMeta[$laporan->status] ?? $statusMeta['baru'];
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($laporan->lokasi . ' ' . $laporan->wilayah);

    $fotoUrls = $laporan->foto_urls;
    $lokasiPeta = $laporan->lokasi_peta;
    $koordinat = $lokasiPeta ? ($lokasiPeta['lat'] . ', ' . $lokasiPeta['lng']) : null;
    $embedUrl = 'https://maps.google.com/maps?q='
        . urlencode($lokasiPeta ? ($lokasiPeta['lat'] . ',' . $lokasiPeta['lng']) : ($laporan->lokasi . ' ' . $laporan->wilayah))
        . '&z=17&output=embed';

    $waDigits = $laporan->telepon ? preg_replace('/[^0-9]/', '', $laporan->telepon) : null;
    if ($waDigits && str_starts_with($waDigits, '0')) {
        $waDigits = '62' . substr($waDigits, 1);
    } elseif ($waDigits && str_starts_with($waDigits, '8')) {
        $waDigits = '62' . $waDigits;
    }
    $waUrl = $waDigits ? 'https://wa.me/' . $waDigits : null;

    $waMintaFoto = $waUrl
        ? $waUrl . '?text=' . urlencode('Halo ' . $laporan->nama_pelapor . ', terkait laporan ' . $laporan->nomor_laporan . ' yang Anda kirim, mohon lampirkan foto pendukung lokasi kejadian. Terima kasih.')
        : null;
    $waMintaLokasi = $waUrl
        ? $waUrl . '?text=' . urlencode('Halo ' . $laporan->nama_pelapor . ', terkait laporan ' . $laporan->nomor_laporan . ' yang Anda kirim, mohon bagikan shareloc titik lokasi kejadian agar penanganan lebih cepat. Terima kasih.')
        : null;

    $dibuatWib = \Carbon\Carbon::parse($laporan->dibuat_pada)->timezone('Asia/Jakarta');
    $umurHari = (int) $dibuatWib->copy()->startOfDay()->diffInDays(now('Asia/Jakarta')->startOfDay());
    $umurLabel = $umurHari === 0 ? 'Masuk hari ini' : $umurHari . ' hari sejak masuk';

    $jumlahDisposisi = $laporan->disposisi->count();
    $disposisiTerbuka = $laporan->disposisi->whereIn('status', ['menunggu', 'diproses'])->count();
    $disposisiTerakhir = $laporan->disposisi->first();
    $jumlahTindakLanjut = $laporan->tindakLanjut->count();
    $tindakLanjutSelesai = $laporan->tindakLanjut->where('status', 'selesai')->count();

    $tahap = ['baru' => 1, 'diproses' => 2, 'diterbitkan' => 3, 'ditolak' => 3][$laporan->status] ?? 1;
    $persenTahap = [1 => 15, 2 => 55, 3 => 100][$tahap];
    $barColor = $laporan->status === 'ditolak' ? 'bg-rose-500' : 'bg-emerald-500';

    $inisial = fn (?string $nama) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $nama), 0, 1)) ?: '?';
    $prioritasBorder = [
        'rendah' => 'border-l-slate-300',
        'normal' => 'border-l-sky-400',
        'tinggi' => 'border-l-amber-400',
        'segera' => 'border-l-rose-500',
    ];

    // Shared surface classes (flat, compact)
    $panel = $hp ? 'bg-white border border-gray-200/90 rounded-xl' : 'bg-white border border-slate-200/80 rounded-xl';
    $panelHead = 'flex items-start justify-between gap-3 px-4 py-3 border-b ' . ($hp ? 'border-gray-100' : 'border-slate-100');
    $panelTitle = $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-[12.5px] font-bold text-slate-900';
    $panelSub = $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10.5px] font-medium text-slate-400';
    $label = $hp ? 'text-[10.5px] font-medium uppercase tracking-wide text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400';
    $value = $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-semibold text-slate-800';
    $muted = $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10.5px] font-medium text-slate-400';
    $link = $hp ? 'font-medium text-hpanel-purple hover:underline' : 'font-bold text-[#0049B8] hover:underline';
    $softBox = $hp ? 'rounded-lg border border-gray-200/90 bg-gray-50/60 p-2.5' : 'rounded-lg border border-slate-200/80 bg-slate-50/70 p-2.5';
    $tinySelect = $hp
        ? 'h-7 pl-2 pr-6 bg-white border border-gray-200/90 text-hpanel-text rounded-md text-[11px] font-medium focus:outline-none focus:border-hpanel-purple cursor-pointer'
        : 'h-7 pl-2 pr-6 bg-white border border-slate-200 text-slate-700 rounded-md text-[10.5px] font-bold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] cursor-pointer';
    $iconDanger = $hp
        ? 'w-7 h-7 inline-flex items-center justify-center rounded-md border border-gray-200 bg-white text-gray-400 hover:text-[#D63163] hover:border-[#F6CBDA] hover:bg-[#FDECF1] transition-colors cursor-pointer'
        : 'w-7 h-7 inline-flex items-center justify-center rounded-md border border-slate-200 bg-white text-slate-400 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 transition-colors cursor-pointer';
    $tabs = [
        'detail' => ['label' => 'Detail', 'icon' => 'file-text', 'count' => null],
        'disposisi' => ['label' => 'Disposisi', 'icon' => 'send', 'count' => $jumlahDisposisi],
        'tindaklanjut' => ['label' => 'Tindak Lanjut', 'icon' => 'clipboard-check', 'count' => $jumlahTindakLanjut],
    ];
@endphp

<div class="space-y-5">

    @if(session()->has('pesan'))
        <div class="flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 {{ $hp ? 'bg-white border-gray-200/90 text-hpanel-text text-[12.5px]' : 'bg-emerald-50 border-emerald-200/80 text-emerald-800 text-[12.5px] font-medium' }}">
            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0"></i>
            <span class="flex-1 min-w-0">{{ session('pesan') }}</span>
            <button type="button" @click="$el.parentElement.remove()" class="p-1 rounded-md {{ $hp ? 'text-gray-400 hover:text-hpanel-text hover:bg-gray-100' : 'text-emerald-500 hover:text-emerald-700 hover:bg-emerald-100' }} transition-colors cursor-pointer" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    @endif

    {{-- ================= HEADER ================= --}}
    <div class="space-y-3">
        <div class="flex items-center gap-1.5 min-w-0 text-[11.5px]">
            <button
                type="button"
                onclick="window.history.length > 1 ? window.history.back() : (window.location.href = '{{ route('admin.laporan') }}')"
                class="w-7 h-7 inline-flex items-center justify-center rounded-md border transition-colors cursor-pointer {{ $hp ? 'bg-white border-gray-200 text-gray-500 hover:text-hpanel-text hover:bg-gray-50' : 'bg-white border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50' }}"
                title="Kembali ke halaman sebelumnya"
                aria-label="Kembali"
            >
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            </button>
            <a href="{{ route('admin.laporan') }}" wire:navigate class="{{ $hp ? 'font-medium text-hpanel-muted hover:text-hpanel-purple' : 'font-semibold text-slate-500 hover:text-[#0049B8]' }} transition-colors">Laporan Warga</a>
            <i data-lucide="chevron-right" class="w-3 h-3 text-gray-300 shrink-0"></i>
            <span class="font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }} truncate">{{ $laporan->nomor_laporan }}</span>
            <span
                x-data="{ copied: false }"
                class="inline-flex"
            >
                <button
                    type="button"
                    @click="if (navigator.clipboard) { navigator.clipboard.writeText('{{ $laporan->nomor_laporan }}'); copied = true; setTimeout(() => copied = false, 1500); }"
                    class="w-6 h-6 inline-flex items-center justify-center rounded-md transition-colors cursor-pointer {{ $hp ? 'text-gray-400 hover:text-hpanel-text hover:bg-gray-100' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-100' }}"
                    :title="copied ? 'Nomor disalin' : 'Salin nomor laporan'"
                    aria-label="Salin nomor laporan"
                >
                    <span x-show="!copied"><i data-lucide="copy" class="w-3 h-3"></i></span>
                    <span x-show="copied" x-cloak><i data-lucide="check" class="w-3 h-3 text-emerald-500"></i></span>
                </button>
            </span>
        </div>

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <h1 class="{{ $hp ? 'text-[18px] sm:text-[20px] font-bold text-hpanel-text tracking-tight leading-snug' : 'text-[17px] sm:text-[19px] font-black text-slate-900 tracking-tight leading-snug' }}">
                    {{ $laporan->judul }}
                </h1>
                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                    <x-ui.badge :variant="$meta['variant']" :icon="$meta['icon']" dot>{{ $meta['label'] }}</x-ui.badge>
                    <x-ui.badge variant="neutral" icon="tag">{{ $kategoriMeta[$laporan->kategori] ?? $laporan->kategori }}</x-ui.badge>
                    <x-ui.badge variant="sky" icon="map-pin">{{ $laporan->wilayah }}</x-ui.badge>
                    <x-ui.badge variant="neutral" icon="clock">{{ $umurLabel }}</x-ui.badge>
                    @if($laporan->sumber === 'whatsapp')
                        <x-ui.badge variant="emerald" icon="message-circle">WhatsApp Bot</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral" icon="file-text">Form Lapor Jabar</x-ui.badge>
                    @endif
                    @if($laporan->sumber === 'whatsapp' && $laporan->wa_chat_id)
                        <a
                            href="{{ route('admin.laporan') . '?tab=bot&chat=' . $laporan->wa_chat_id }}"
                            wire:navigate
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10.5px] font-semibold transition-colors {{ $hp ? 'border-hpanel-green/20 bg-hpanel-green/10 text-hpanel-green hover:bg-hpanel-green/15' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}"
                        >
                            <i data-lucide="messages-square" class="w-3 h-3"></i>
                            Lihat Percakapan
                        </a>
                    @endif
                    @if($laporan->sembunyikan_identitas)
                        <x-ui.badge variant="amber" icon="eye-off">Anonim di publik</x-ui.badge>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <x-form.button
                    type="button"
                    variant="secondary"
                    size="sm"
                    icon="clipboard-check"
                    wire:click="setTab('tindaklanjut')"
                    class="flex-1 sm:flex-none justify-center"
                >
                    Tindak Lanjut
                </x-form.button>
                <x-form.button
                    type="button"
                    variant="primary"
                    size="sm"
                    icon="send"
                    wire:click="setTab('disposisi')"
                    class="flex-1 sm:flex-none justify-center"
                >
                    Buat Disposisi
                </x-form.button>
            </div>
        </div>
    </div>

    {{-- ================= STATUS STRIP ================= --}}
    <div class="{{ $panel }} p-2">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
            @foreach($statusMeta as $key => $item)
                <button
                    type="button"
                    wire:click="ubahStatusLaporan('{{ $key }}')"
                    title="Ubah status menjadi {{ $item['label'] }}"
                    class="group flex items-center gap-2 px-2.5 py-2 rounded-lg border text-left transition-all cursor-pointer active:scale-[0.99] {{ $laporan->status === $key ? ($badgeTone[$key] ?? 'bg-slate-50 text-slate-700 border-slate-200') : 'border-transparent ' . ($hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-700 hover:bg-slate-50') }}"
                >
                    <span class="w-6 h-6 rounded-md flex items-center justify-center shrink-0 {{ $laporan->status === $key ? 'bg-white/70' : ($hp ? 'bg-gray-100 text-gray-500' : 'bg-slate-100 text-slate-500') }}">
                        <i data-lucide="{{ $item['icon'] }}" class="w-3.5 h-3.5"></i>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[11.5px] font-semibold leading-tight">{{ $item['label'] }}</span>
                        <span class="block text-[10px] leading-tight mt-0.5 {{ $laporan->status === $key ? 'opacity-70' : ($hp ? 'text-hpanel-muted' : 'text-slate-400') }}">{{ $statusDesc[$key] }}</span>
                    </span>
                    @if($laporan->status === $key)
                        <i data-lucide="check" class="w-3.5 h-3.5 shrink-0"></i>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- ================= TABS ================= --}}
    <div class="{{ $hp ? 'border-b border-gray-200' : 'border-b border-slate-200' }}">
        <nav class="flex items-center gap-5 sm:gap-6 -mb-px overflow-x-auto scrollbar-none" role="tablist" aria-label="Bagian laporan">
            @foreach($tabs as $key => $item)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                    wire:click="setTab('{{ $key }}')"
                    class="inline-flex items-center gap-1.5 border-b-2 border-transparent pb-2.5 pt-1 text-[12.5px] font-semibold whitespace-nowrap transition-colors cursor-pointer {{ $tab === $key ? ($hp ? 'text-hpanel-purple border-hpanel-purple' : '') : ($hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800') }}"
                    @if(!$hp) style="{{ $tab === $key ? 'color: var(--cms-primary); border-color: var(--cms-primary);' : '' }}" @endif
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-3.5 h-3.5"></i>
                    <span>{{ $item['label'] }}</span>
                    @if($item['count'] !== null)
                        <span class="ml-0.5 px-1.5 py-0.5 rounded-md text-[10px] font-semibold {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ $item['count'] }}</span>
                    @endif
                </button>
            @endforeach
        </nav>
    </div>

    {{-- ================= TAB DETAIL ================= --}}
    @if($tab === 'detail')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" role="tabpanel">
            <div class="lg:col-span-8 space-y-5">
                <section class="{{ $panel }}">
                    <div class="{{ $panelHead }} flex-wrap">
                        <div class="flex items-center gap-2 min-w-0">
                            <i data-lucide="align-left" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                            <h2 class="{{ $panelTitle }}">Kronologi Laporan</h2>
                        </div>
                        <span class="{{ $panelSub }} shrink-0 ml-auto">Masuk {{ $dibuatWib->translatedFormat('d M Y • H:i') }} WIB</span>
                    </div>
                    <div class="px-4 py-4">
                        <p class="text-[13px] leading-relaxed whitespace-pre-line {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ $laporan->kronologi }}</p>
                    </div>
                </section>

                <section class="{{ $panel }}">
                    <div class="{{ $panelHead }}">
                        <div class="flex items-center gap-2 min-w-0">
                            <i data-lucide="user-round" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                            <h2 class="{{ $panelTitle }}">Pelapor & Lokasi</h2>
                        </div>
                    </div>
                    @php
                        $wilayahInduk = collect([$laporan->kecamatan ? 'Kec. ' . $laporan->kecamatan : null, $laporan->kabupaten, $laporan->provinsi])->filter()->implode(' • ');
                    @endphp
                    <div class="px-4 py-4 grid grid-cols-1 sm:grid-cols-2 gap-x-10 gap-y-4">
                        <div class="min-w-0">
                            <p class="{{ $label }}">Pelapor</p>
                            <p class="{{ $value }} mt-1 break-words">{{ $laporan->nama_pelapor }}</p>
                        </div>

                        <div class="min-w-0">
                            <p class="{{ $label }}">Wilayah</p>
                            <p class="{{ $value }} mt-1 break-words">{{ $laporan->desa ?: $laporan->wilayah }}</p>
                            @if($wilayahInduk)
                                <p class="{{ $muted }} mt-0.5 break-words">{{ $wilayahInduk }}</p>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <p class="{{ $label }}">Email</p>
                            <p class="mt-1">
                                @if($laporan->email)
                                    <a href="mailto:{{ $laporan->email }}" class="{{ $link }} text-[11.5px] break-all">{{ $laporan->email }}</a>
                                @else
                                    <span class="{{ $muted }}">-</span>
                                @endif
                            </p>
                        </div>

                        <div class="min-w-0">
                            <p class="{{ $label }}">Kejadian</p>
                            <p class="{{ $value }} mt-1">{{ $laporan->tanggal_kejadian ? $laporan->tanggal_kejadian->translatedFormat('d F Y') : '-' }}</p>
                        </div>

                        <div class="min-w-0">
                            <p class="{{ $label }}">Telepon</p>
                            <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                                @if($laporan->telepon)
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $laporan->telepon) }}" class="{{ $link }} text-[11.5px]">{{ $laporan->telepon }}</a>
                                    @if($waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[10.5px] font-semibold text-emerald-600 hover:underline"><i data-lucide="message-circle" class="w-3 h-3"></i>WhatsApp</a>
                                    @endif
                                @else
                                    <span class="{{ $muted }}">-</span>
                                @endif
                            </p>
                        </div>

                        <div class="min-w-0">
                            <p class="{{ $label }}">Lokasi</p>
                            <p class="{{ $value }} mt-1 break-words">{{ $laporan->lokasi }}</p>
                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-[10.5px] {{ $link }}"><i data-lucide="map" class="w-3 h-3"></i>Buka peta</a>
                        </div>
                    </div>
                </section>

                <section class="{{ $panel }}">
                    <div class="{{ $panelHead }}">
                        <div class="flex items-center gap-2 min-w-0">
                            <i data-lucide="image" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                            <h2 class="{{ $panelTitle }}">Foto Pendukung</h2>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ count($fotoUrls) }}</span>
                        </div>
                        @if($fotoUrls !== [])
                            <span class="{{ $panelSub }} shrink-0">Klik foto untuk memperbesar</span>
                        @endif
                    </div>
                    <div class="p-4">
                        @if($fotoUrls !== [])
                            <div
                                x-data="{
                                    foto: @js($fotoUrls),
                                    aktif: null,
                                    buka(i) { this.aktif = i },
                                    tutup() { this.aktif = null },
                                    geser(arah) { this.aktif = (this.aktif + arah + this.foto.length) % this.foto.length }
                                }"
                                @keydown.escape.window="aktif !== null && tutup()"
                                @keydown.arrow-left.window="aktif !== null && geser(-1)"
                                @keydown.arrow-right.window="aktif !== null && geser(1)"
                            >
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                    @foreach($fotoUrls as $url)
                                        <button
                                            type="button"
                                            @click="buka({{ $loop->index }})"
                                            class="group relative block overflow-hidden rounded-lg border text-left cursor-zoom-in {{ count($fotoUrls) === 1 ? 'col-span-2 sm:col-span-3' : '' }} {{ $hp ? 'border-gray-200 bg-gray-50' : 'border-slate-200 bg-slate-100' }}"
                                            title="Perbesar foto {{ $loop->iteration }}"
                                            aria-label="Perbesar foto {{ $loop->iteration }} dari {{ count($fotoUrls) }}"
                                        >
                                            <img src="{{ $url }}" alt="Foto laporan {{ $laporan->nomor_laporan }} ({{ $loop->iteration }})" class="{{ count($fotoUrls) === 1 ? 'aspect-[16/9] w-full object-cover' : 'aspect-[4/3] w-full object-cover group-hover:scale-[1.02] transition-transform duration-200' }}" loading="lazy">
                                            <span class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity bg-slate-900/25">
                                                <span class="w-7 h-7 rounded-full bg-white/95 flex items-center justify-center shadow-sm"><i data-lucide="maximize-2" class="w-3.5 h-3.5 text-slate-700"></i></span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>

                                <template x-teleport="body">
                                    <div
                                        x-show="aktif !== null"
                                        x-cloak
                                        class="fixed inset-0 z-[95] bg-slate-950/90 backdrop-blur-sm"
                                        @click.self="tutup()"
                                        role="dialog"
                                        aria-modal="true"
                                        aria-label="Pratinjau foto laporan"
                                    >
                                        <div class="flex h-full flex-col">
                                            <div class="flex items-center justify-between gap-3 px-4 py-3 text-white">
                                                <p class="text-[12px] font-semibold tabular-nums">
                                                    Foto <span x-text="aktif + 1"></span> / {{ count($fotoUrls) }}
                                                </p>
                                                <button type="button" @click="tutup()" class="w-8 h-8 inline-flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 transition-colors cursor-pointer" title="Tutup pratinjau" aria-label="Tutup pratinjau">
                                                    <i data-lucide="x" class="w-4 h-4"></i>
                                                </button>
                                            </div>

                                            <div class="relative flex flex-1 min-h-0 items-center justify-center px-4 pb-6 sm:px-16">
                                                <img :src="foto[aktif]" alt="Pratinjau foto laporan" class="max-h-full max-w-full rounded-lg object-contain shadow-2xl">
                                                @if(count($fotoUrls) > 1)
                                                    <button type="button" @click="geser(-1)" class="absolute left-2 sm:left-4 w-9 h-9 inline-flex items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20 transition-colors cursor-pointer" title="Foto sebelumnya" aria-label="Foto sebelumnya">
                                                        <i data-lucide="chevron-left" class="w-5 h-5"></i>
                                                    </button>
                                                    <button type="button" @click="geser(1)" class="absolute right-2 sm:right-4 w-9 h-9 inline-flex items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20 transition-colors cursor-pointer" title="Foto berikutnya" aria-label="Foto berikutnya">
                                                        <i data-lucide="chevron-right" class="w-5 h-5"></i>
                                                    </button>
                                                @endif
                                            </div>

                                            <div class="flex items-center justify-center gap-2 pb-4">
                                                <a :href="foto[aktif]" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-md bg-white/10 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-white/20 transition-colors">
                                                    <i data-lucide="external-link" class="w-3 h-3"></i>
                                                    Buka ukuran penuh
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        @else
                            <div class="flex flex-wrap items-center gap-2.5 rounded-lg border border-dashed px-3 py-2.5 {{ $hp ? 'border-gray-200 bg-gray-50/60' : 'border-slate-200 bg-slate-50/60' }}">
                                <span class="w-7 h-7 rounded-md flex items-center justify-center shrink-0 {{ $hp ? 'bg-white border border-gray-200 text-gray-400' : 'bg-white border border-slate-200 text-slate-400' }}">
                                    <i data-lucide="image-off" class="w-3.5 h-3.5"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[12px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">Belum ada foto</p>
                                    <p class="text-[10.5px] mt-0.5 {{ $muted }}">Pelapor tidak melampirkan foto pada laporan ini.</p>
                                </div>
                                @if($waMintaFoto)
                                    <a href="{{ $waMintaFoto }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[10.5px] font-semibold shrink-0 {{ $hp ? 'border-hpanel-green/25 bg-hpanel-green/10 text-hpanel-green hover:bg-hpanel-green/15' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                        <i data-lucide="message-circle" class="w-3 h-3"></i>
                                        Minta foto
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>

                <section class="{{ $panel }}">
                    <div class="{{ $panelHead }}">
                        <div class="flex items-center gap-2 min-w-0">
                            <i data-lucide="map-pin" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                            <h2 class="{{ $panelTitle }}">Koordinat Lokasi</h2>
                            @if($lokasiPeta)
                                <x-ui.badge variant="emerald" size="sm" dot>Shareloc</x-ui.badge>
                            @else
                                <x-ui.badge variant="neutral" size="sm">Perkiraan alamat</x-ui.badge>
                            @endif
                        </div>
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="{{ $panelSub }} inline-flex items-center gap-1 hover:underline shrink-0"><i data-lucide="external-link" class="w-3 h-3"></i>Google Maps</a>
                    </div>
                    <div class="p-4">
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                            <div class="md:col-span-3 overflow-hidden rounded-lg border {{ $hp ? 'border-gray-200' : 'border-slate-200' }}">
                                <iframe
                                    src="{{ $embedUrl }}"
                                    class="w-full h-52 md:h-full md:min-h-[196px] border-0"
                                    loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"
                                    title="Peta lokasi laporan {{ $laporan->nomor_laporan }}"
                                ></iframe>
                            </div>

                            <div class="md:col-span-2 flex flex-col gap-2.5">
                                @if($lokasiPeta)
                                    <div>
                                        <p class="{{ $label }}">Koordinat</p>
                                        <div class="mt-1 flex items-center gap-1.5" x-data="{ copied: false }">
                                            <code class="min-w-0 flex-1 truncate rounded-md border px-2 py-1.5 text-[11px] font-semibold tabular-nums {{ $hp ? 'border-gray-200 bg-gray-50/70 text-hpanel-text' : 'border-slate-200 bg-slate-50/70 text-slate-800' }}">{{ $koordinat }}</code>
                                            <button
                                                type="button"
                                                @click="navigator.clipboard?.writeText('{{ $koordinat }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                                class="w-7 h-7 shrink-0 inline-flex items-center justify-center rounded-md border transition-colors cursor-pointer {{ $hp ? 'border-gray-200 bg-white text-gray-500 hover:text-hpanel-text hover:bg-gray-50' : 'border-slate-200 bg-white text-slate-400 hover:text-slate-700 hover:bg-slate-50' }}"
                                                :title="copied ? 'Koordinat disalin' : 'Salin koordinat'"
                                                aria-label="Salin koordinat"
                                            >
                                                <span x-show="!copied"><i data-lucide="copy" class="w-3 h-3"></i></span>
                                                <span x-show="copied" x-cloak><i data-lucide="check" class="w-3 h-3 text-emerald-500"></i></span>
                                            </button>
                                        </div>
                                    </div>

                                    @if(filled($lokasiPeta['alamat'] ?? null))
                                        <div class="{{ $softBox }}">
                                            <p class="{{ $label }}">Alamat shareloc</p>
                                            <p class="text-[11.5px] leading-relaxed mt-0.5 break-words {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ $lokasiPeta['alamat'] }}</p>
                                        </div>
                                    @endif

                                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-1.5 rounded-md border px-2 py-1.5 text-[11px] font-semibold {{ $hp ? 'border-gray-200 text-hpanel-purple bg-white hover:bg-gray-50' : 'border-slate-200 text-[#0049B8] bg-white hover:bg-slate-50' }}">
                                        <i data-lucide="navigation" class="w-3 h-3"></i>
                                        Buka di Google Maps
                                    </a>
                                @else
                                    <div class="rounded-lg border px-2.5 py-2 {{ $hp ? 'border-gray-200 bg-gray-50/60' : 'border-slate-200 bg-slate-50/70' }}">
                                        <p class="text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">Shareloc belum dikirim</p>
                                        <p class="text-[10.5px] leading-relaxed mt-0.5 {{ $muted }}">Peta di atas adalah perkiraan dari alamat laporan, bukan titik koordinat pelapor.</p>
                                    </div>
                                    @if($waMintaLokasi)
                                        <a href="{{ $waMintaLokasi }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-1.5 rounded-md border px-2 py-1.5 text-[11px] font-semibold {{ $hp ? 'border-hpanel-green/25 bg-hpanel-green/10 text-hpanel-green hover:bg-hpanel-green/15' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            <i data-lucide="message-circle" class="w-3 h-3"></i>
                                            Minta shareloc
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-4">
                <section class="{{ $panel }}">
                    <div class="{{ $panelHead }}">
                        <div class="min-w-0">
                            <h2 class="{{ $panelTitle }}">Ringkasan Penanganan</h2>
                            <p class="{{ $panelSub }} mt-0.5">{{ $umurLabel }}</p>
                        </div>
                        <i data-lucide="activity" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }} shrink-0"></i>
                    </div>
                    <div class="px-4 py-4 space-y-4">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="{{ $label }}">{{ $laporan->status === 'ditolak' ? 'Laporan ditolak' : 'Tahap ' . $tahap . ' dari 3' }}</span>
                                <span class="text-[11px] font-semibold tabular-nums {{ $laporan->status === 'ditolak' ? 'text-rose-500' : 'text-emerald-600' }}">{{ $persenTahap }}%</span>
                            </div>
                            <div class="h-1.5 rounded-full overflow-hidden {{ $hp ? 'bg-gray-100' : 'bg-slate-100' }}">
                                <div class="h-full rounded-full transition-all {{ $barColor }}" style="width: {{ $persenTahap }}%"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div class="{{ $softBox }}">
                                <p class="{{ $label }}">Disposisi</p>
                                <p class="text-[16px] font-bold tabular-nums mt-0.5 {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $jumlahDisposisi }}</p>
                                <p class="text-[10px] mt-0.5 {{ $disposisiTerbuka > 0 ? 'text-amber-600 font-medium' : 'text-emerald-600 font-medium' }}">{{ $disposisiTerbuka }} belum selesai</p>
                            </div>
                            <div class="{{ $softBox }}">
                                <p class="{{ $label }}">Tindak Lanjut</p>
                                <p class="text-[16px] font-bold tabular-nums mt-0.5 {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $jumlahTindakLanjut }}</p>
                                <p class="text-[10px] mt-0.5 {{ $hp ? 'text-hpanel-muted' : 'text-slate-400 font-medium' }}">{{ $tindakLanjutSelesai }} selesai</p>
                            </div>
                        </div>

                        @if($disposisiTerakhir)
                            <div class="{{ $softBox }} space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="{{ $label }}">Disposisi terakhir</span>
                                    <x-ui.badge :variant="($disposisiStatus[$disposisiTerakhir->status]['variant'] ?? 'neutral')" size="sm" dot>{{ $disposisiStatus[$disposisiTerakhir->status]['label'] ?? '-' }}</x-ui.badge>
                                </div>
                                <p class="{{ $value }}">Kepada {{ $disposisiTerakhir->ke_nama }}</p>
                                <p class="{{ $muted }} line-clamp-2">{{ $disposisiTerakhir->instruksi }}</p>
                            </div>
                        @endif

                        <div class="space-y-2">
                            <x-form.button type="button" variant="primary" size="sm" icon="send" wire:click="setTab('disposisi')" class="w-full justify-center">
                                Buat Disposisi
                            </x-form.button>
                            <x-form.button type="button" variant="secondary" size="sm" icon="clipboard-check" wire:click="setTab('tindaklanjut')" class="w-full justify-center">
                                Catat Tindak Lanjut
                            </x-form.button>
                        </div>
                    </div>
                </section>

                <section class="{{ $panel }}">
                    <div class="{{ $panelHead }}">
                        <h2 class="{{ $panelTitle }}">Informasi Laporan</h2>
                        <i data-lucide="info" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                    </div>
                    <div class="px-4 py-4 space-y-3">
                        <div>
                            <p class="{{ $label }}">Nomor</p>
                            <p class="{{ $value }} mt-0.5 tabular-nums">{{ $laporan->nomor_laporan }}</p>
                        </div>
                        <div>
                            <p class="{{ $label }}">Masuk</p>
                            <p class="{{ $value }} mt-0.5">{{ $dibuatWib->translatedFormat('d M Y • H:i') }} WIB</p>
                        </div>
                        <div>
                            <p class="{{ $label }}">Diperbarui</p>
                            <p class="{{ $value }} mt-0.5">{{ \Carbon\Carbon::parse($laporan->diperbarui_pada)->locale('id')->diffForHumans() }}</p>
                        </div>
                        <div>
                            <p class="{{ $label }}">Sumber</p>
                            @if($laporan->sumber === 'whatsapp')
                                <p class="{{ $value }} mt-0.5 inline-flex items-center gap-1"><i data-lucide="message-circle" class="w-3 h-3 text-emerald-500"></i>WhatsApp Bot</p>
                                @if($laporan->wa_chat_id)
                                    <a href="{{ route('admin.laporan') . '?tab=bot&chat=' . $laporan->wa_chat_id }}" wire:navigate class="mt-0.5 inline-flex items-center gap-1 text-[11px] {{ $link }}"><i data-lucide="messages-square" class="w-3 h-3"></i>Lihat Percakapan</a>
                                @endif
                            @else
                                <p class="{{ $value }} mt-0.5 inline-flex items-center gap-1"><i data-lucide="file-text" class="w-3 h-3 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>Form Lapor Jabar</p>
                                <a href="{{ route('lapor') }}" target="_blank" rel="noopener" class="mt-0.5 inline-flex items-center gap-1 text-[11px] {{ $link }}"><i data-lucide="external-link" class="w-3 h-3"></i>Halaman Lapor</a>
                            @endif
                        </div>
                    </div>
                </section>
            </div>
        </div>
    @endif

    {{-- ================= TAB DISPOSISI ================= --}}
    @if($tab === 'disposisi')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" role="tabpanel">
            <div class="lg:col-span-5 lg:sticky lg:top-4">
                <form wire:submit.prevent="simpanDisposisi">
                    <section class="{{ $panel }}">
                        <div class="{{ $panelHead }}">
                            <div class="min-w-0">
                                <h2 class="{{ $panelTitle }}">Buat Disposisi</h2>
                                <p class="{{ $panelSub }} mt-0.5">Teruskan laporan ke pegawai yang berwenang.</p>
                            </div>
                            <i data-lucide="send" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }} shrink-0"></i>
                        </div>
                        <div class="px-4 py-4 space-y-4">
                            <x-form.field label="Tujuan Disposisi" name="kePenggunaId" :required="true">
                                <x-form.select name="kePenggunaId" wire:model="kePenggunaId">
                                    <option value="">Pilih pegawai tujuan...</option>
                                    @foreach($penggunaList as $pengguna)
                                        <option value="{{ $pengguna->id }}">{{ $pengguna->nama_lengkap }}</option>
                                    @endforeach
                                </x-form.select>
                            </x-form.field>

                            <div class="grid grid-cols-2 gap-3">
                                <x-form.field label="Prioritas" name="prioritas" :required="true">
                                    <x-form.select name="prioritas" wire:model="prioritas">
                                        @foreach($prioritasMeta as $key => $item)
                                            <option value="{{ $key }}">{{ $item['label'] }}</option>
                                        @endforeach
                                    </x-form.select>
                                </x-form.field>

                                <x-form.field label="Batas Waktu" name="batasWaktu">
                                    <x-form.input type="date" name="batasWaktu" wire:model="batasWaktu" />
                                </x-form.field>
                            </div>

                            <x-form.field label="Instruksi" name="instruksi" :required="true">
                                <x-form.textarea name="instruksi" rows="4" wire:model="instruksi" placeholder="Tuliskan instruksi penanganan laporan..."></x-form.textarea>
                            </x-form.field>

                            <div class="flex items-center justify-end">
                                <x-form.button type="submit" variant="primary" size="sm" icon="send" loading-target="simpanDisposisi">
                                    Kirim Disposisi
                                </x-form.button>
                            </div>
                        </div>
                    </section>
                </form>
            </div>

            <div class="lg:col-span-7">
                <section class="{{ $panel }}">
                    <div class="{{ $panelHead }}">
                        <div class="min-w-0">
                            <h2 class="{{ $panelTitle }}">Riwayat Disposisi</h2>
                            <p class="{{ $panelSub }} mt-0.5">Disposisi terbaru ditampilkan lebih dulu.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ $jumlahDisposisi }}</span>
                    </div>
                    <div class="px-4 py-4">
                        @forelse($laporan->disposisi as $item)
                            @php
                                $pMeta = $prioritasMeta[$item->prioritas] ?? $prioritasMeta['normal'];
                                $dMeta = $disposisiStatus[$item->status] ?? $disposisiStatus['menunggu'];
                                $jumlahTl = $item->tindakLanjut->count();
                            @endphp
                            <div wire:key="disposisi-{{ $item->id }}" class="rounded-lg border border-l-[3px] p-3.5 mb-3 last:mb-0 {{ $prioritasBorder[$item->prioritas] ?? 'border-l-slate-300' }} {{ $hp ? 'border-gray-200/90 bg-white' : 'border-slate-200/80 bg-white' }}">
                                <div class="flex items-start gap-2.5">
                                    <span class="w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0 {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ $inisial($item->ke_nama) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-2 flex-wrap">
                                            <div class="min-w-0">
                                                <p class="{{ $value }} truncate">{{ $item->ke_nama }}</p>
                                                <p class="{{ $muted }}">
                                                    Dari {{ $item->dari_nama }} • {{ $item->dibuat_pada?->locale('id')->diffForHumans() }}
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-1 flex-wrap">
                                                <x-ui.badge :variant="$pMeta['variant']" size="sm">{{ $pMeta['label'] }}</x-ui.badge>
                                                <x-ui.badge :variant="$dMeta['variant']" size="sm" dot>{{ $dMeta['label'] }}</x-ui.badge>
                                            </div>
                                        </div>

                                        <p class="mt-2 text-[12px] leading-relaxed whitespace-pre-line {{ $hp ? 'text-hpanel-text' : 'text-slate-600' }}">{{ $item->instruksi }}</p>

                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                            @if($item->batas_waktu)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10.5px] font-medium {{ $item->sudahLewatBatas() ? 'bg-rose-50 text-rose-600 border-rose-200' : ($hp ? 'bg-gray-50 text-hpanel-muted border-gray-200' : 'bg-slate-50 text-slate-500 border-slate-200') }}">
                                                    <i data-lucide="calendar-clock" class="w-3 h-3"></i>
                                                    {{ $item->batas_waktu->translatedFormat('d M Y') }}
                                                    @if($item->sudahLewatBatas()) • lewat batas @endif
                                                </span>
                                            @endif
                                            @if($jumlahTl > 0)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10.5px] font-medium {{ $hp ? 'bg-gray-50 text-hpanel-muted border-gray-200' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                                                    <i data-lucide="clipboard-check" class="w-3 h-3"></i>
                                                    {{ $jumlahTl }} tindak lanjut
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-2.5 pt-2.5 border-t flex items-center justify-between gap-2 {{ $hp ? 'border-gray-100' : 'border-slate-100' }}">
                                    <label class="inline-flex items-center gap-1.5">
                                        <span class="sr-only">Ubah status disposisi</span>
                                        <select
                                            wire:change="ubahStatusDisposisi('{{ $item->id }}', $event.target.value)"
                                            class="{{ $tinySelect }}"
                                        >
                                            @foreach($disposisiStatus as $key => $opt)
                                                <option value="{{ $key }}" @selected($item->status === $key)>{{ $opt['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </label>

                                    <button
                                        type="button"
                                        wire:click="hapusDisposisi('{{ $item->id }}')"
                                        wire:confirm="Hapus disposisi untuk {{ $item->ke_nama }}?"
                                        class="{{ $iconDanger }}"
                                        title="Hapus disposisi"
                                        aria-label="Hapus disposisi untuk {{ $item->ke_nama }}"
                                    >
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center">
                                <div class="w-10 h-10 mx-auto rounded-full flex items-center justify-center mb-2.5 {{ $hp ? 'bg-gray-100 text-gray-400' : 'bg-slate-100 text-slate-400' }}">
                                    <i data-lucide="send" class="w-4 h-4"></i>
                                </div>
                                <p class="text-[12.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">Belum ada disposisi</p>
                                <p class="text-[11px] mt-0.5 {{ $hp ? 'text-hpanel-muted' : 'text-slate-400 font-medium' }}">Gunakan formulir di samping untuk meneruskan laporan ini.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    @endif

    {{-- ================= TAB TINDAK LANJUT ================= --}}
    @if($tab === 'tindaklanjut')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" role="tabpanel">
            <div class="lg:col-span-5 lg:sticky lg:top-4">
                <form wire:submit.prevent="simpanTindakLanjut">
                    <section class="{{ $panel }}">
                        <div class="{{ $panelHead }}">
                            <div class="min-w-0">
                                <h2 class="{{ $panelTitle }}">Catat Tindak Lanjut</h2>
                                <p class="{{ $panelSub }} mt-0.5">Dokumentasikan kegiatan penanganan.</p>
                            </div>
                            <i data-lucide="clipboard-check" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }} shrink-0"></i>
                        </div>
                        <div class="px-4 py-4 space-y-4">
                            <div class="flex items-center gap-2 rounded-lg border px-2.5 py-2 {{ $hp ? 'border-gray-200/90 bg-gray-50/60' : 'border-slate-200/80 bg-slate-50/70' }}">
                                <i data-lucide="user-check" class="w-3.5 h-3.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }} shrink-0"></i>
                                <p class="{{ $muted }}">Petugas tercatat: <span class="font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ auth()->user()?->nama_lengkap ?? 'Administrator' }}</span></p>
                            </div>

                            <x-form.field label="Disposisi Terkait" name="disposisiId">
                                <x-form.select name="disposisiId" wire:model="disposisiId">
                                    <option value="">Tidak terkait disposisi</option>
                                    @foreach($laporan->disposisi as $item)
                                        <option value="{{ $item->id }}">Kepada {{ $item->ke_nama }} — {{ \Illuminate\Support\Str::limit($item->instruksi, 40) }}</option>
                                    @endforeach
                                </x-form.select>
                            </x-form.field>

                            <div class="grid grid-cols-2 gap-3">
                                <x-form.field label="Tanggal" name="tanggal" :required="true">
                                    <x-form.input type="date" name="tanggal" wire:model="tanggal" />
                                </x-form.field>

                                <x-form.field label="Status" name="statusTindakLanjut" :required="true">
                                    <x-form.select name="statusTindakLanjut" wire:model="statusTindakLanjut">
                                        @foreach($tindakLanjutStatus as $key => $item)
                                            <option value="{{ $key }}">{{ $item['label'] }}</option>
                                        @endforeach
                                    </x-form.select>
                                </x-form.field>
                            </div>

                            <x-form.field label="Uraian Tindakan" name="isi" :required="true">
                                <x-form.textarea name="isi" rows="4" wire:model="isi" placeholder="Contoh: Koordinasi dengan dinas terkait, pengecekan lokasi, dll."></x-form.textarea>
                            </x-form.field>

                            <x-form.field label="Hasil / Catatan" name="hasil">
                                <x-form.textarea name="hasil" rows="3" wire:model="hasil" placeholder="Hasil atau kendala dari tindakan yang dilakukan..."></x-form.textarea>
                            </x-form.field>

                            <div class="flex items-center justify-end">
                                <x-form.button type="submit" variant="primary" size="sm" icon="save" loading-target="simpanTindakLanjut">
                                    Simpan Tindak Lanjut
                                </x-form.button>
                            </div>
                        </div>
                    </section>
                </form>
            </div>

            <div class="lg:col-span-7">
                <section class="{{ $panel }}">
                    <div class="{{ $panelHead }}">
                        <div class="min-w-0">
                            <h2 class="{{ $panelTitle }}">Riwayat Tindak Lanjut</h2>
                            <p class="{{ $panelSub }} mt-0.5">Catatan terbaru ditampilkan lebih dulu.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10.5px] font-semibold {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ $jumlahTindakLanjut }}</span>
                    </div>
                    <div class="px-4 py-4">
                        @forelse($laporan->tindakLanjut as $item)
                            @php
                                $tMeta = $tindakLanjutStatus[$item->status] ?? $tindakLanjutStatus['proses'];
                            @endphp
                            <div wire:key="tindaklanjut-{{ $item->id }}" class="relative pb-5 pl-5 border-l last:pb-0 last:border-transparent {{ $hp ? 'border-gray-200' : 'border-slate-200' }}">
                                <span class="absolute -left-[5px] top-1 w-2.5 h-2.5 rounded-full ring-4 ring-white {{ $item->status === 'selesai' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>

                                <div class="rounded-lg border p-3.5 {{ $hp ? 'border-gray-200/90 bg-white' : 'border-slate-200/80 bg-white' }}">
                                    <div class="flex items-start justify-between gap-2 flex-wrap">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ $inisial($item->petugas) }}</span>
                                            <div class="min-w-0">
                                                <p class="{{ $value }} truncate">{{ $item->petugas }}</p>
                                                <p class="{{ $muted }}">{{ $item->tanggal?->translatedFormat('d M Y') }} • {{ $item->dibuat_pada?->locale('id')->diffForHumans() }}</p>
                                            </div>
                                        </div>
                                        <x-ui.badge :variant="$tMeta['variant']" size="sm" dot>{{ $tMeta['label'] }}</x-ui.badge>
                                    </div>

                                    @if($item->disposisi)
                                        <span class="mt-2 inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10.5px] font-medium {{ $hp ? 'bg-gray-50 text-hpanel-muted border-gray-200' : 'bg-slate-50 text-slate-500 border-slate-200' }}">
                                            <i data-lucide="corner-down-right" class="w-3 h-3"></i>
                                            Terkait disposisi kepada {{ $item->disposisi->ke_nama }}
                                        </span>
                                    @endif

                                    <div class="mt-2.5">
                                        <p class="{{ $label }} mb-0.5">Tindakan</p>
                                        <p class="text-[12px] leading-relaxed whitespace-pre-line {{ $hp ? 'text-hpanel-text' : 'text-slate-600' }}">{{ $item->isi }}</p>
                                    </div>

                                    @if($item->hasil)
                                        <div class="mt-2.5 rounded-lg border px-2.5 py-2 {{ $hp ? 'border-gray-200/90 bg-gray-50/60' : 'border-slate-200/80 bg-slate-50/70' }}">
                                            <p class="{{ $label }} mb-0.5">Hasil</p>
                                            <p class="text-[11.5px] leading-relaxed whitespace-pre-line {{ $hp ? 'text-hpanel-text' : 'text-slate-600' }}">{{ $item->hasil }}</p>
                                        </div>
                                    @endif

                                    <div class="mt-2.5 pt-2.5 border-t flex items-center justify-between gap-2 {{ $hp ? 'border-gray-100' : 'border-slate-100' }}">
                                        <label class="inline-flex items-center gap-1.5">
                                            <span class="sr-only">Ubah status tindak lanjut</span>
                                            <select
                                                wire:change="ubahStatusTindakLanjut('{{ $item->id }}', $event.target.value)"
                                                class="{{ $tinySelect }}"
                                            >
                                                @foreach($tindakLanjutStatus as $key => $opt)
                                                    <option value="{{ $key }}" @selected($item->status === $key)>{{ $opt['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </label>

                                        <button
                                            type="button"
                                            wire:click="hapusTindakLanjut('{{ $item->id }}')"
                                            wire:confirm="Hapus catatan tindak lanjut ini?"
                                            class="{{ $iconDanger }}"
                                            title="Hapus tindak lanjut"
                                            aria-label="Hapus catatan tindak lanjut"
                                        >
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center">
                                <div class="w-10 h-10 mx-auto rounded-full flex items-center justify-center mb-2.5 {{ $hp ? 'bg-gray-100 text-gray-400' : 'bg-slate-100 text-slate-400' }}">
                                    <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                                </div>
                                <p class="text-[12.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">Belum ada tindak lanjut</p>
                                <p class="text-[11px] mt-0.5 {{ $hp ? 'text-hpanel-muted' : 'text-slate-400 font-medium' }}">Catat kegiatan penanganan pada formulir di samping.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    @endif
</div>
