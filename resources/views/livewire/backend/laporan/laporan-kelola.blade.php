@php
    $hp = \App\Support\TemaPanel::hostinger();
    $statusMeta = \App\Livewire\Backend\Laporan\LaporanKelola::STATUS;
    $badgeTone = [
        'baru' => 'bg-sky-50 text-sky-700 border-sky-200/80',
        'diproses' => 'bg-amber-50 text-amber-700 border-amber-200/80',
        'diterbitkan' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200/80',
    ];
    $filterAktif = $statusDipilih !== 'Semua' || $kategoriDipilih !== 'Semua' || $wilayahDipilih !== 'Semua' || $cari !== '' || $hanyaTerlambat;

    // Shared surface classes (flat, compact)
    $panel = $hp ? 'bg-white border border-gray-200/90 rounded-2xl' : 'bg-white border border-slate-200/80 rounded-2xl';
    $panelHead = 'flex flex-wrap items-center justify-between gap-2 px-4 py-3 border-b ' . ($hp ? 'border-gray-100' : 'border-slate-100');
    $panelTitle = $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-[12.5px] font-bold text-slate-900';
    $label = $hp ? 'text-[10.5px] font-medium uppercase tracking-wide text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400';
    $labelKpi = $hp ? 'text-[10.5px] font-medium uppercase tracking-wide text-hpanel-muted' : 'text-[10px] font-bold uppercase tracking-wider text-slate-400';
    $labelKolom = $hp ? 'text-[10px] font-medium uppercase tracking-wide text-hpanel-muted' : 'text-[9.5px] font-bold uppercase tracking-wider text-slate-400';
    $value = $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-semibold text-slate-800';
    $muted = $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10.5px] font-medium text-slate-400';
    $textBtn = $hp
        ? 'inline-flex items-center gap-1 rounded text-[11.5px] font-semibold text-hpanel-purple hover:text-hpanel-purpleHover hover:underline transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-hpanel-purple/40'
        : 'inline-flex items-center gap-1 rounded text-[11px] font-bold text-[#0049B8] hover:text-[#003a94] hover:underline transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0049B8]';
    $select = $hp
        ? 'h-8 pl-2.5 pr-6 bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] font-medium focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 cursor-pointer'
        : 'h-8 pl-2.5 pr-6 bg-white border border-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] cursor-pointer';
    $btnSecondary = $hp
        ? 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-white border border-gray-200/90 text-hpanel-purple text-[12px] font-semibold hover:bg-gray-50 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 focus-visible:ring-hpanel-purple/40'
        : 'inline-flex items-center justify-center gap-1.5 h-8 px-3 rounded-lg bg-white border border-slate-200 text-[#0049B8] text-[11px] font-bold hover:bg-slate-50 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 focus-visible:ring-[#0049B8]';
    $iconBtn = $hp
        ? 'w-7 h-7 inline-flex items-center justify-center rounded-md border border-gray-200 bg-white text-gray-400 hover:text-hpanel-purple hover:border-hpanel-purple/40 hover:bg-gray-50 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-hpanel-purple/40'
        : 'w-7 h-7 inline-flex items-center justify-center rounded-md border border-slate-200 bg-white text-slate-400 hover:text-[#0049B8] hover:border-[#0049B8]/30 hover:bg-slate-50 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0049B8]';
    $chipNetral = $hp
        ? 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-medium bg-gray-100 text-gray-600'
        : 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9.5px] font-bold uppercase tracking-wider bg-slate-100 text-slate-500';
    $chipAmber = $hp
        ? 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200/70'
        : 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9.5px] font-black uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200/80';
    $chipFilter = $hp
        ? 'inline-flex items-center gap-1.5 pl-2 pr-1 py-0.5 rounded-md border border-gray-200/90 bg-white text-[10.5px] font-semibold text-hpanel-text'
        : 'inline-flex items-center gap-1.5 pl-2 pr-1 py-0.5 rounded-md border border-slate-200 bg-white text-[10px] font-bold text-slate-700';
    $chipFilterAmber = $hp
        ? 'inline-flex items-center gap-1.5 pl-2 pr-1 py-0.5 rounded-md border border-amber-200/80 bg-amber-50 text-[10.5px] font-semibold text-amber-700'
        : 'inline-flex items-center gap-1.5 pl-2 pr-1 py-0.5 rounded-md border border-amber-200 bg-amber-50 text-[10px] font-bold text-amber-700';
    $chipHapus = $hp
        ? 'inline-flex items-center justify-center w-4 h-4 rounded text-gray-400 hover:text-hpanel-purple hover:bg-gray-100 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-hpanel-purple/40'
        : 'inline-flex items-center justify-center w-4 h-4 rounded text-slate-400 hover:text-[#0049B8] hover:bg-slate-100 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0049B8]/40';

    // KPI status cards payload
    $toneTile = [
        'baru' => 'bg-sky-50 text-sky-600 border-sky-200/70',
        'diproses' => 'bg-amber-50 text-amber-600 border-amber-200/70',
        'diterbitkan' => 'bg-emerald-50 text-emerald-600 border-emerald-200/70',
        'ditolak' => 'bg-rose-50 text-rose-600 border-rose-200/70',
    ];
    $toneBar = [
        'baru' => 'bg-sky-500',
        'diproses' => 'bg-amber-500',
        'diterbitkan' => 'bg-emerald-500',
        'ditolak' => 'bg-rose-500',
    ];
    $kartuStatus = [
        ['key' => 'Semua', 'label' => 'Semua', 'icon' => 'layers', 'jumlah' => (int) $totalLaporan, 'tone' => null, 'bar' => null, 'dot' => ''],
    ];
    foreach ($statusMeta as $key => $meta) {
        $kartuStatus[] = [
            'key' => $key,
            'label' => $meta['label'],
            'icon' => $meta['icon'],
            'jumlah' => (int) ($statusCounts[$key] ?? 0),
            'tone' => $toneTile[$key] ?? $toneTile['baru'],
            'bar' => $toneBar[$key] ?? $toneBar['baru'],
            'dot' => $meta['dot'],
        ];
    }
    $gayaKpiAktif = 'border-color: var(--cms-primary); box-shadow: 0 0 0 1px var(--cms-primary), 0 0 0 4px color-mix(in srgb, var(--cms-primary) 12%, transparent);';

    $inisialDari = function (?string $nama): string {
        $kata = preg_split('/\s+/', trim((string) $nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $hasil = '';
        foreach (array_slice($kata, 0, 2) as $potong) {
            $hasil .= \Illuminate\Support\Str::substr($potong, 0, 1);
        }

        return \Illuminate\Support\Str::upper($hasil) ?: '?';
    };
@endphp

<div class="space-y-4 sm:space-y-5">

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
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]' }}" @if(!$hp) style="background-color: var(--cms-primary);" @endif></span>
                <span class="text-[10px] uppercase tracking-wider {{ $hp ? 'font-medium text-hpanel-muted' : 'font-bold text-slate-400' }}">Pusat Laporan</span>
            </div>
            <h1 class="mt-1 {{ $hp ? 'text-[20px] sm:text-[22px] font-bold text-hpanel-text tracking-tight leading-snug' : 'text-[19px] sm:text-[21px] font-black text-slate-900 tracking-tight leading-snug' }}">
                Laporan Warga
            </h1>
            <p class="mt-1 {{ $muted }}">{{ $tabAktif === 'bot' ? 'Pantau percakapan WhatsApp warga dan atur bot laporan otomatis.' : 'Pantau, filter, dan tindak lanjuti laporan jurnalisme warga dari halaman Lapor Jabar.' }}</p>
            @if($tabAktif === 'laporan')
                <p class="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 {{ $muted }}">
                    <span>Total {{ number_format($totalLaporan) }} laporan</span>
                    <span aria-hidden="true">&bull;</span>
                    <span>{{ number_format($jumlahHariIni) }} masuk hari ini</span>
                </p>
            @endif
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <a href="{{ route('admin.laporan.kategori') }}" wire:navigate class="{{ $btnSecondary }} flex-1 sm:flex-none">
                <i data-lucide="tags" class="w-3.5 h-3.5"></i>
                <span>Kelola Kategori</span>
            </a>
            <a href="{{ route('lapor') }}" target="_blank" rel="noopener" class="{{ $btnSecondary }} flex-1 sm:flex-none">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                <span>Halaman Publik</span>
            </a>
        </div>
    </div>

    {{-- ================= TAB HALAMAN ================= --}}
    <div class="{{ $hp ? 'border-b border-gray-200' : 'border-b border-slate-200' }}">
        <nav class="flex items-center gap-5 sm:gap-6 -mb-px overflow-x-auto scrollbar-none" aria-label="Bagian laporan">
            <button
                type="button"
                wire:click="setTab('laporan')"
                aria-current="{{ $tabAktif === 'laporan' ? 'true' : 'false' }}"
                class="inline-flex items-center gap-1.5 border-b-2 border-transparent pb-2.5 pt-1 text-[12.5px] font-semibold whitespace-nowrap transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $tabAktif === 'laporan' ? ($hp ? 'text-hpanel-purple border-hpanel-purple focus-visible:ring-hpanel-purple/40' : 'focus-visible:ring-[#0049B8]') : ($hp ? 'text-gray-500 hover:text-hpanel-text focus-visible:ring-hpanel-purple/40' : 'text-slate-500 hover:text-slate-800 focus-visible:ring-[#0049B8]') }}"
                @if(!$hp && $tabAktif === 'laporan') style="color: var(--cms-primary); border-color: var(--cms-primary);" @endif
            >
                <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
                <span>Daftar Laporan</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ number_format($totalLaporan) }}</span>
            </button>
            <button
                type="button"
                wire:click="setTab('bot')"
                aria-current="{{ $tabAktif === 'bot' ? 'true' : 'false' }}"
                class="inline-flex items-center gap-1.5 border-b-2 border-transparent pb-2.5 pt-1 text-[12.5px] font-semibold whitespace-nowrap transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $tabAktif === 'bot' ? ($hp ? 'text-hpanel-purple border-hpanel-purple focus-visible:ring-hpanel-purple/40' : 'focus-visible:ring-[#0049B8]') : ($hp ? 'text-gray-500 hover:text-hpanel-text focus-visible:ring-hpanel-purple/40' : 'text-slate-500 hover:text-slate-800 focus-visible:ring-[#0049B8]') }}"
                @if(!$hp && $tabAktif === 'bot') style="color: var(--cms-primary); border-color: var(--cms-primary);" @endif
            >
                <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                <span>Bot WhatsApp</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ number_format($jumlahChatAktif) }}</span>
            </button>
        </nav>
    </div>

    @if($tabAktif === 'laporan')
    {{-- ================= KPI STATUS ================= --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-2.5 sm:gap-3">
        @foreach($kartuStatus as $item)
            @php
                $isAksen = $item['key'] === 'Semua';
                $persen = $totalLaporan > 0 ? (int) round($item['jumlah'] / $totalLaporan * 100) : 0;
                $aktif = $statusDipilih === $item['key'];
                $tile = $isAksen ? ($hp ? 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/20' : 'bg-blue-50 text-[#0049B8] border-blue-100') : $item['tone'];
                $bar = $isAksen ? ($hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]') : $item['bar'];
                $dot = $isAksen ? ($hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]') : $item['dot'];
                $gayaTile = $isAksen && !$hp ? 'background-color: color-mix(in srgb, var(--cms-primary) 9%, #fff); border-color: color-mix(in srgb, var(--cms-primary) 18%, #fff); color: var(--cms-primary);' : '';
                $gayaBar = $isAksen && !$hp ? 'background-color: var(--cms-primary);' : '';
                $kelasKpi = 'w-full text-left rounded-2xl border p-3.5 transition-all cursor-pointer focus-visible:ring-2 ' . ($isAksen ? 'col-span-2 sm:col-span-1 ' : '') . ($aktif
                    ? ($hp ? 'border-hpanel-purple/40 ring-2 ring-hpanel-purple/15 bg-hpanel-purpleLight/40 focus-visible:ring-hpanel-purple focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-hpanel-purple' : 'bg-white focus-visible:ring-[#0049B8] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--cms-primary)]')
                    : ($hp ? 'bg-white border-gray-200/90 hover:border-hpanel-purple/30 hover:bg-hpanel-purpleLight/20 focus-visible:ring-hpanel-purple/30 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-hpanel-purple' : 'bg-white border-slate-200/80 hover:border-[#0049B8]/30 hover:bg-[#0049B8]/[0.03] focus-visible:ring-[#0049B8] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--cms-primary)]'));
            @endphp
            <button
                type="button"
                wire:click="setFilterStatus('{{ $item['key'] }}')"
                aria-pressed="{{ $aktif ? 'true' : 'false' }}"
                aria-label="Filter status {{ $item['label'] }}, {{ number_format($item['jumlah']) }} laporan"
                class="{{ $kelasKpi }}"
                @if(!$hp && $aktif) style="{{ $gayaKpiAktif }}" @endif
            >
                <div class="flex items-start justify-between gap-2">
                    <span class="{{ $labelKpi }} truncate">{{ $item['label'] }}</span>
                    <span class="w-7 h-7 rounded-lg border flex items-center justify-center shrink-0 {{ $tile }}" @if($gayaTile !== '') style="{{ $gayaTile }}" @endif>
                        <i data-lucide="{{ $item['icon'] }}" class="w-3.5 h-3.5"></i>
                    </span>
                </div>
                <div class="mt-2 {{ $hp ? 'text-[22px] font-semibold text-hpanel-text' : 'text-[23px] font-bold text-slate-900' }} tracking-tight leading-none tabular-nums">{{ number_format($item['jumlah']) }}</div>
                <div class="mt-2.5 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dot }}" @if($gayaBar !== '') style="{{ $gayaBar }}" @endif></span>
                    <span class="{{ $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10px] font-medium text-slate-400' }}">{{ $isAksen ? 'Total keseluruhan' : $persen . '% dari total' }}</span>
                </div>
                <div class="mt-2 h-[3px] w-full rounded-full overflow-hidden {{ $hp ? 'bg-gray-100' : 'bg-slate-100' }}">
                    <span class="block h-full rounded-full {{ $bar }}" style="width: {{ $persen }}%; @if($gayaBar !== '') {{ $gayaBar }} @endif"></span>
                </div>
            </button>
        @endforeach
    </div>

    {{-- ================= PERINGATAN TERLAMBAT ================= --}}
    @if($jumlahTerlambat > 0 && !$hanyaTerlambat)
        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-amber-200/80 bg-amber-50/70 px-3 py-2.5">
            <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i>
            <p class="flex-1 min-w-0 {{ $hp ? 'text-[12px] font-medium text-amber-700' : 'text-[11.5px] font-semibold text-amber-800' }}">
                {{ $jumlahTerlambat }} laporan baru belum ditangani lebih dari 3 hari.
            </p>
            <button
                type="button"
                wire:click="tampilkanTerlambat"
                class="inline-flex items-center gap-1 rounded-md px-1.5 py-1 text-[11px] font-bold text-amber-800 hover:text-amber-900 hover:bg-amber-100/70 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/70"
            >
                <span>Tampilkan</span>
                <i data-lucide="arrow-right" class="w-3 h-3"></i>
            </button>
        </div>
    @endif

    {{-- ================= DAFTAR LAPORAN ================= --}}
    <div class="{{ $panel }} overflow-hidden">
        <div class="{{ $panelHead }}">
            <div class="flex items-center gap-2 min-w-0 flex-wrap">
                <i data-lucide="inbox" class="w-4 h-4 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                <h2 class="{{ $panelTitle }}">Daftar Laporan</h2>
                <span class="{{ $chipNetral }}">{{ number_format($laporanList->total()) }} laporan</span>
            </div>
            @if($filterAktif)
                <button type="button" wire:click="resetSemuaFilter" class="{{ $textBtn }}">
                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                    <span>Reset filter</span>
                </button>
            @endif
        </div>

        {{-- Toolbar: pencarian & filter --}}
        <div class="flex flex-col lg:flex-row lg:items-center gap-2 px-4 py-2.5 border-b {{ $hp ? 'border-gray-100' : 'border-slate-100' }}">
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 pointer-events-none {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="cari"
                    placeholder="Cari nomor laporan, judul, pelapor, lokasi, wilayah..."
                    aria-label="Cari laporan"
                    class="w-full h-8 pl-8 pr-8 {{ $hp ? 'bg-white border border-gray-200/90 text-hpanel-text rounded-lg text-[12px] focus:outline-none focus:border-hpanel-purple focus:ring-2 focus:ring-hpanel-purple/10 placeholder:text-gray-400' : 'bg-white border border-slate-200 text-slate-800 rounded-lg text-[11.5px] font-medium focus:outline-none focus:ring-2 focus:ring-[#0049B8]/20 focus:border-[#0049B8] placeholder:text-slate-400' }} transition-all"
                >
                <div wire:loading wire:target="cari" class="absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none">
                    <svg class="animate-spin h-3.5 w-3.5 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                @if($cari !== '')
                    <button
                        type="button"
                        wire:click="$set('cari', '')"
                        wire:loading.remove
                        wire:target="cari"
                        class="absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded-md transition-colors cursor-pointer {{ $hp ? 'text-gray-400 hover:text-hpanel-text hover:bg-gray-100 focus-visible:ring-hpanel-purple/40' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-100 focus-visible:ring-[#0049B8]' }} focus-visible:outline-none focus-visible:ring-2"
                        title="Hapus pencarian"
                        aria-label="Hapus pencarian"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                @endif
            </div>

            <div class="flex items-center gap-1.5 overflow-x-auto scrollbar-none shrink-0 -mx-1 px-1 lg:mx-0 lg:px-0">
                <select wire:model.live="kategoriDipilih" class="{{ $select }}" aria-label="Filter kategori">
                    <option value="Semua">Semua Kategori</option>
                    @foreach($kategoriMeta as $key => $labelKategori)
                        <option value="{{ $key }}">{{ $labelKategori }}</option>
                    @endforeach
                </select>

                <select wire:model.live="wilayahDipilih" class="{{ $select }}" aria-label="Filter wilayah">
                    <option value="Semua">Semua Wilayah</option>
                    @foreach($wilayahList as $wilayah)
                        <option value="{{ $wilayah }}">{{ $wilayah }}</option>
                    @endforeach
                </select>

                <select wire:model.live="sortDirection" class="{{ $select }}" aria-label="Urutan data">
                    <option value="desc">Terbaru</option>
                    <option value="asc">Terlama</option>
                </select>

                <select wire:model.live="perPage" class="{{ $select }}" aria-label="Jumlah per halaman">
                    <option value="15">15 / hal</option>
                    <option value="25">25 / hal</option>
                    <option value="50">50 / hal</option>
                </select>
            </div>
        </div>

        {{-- Chip filter aktif --}}
        @if($filterAktif)
            <div class="flex flex-wrap items-center gap-1.5 px-4 py-2 border-b {{ $hp ? 'border-gray-100 bg-gray-50/40' : 'border-slate-100 bg-slate-50/40' }}">
                <span class="{{ $labelKolom }} inline-flex items-center gap-1 mr-0.5">
                    <i data-lucide="filter" class="w-3 h-3"></i>
                    Filter aktif
                </span>

                @if($statusDipilih !== 'Semua')
                    <span class="{{ $chipFilter }}">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $statusMeta[$statusDipilih]['dot'] ?? 'bg-slate-400' }}"></span>
                        <span class="truncate max-w-[140px]">{{ $statusMeta[$statusDipilih]['label'] ?? $statusDipilih }}</span>
                        <button type="button" wire:click="setFilterStatus('Semua')" class="{{ $chipHapus }}" aria-label="Hapus filter status" title="Hapus filter status">
                            <i data-lucide="x" class="w-3 h-3"></i>
                        </button>
                    </span>
                @endif

                @if($hanyaTerlambat)
                    <span class="{{ $chipFilterAmber }}">
                        <i data-lucide="clock" class="w-3 h-3 shrink-0"></i>
                        <span class="truncate max-w-[140px]">Terlambat &gt; 3 hari</span>
                        <button type="button" wire:click="hapusFilterTerlambat" class="{{ $chipHapus }}" aria-label="Hapus filter terlambat" title="Hapus filter terlambat">
                            <i data-lucide="x" class="w-3 h-3"></i>
                        </button>
                    </span>
                @endif

                @if($kategoriDipilih !== 'Semua')
                    <span class="{{ $chipFilter }}">
                        <i data-lucide="tag" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                        <span class="truncate max-w-[160px]">{{ $kategoriMeta[$kategoriDipilih] ?? $kategoriDipilih }}</span>
                        <button type="button" wire:click="$set('kategoriDipilih', 'Semua')" class="{{ $chipHapus }}" aria-label="Hapus filter kategori" title="Hapus filter kategori">
                            <i data-lucide="x" class="w-3 h-3"></i>
                        </button>
                    </span>
                @endif

                @if($wilayahDipilih !== 'Semua')
                    <span class="{{ $chipFilter }}">
                        <i data-lucide="map-pin" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                        <span class="truncate max-w-[160px]">{{ $wilayahDipilih }}</span>
                        <button type="button" wire:click="$set('wilayahDipilih', 'Semua')" class="{{ $chipHapus }}" aria-label="Hapus filter wilayah" title="Hapus filter wilayah">
                            <i data-lucide="x" class="w-3 h-3"></i>
                        </button>
                    </span>
                @endif

                @if($cari !== '')
                    <span class="{{ $chipFilter }}">
                        <i data-lucide="search" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                        <span class="truncate max-w-[180px]">&ldquo;{{ \Illuminate\Support\Str::limit($cari, 24) }}&rdquo;</span>
                        <button type="button" wire:click="$set('cari', '')" class="{{ $chipHapus }}" aria-label="Hapus pencarian" title="Hapus pencarian">
                            <i data-lucide="x" class="w-3 h-3"></i>
                        </button>
                    </span>
                @endif
            </div>
        @endif

        {{-- Indikator proses filter --}}
        <div wire:loading wire:target="cari,statusDipilih,kategoriDipilih,wilayahDipilih,hanyaTerlambat,perPage,sortDirection,setFilterStatus,resetSemuaFilter,tampilkanTerlambat,hapusFilterTerlambat" aria-hidden="true" class="h-0.5 w-full animate-pulse {{ $hp ? 'bg-hpanel-purple' : 'bg-[#0049B8]' }}" @if(!$hp) style="background-color: var(--cms-primary);" @endif></div>

        {{-- Header kolom (desktop) --}}
        @if($laporanList->isNotEmpty())
            <div class="hidden lg:grid lg:grid-cols-[minmax(0,1fr)_180px_130px_auto] gap-x-4 items-center px-4 py-2 border-b {{ $hp ? 'bg-gray-50/70 border-gray-100' : 'bg-slate-50/60 border-slate-100' }}">
                <span class="{{ $labelKolom }}">Laporan</span>
                <span class="{{ $labelKolom }}">Pelapor</span>
                <span class="{{ $labelKolom }}">Kejadian</span>
                <span class="{{ $labelKolom }} text-right">Status</span>
            </div>
        @endif

        <div wire:loading.class="opacity-60 pointer-events-none" wire:target="cari,statusDipilih,kategoriDipilih,wilayahDipilih,hanyaTerlambat,perPage,sortDirection,setFilterStatus,resetSemuaFilter,tampilkanTerlambat,hapusFilterTerlambat" class="divide-y transition-opacity {{ $hp ? 'divide-gray-100' : 'divide-slate-100' }}">
            @forelse($laporanList as $laporan)
                @php
                    $meta = $statusMeta[$laporan->status] ?? $statusMeta['baru'];
                    $tone = $badgeTone[$laporan->status] ?? $badgeTone['baru'];
                    $dibuatWib = \Carbon\Carbon::parse($laporan->dibuat_pada)->timezone('Asia/Jakarta');
                    $umur = (int) $dibuatWib->copy()->startOfDay()->diffInDays(now('Asia/Jakarta')->startOfDay());
                    $waDigits = $laporan->telepon ? preg_replace('/[^0-9]/', '', $laporan->telepon) : null;
                    if ($waDigits && str_starts_with($waDigits, '0')) {
                        $waDigits = '62' . substr($waDigits, 1);
                    } elseif ($waDigits && str_starts_with($waDigits, '8')) {
                        $waDigits = '62' . $waDigits;
                    }
                @endphp

                <div wire:key="row-laporan-{{ $laporan->id }}" class="group px-4 py-3.5 transition-colors {{ $hp ? 'hover:bg-gray-50/70' : 'hover:bg-slate-50/70' }}">
                    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_180px_130px_auto] gap-x-4 gap-y-3 lg:gap-y-0 items-start">

                        {{-- Laporan --}}
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="inline-flex items-center h-5 px-1.5 rounded-md font-mono text-[10px] tracking-wide {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-500' }}">{{ $laporan->nomor_laporan }}</span>
                                @if($laporan->sumber === 'whatsapp')
                                    <span class="{{ $hp ? 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9.5px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200/80' }}">
                                        <i data-lucide="message-circle" class="w-2.5 h-2.5"></i> WhatsApp
                                    </span>
                                @endif
                                @if($laporan->sembunyikan_identitas)
                                    <span class="{{ $chipAmber }}">
                                        <i data-lucide="eye-off" class="w-2.5 h-2.5"></i> Anonim
                                    </span>
                                @endif
                                @if($laporan->status === 'baru' && $umur > 3)
                                    <span class="{{ $chipAmber }}">
                                        <i data-lucide="clock" class="w-2.5 h-2.5"></i> {{ $umur }} hari belum ditangani
                                    </span>
                                @endif
                            </div>
                            <a
                                href="{{ route('admin.laporan.detail', $laporan->id) }}"
                                wire:navigate
                                class="mt-1.5 block rounded text-[13px] leading-snug line-clamp-2 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $hp ? 'font-semibold text-hpanel-text hover:text-hpanel-purple focus-visible:ring-hpanel-purple/40' : 'font-semibold text-slate-900 hover:text-[#0049B8] focus-visible:ring-[#0049B8]' }}"
                            >
                                {{ $laporan->judul }}
                            </a>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 {{ $muted }}">
                                <span class="{{ $chipNetral }}">
                                    <i data-lucide="tag" class="w-2.5 h-2.5"></i>
                                    {{ $kategoriMeta[$laporan->kategori] ?? $laporan->kategori }}
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <i data-lucide="map-pin" class="w-2.5 h-2.5 {{ $hp ? 'text-gray-400' : 'text-[#0049B8]' }}"></i>
                                    {{ $laporan->wilayah }}
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <i data-lucide="clock" class="w-2.5 h-2.5"></i>
                                    Masuk {{ $dibuatWib->translatedFormat('d M Y • H:i') }} WIB
                                </span>
                            </div>
                        </div>

                        {{-- Pelapor --}}
                        <div class="min-w-0">
                            <p class="{{ $label }} lg:hidden">Pelapor</p>
                            <div class="mt-0.5 lg:mt-0 flex items-center gap-2 min-w-0">
                                <span
                                    class="w-8 h-8 rounded-full border flex items-center justify-center shrink-0 {{ $laporan->sembunyikan_identitas ? ($hp ? 'bg-gray-50 border-gray-200 text-gray-400' : 'bg-slate-50 border-slate-200 text-slate-400') : ($hp ? 'bg-hpanel-purpleLight border-hpanel-purple/20 text-hpanel-purple' : 'bg-blue-50 border-blue-100 text-[#0049B8]') }}"
                                    @if(!$hp && !$laporan->sembunyikan_identitas) style="background-color: color-mix(in srgb, var(--cms-primary) 8%, #fff); border-color: color-mix(in srgb, var(--cms-primary) 18%, #fff); color: var(--cms-primary);" @endif
                                    aria-hidden="true"
                                >
                                    @if($laporan->sembunyikan_identitas)
                                        <i data-lucide="eye-off" class="w-3.5 h-3.5"></i>
                                    @else
                                        <span class="text-[10px] font-bold tracking-wide">{{ $inisialDari($laporan->nama_pelapor) }}</span>
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[12px] font-semibold truncate {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $laporan->nama_pelapor }}</p>
                                    <p class="flex items-center gap-1.5 min-w-0 {{ $muted }}">
                                        <span class="truncate">{{ $laporan->telepon ?: ($laporan->email ?: 'Kontak tidak diisi') }}</span>
                                        @if($waDigits)
                                            <a
                                                href="https://wa.me/{{ $waDigits }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="shrink-0 inline-flex items-center justify-center w-4 h-4 rounded text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                                title="Hubungi via WhatsApp"
                                                aria-label="Hubungi {{ $laporan->nama_pelapor }} via WhatsApp"
                                            >
                                                <i data-lucide="message-circle" class="w-3 h-3"></i>
                                            </a>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Kejadian --}}
                        <div class="min-w-0">
                            <p class="{{ $label }} lg:hidden">Kejadian</p>
                            <p class="mt-0.5 lg:mt-0 {{ $value }} tracking-tight">
                                {{ $laporan->tanggal_kejadian ? $laporan->tanggal_kejadian->translatedFormat('d M Y') : '-' }}
                            </p>
                            <p class="mt-0.5 {{ $muted }}">{{ $umur === 0 ? 'Masuk hari ini' : $umur . ' hari sejak masuk' }}</p>
                        </div>

                        {{-- Status & aksi --}}
                        <div class="flex flex-wrap items-center gap-1.5 lg:justify-end">
                            <p class="{{ $label }} w-full lg:hidden">Status</p>
                            <div
                                x-data="{
                                    buka: false,
                                    top: 0,
                                    left: 0,
                                    toggle() {
                                        if (this.buka) { this.buka = false; return; }
                                        const r = this.$refs.trigger.getBoundingClientRect();
                                        const w = 176, h = 132;
                                        this.left = Math.min(Math.max(8, r.right - w), window.innerWidth - w - 8);
                                        this.top = (r.bottom + 6 + h > window.innerHeight - 8)
                                            ? Math.max(8, r.top - h - 6)
                                            : r.bottom + 6;
                                        this.buka = true;
                                    },
                                }"
                                class="relative inline-block text-left"
                                @scroll.window.capture="buka = false"
                                @resize.window="buka = false"
                                @keydown.escape.window="buka = false"
                            >
                                <button
                                    type="button"
                                    x-ref="trigger"
                                    @click="toggle()"
                                    class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded-full border text-[10.5px] font-semibold transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 {{ $tone }} {{ $hp ? 'hover:border-hpanel-purple/40 focus-visible:ring-hpanel-purple/40' : 'hover:border-[#0049B8]/40 focus-visible:ring-[#0049B8]' }}"
                                    aria-haspopup="menu"
                                    :aria-expanded="buka"
                                    aria-label="Ubah status laporan, saat ini {{ $meta['label'] }}"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot'] }}"></span>
                                    {{ $meta['label'] }}
                                    <i data-lucide="chevron-down" class="w-3 h-3 opacity-60"></i>
                                </button>

                                <template x-teleport="body">
                                    <div
                                        x-show="buka"
                                        x-cloak
                                        x-transition
                                        role="menu"
                                        @click.outside="buka = false"
                                        :style="`position: fixed; top: ${top}px; left: ${left}px; width: 11rem;`"
                                        class="z-[100] p-1 {{ $hp ? 'rounded-xl bg-white border border-gray-200 shadow-lg' : 'rounded-xl bg-white border border-slate-200 shadow-lg' }}"
                                    >
                                        @foreach($statusMeta as $key => $item)
                                            <button
                                                type="button"
                                                role="menuitemradio"
                                                aria-checked="{{ $key === $laporan->status ? 'true' : 'false' }}"
                                                wire:click="ubahStatus('{{ $laporan->id }}', '{{ $key }}')"
                                                @click="buka = false"
                                                class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[11.5px] font-medium transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset {{ $key === $laporan->status ? ($hp ? 'bg-hpanel-purpleLight text-hpanel-purple' : 'bg-slate-100 text-[#0049B8]') : ($hp ? 'text-hpanel-text hover:bg-gray-50' : 'text-slate-600 hover:bg-slate-50') }} {{ $hp ? 'focus-visible:ring-hpanel-purple/40' : 'focus-visible:ring-[#0049B8]' }}"
                                            >
                                                <span class="w-1.5 h-1.5 rounded-full {{ $item['dot'] }} shrink-0"></span>
                                                <span class="flex-1 text-left">{{ $item['label'] }}</span>
                                                @if($key === $laporan->status)
                                                    <i data-lucide="check" class="w-3 h-3"></i>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                </template>
                            </div>

                            <a
                                href="{{ route('admin.laporan.detail', $laporan->id) }}"
                                wire:navigate
                                class="{{ $iconBtn }}"
                                title="Lihat detail laporan"
                                aria-label="Lihat detail laporan {{ $laporan->nomor_laporan }}"
                            >
                                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-6 py-14 text-center">
                    <div class="w-12 h-12 rounded-2xl mx-auto flex items-center justify-center border {{ $hp ? 'bg-gray-50 border-gray-200 text-gray-400' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                        <i data-lucide="megaphone" class="w-5 h-5"></i>
                    </div>
                    <h3 class="mt-3 {{ $hp ? 'text-[13px] font-semibold text-hpanel-text' : 'text-sm font-bold text-slate-900' }}">
                        {{ $filterAktif ? 'Tidak ada laporan yang cocok' : 'Belum ada laporan warga' }}
                    </h3>
                    <p class="mt-1 {{ $muted }} max-w-sm mx-auto">
                        {{ $cari !== ''
                            ? 'Tidak ada laporan yang cocok dengan pencarian “' . $cari . '”. Coba kata kunci lain atau reset filter.'
                            : ($filterAktif ? 'Sesuaikan kata kunci atau filter yang dipilih untuk menemukan laporan.' : 'Laporan yang dikirim melalui halaman Lapor Jabar akan muncul di sini.') }}
                    </p>
                    @if($filterAktif)
                        <button type="button" wire:click="resetSemuaFilter" class="mt-3 {{ $btnSecondary }}">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>Reset semua filter</span>
                        </button>
                    @endif
                </div>
            @endforelse
        </div>

        @if($laporanList->hasPages())
            <div class="px-4 py-3 border-t {{ $hp ? 'border-gray-100' : 'border-slate-100 bg-slate-50/50' }}">
                {{ $laporanList->links() }}
            </div>
        @endif
    </div>
    @else
        <livewire:backend.laporan.laporan-bot-whatsapp />
    @endif
</div>
