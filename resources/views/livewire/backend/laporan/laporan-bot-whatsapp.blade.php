@php
    $hp = \App\Support\TemaPanel::hostinger();
    $statusMeta = \App\Livewire\Backend\Laporan\LaporanBotWhatsapp::STATUS;

    // ===== Shared surface classes (flat hairline, compact) =====
    $panel = $hp ? 'bg-white border border-gray-200/90 rounded-xl' : 'bg-white border border-slate-200/80 rounded-xl';
    $label = $hp ? 'text-[10.5px] font-medium uppercase tracking-wide text-hpanel-muted' : 'text-[9.5px] font-black uppercase tracking-wider text-slate-400';
    $value = $hp ? 'text-[12.5px] font-medium text-hpanel-text' : 'text-xs font-semibold text-slate-800';
    $muted = $hp ? 'text-[11px] text-hpanel-muted' : 'text-[10.5px] font-medium text-slate-400';
    $link = $hp ? 'font-medium text-hpanel-purple hover:underline' : 'font-bold text-[#0049B8] hover:underline';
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

    $statusChip = [
        'aktif' => $hp
            ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70'
            : 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'selesai' => $hp
            ? 'bg-sky-50 text-sky-700 border-sky-200/70'
            : 'bg-sky-50 text-sky-700 border-sky-200/80',
        'ditutup' => $hp
            ? 'bg-gray-100 text-gray-600 border-gray-200'
            : 'bg-slate-100 text-slate-600 border-slate-200',
    ];

    $inisial = function ($nama) {
        $nama = trim((string) $nama);
        if ($nama === '') {
            return '?';
        }
        $kata = preg_split('/\s+/', $nama);
        $awal = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($kata[0], 0, 1));
        $kedua = count($kata) > 1 ? \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($kata[1], 0, 1)) : '';
        return $awal . $kedua;
    };

    $waktuSingkat = function ($waktu) {
        if (!$waktu) {
            return '-';
        }
        $carbon = \Carbon\Carbon::parse($waktu)->timezone('Asia/Jakarta');
        return $carbon->isToday() ? $carbon->format('H:i') : $carbon->translatedFormat('d M');
    };

    $waktuLengkap = fn ($waktu) => $waktu ? \Carbon\Carbon::parse($waktu)->timezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') . ' WIB' : '-';

    $opsiFilterChat = [['key' => 'Semua', 'label' => 'Semua', 'jumlah' => (int) $totalChat]];
    foreach ($statusMeta as $kunciStatus => $metaFilter) {
        $opsiFilterChat[] = [
            'key' => $kunciStatus,
            'label' => $metaFilter['label'],
            'jumlah' => (int) ($statusCounts[$kunciStatus] ?? 0),
        ];
    }
    $filterChatAktif = $hp
        ? 'bg-hpanel-purpleLight text-hpanel-purple border-hpanel-purple/25'
        : 'bg-blue-50 text-[#0049B8] border-blue-100';
    $filterChatPasif = $hp
        ? 'bg-white text-gray-600 border-gray-200/90 hover:bg-gray-50'
        : 'bg-white text-slate-500 border-slate-200 hover:bg-slate-50';

    $stateInfo = match (true) {
        $wa_state === 'open' => ['label' => 'Terhubung', 'tone' => 'emerald'],
        $wa_state === 'connecting' => ['label' => 'Menghubungkan', 'tone' => 'amber'],
        in_array($wa_state, ['close', 'disconnected'], true) => ['label' => 'Terputus', 'tone' => 'rose'],
        $wa_state === 'unknown' => ['label' => 'Belum dicek', 'tone' => 'neutral'],
        default => ['label' => 'Error', 'tone' => 'rose'],
    };
    $toneChip = [
        'emerald' => $hp ? 'bg-emerald-50 text-emerald-700 border-emerald-200/70' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
        'amber' => $hp ? 'bg-amber-50 text-amber-700 border-amber-200/70' : 'bg-amber-50 text-amber-700 border-amber-200/80',
        'rose' => $hp ? 'bg-rose-50 text-rose-700 border-rose-200/70' : 'bg-rose-50 text-rose-700 border-rose-200/80',
        'neutral' => $hp ? 'bg-gray-100 text-gray-600 border-gray-200' : 'bg-slate-100 text-slate-600 border-slate-200',
    ];
@endphp

<div class="space-y-4">

    {{-- ================= FLASH ALERTS ================= --}}
    @if(session()->has('bot_sukses'))
        <div class="flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 {{ $hp ? 'bg-white border-gray-200/90 text-hpanel-text text-[12.5px]' : 'bg-emerald-50 border-emerald-200/80 text-emerald-800 text-[12.5px] font-medium' }}" role="status" aria-live="polite">
            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 shrink-0"></i>
            <span class="flex-1 min-w-0">{{ session('bot_sukses') }}</span>
            <button type="button" @click="$el.parentElement.remove()" class="p-1 rounded-md {{ $hp ? 'text-gray-400 hover:text-hpanel-text hover:bg-gray-100' : 'text-emerald-500 hover:text-emerald-700 hover:bg-emerald-100' }} transition-colors cursor-pointer" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    @endif

    @if(session()->has('bot_error'))
        <div class="flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 {{ $hp ? 'bg-white border-gray-200/90 text-hpanel-text text-[12.5px]' : 'bg-rose-50 border-rose-200/80 text-rose-800 text-[12.5px] font-medium' }}" role="alert">
            <i data-lucide="alert-triangle" class="w-4 h-4 text-rose-500 shrink-0"></i>
            <span class="flex-1 min-w-0">{{ session('bot_error') }}</span>
            <button type="button" @click="$el.parentElement.remove()" class="p-1 rounded-md {{ $hp ? 'text-gray-400 hover:text-hpanel-text hover:bg-gray-100' : 'text-rose-500 hover:text-rose-700 hover:bg-rose-100' }} transition-colors cursor-pointer" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    @endif

    {{-- ================= SUB TAB ================= --}}
    <div class="{{ $hp ? 'border-b border-gray-200' : 'border-b border-slate-200' }}">
        <nav class="flex items-center gap-5 sm:gap-6 -mb-px overflow-x-auto scrollbar-none" role="tablist" aria-label="Bagian bot WhatsApp">
            @foreach(\App\Livewire\Backend\Laporan\LaporanBotWhatsapp::SUB_TABS as $key => $item)
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $subTab === $key ? 'true' : 'false' }}"
                    wire:click="setSubTab('{{ $key }}')"
                    class="inline-flex items-center gap-1.5 border-b-2 border-transparent pb-2.5 pt-1 text-[12.5px] font-semibold whitespace-nowrap transition-colors cursor-pointer {{ $subTab === $key ? ($hp ? 'text-hpanel-purple border-hpanel-purple' : '') : ($hp ? 'text-gray-500 hover:text-hpanel-text' : 'text-slate-500 hover:text-slate-800') }}"
                    @if(!$hp) style="{{ $subTab === $key ? 'color: var(--cms-primary); border-color: var(--cms-primary);' : '' }}" @endif
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-3.5 h-3.5"></i>
                    <span>{{ $item['label'] }}</span>
                    @if($key === 'percakapan')
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">{{ number_format($totalChat) }}</span>
                    @elseif($key === 'pengaturan')
                        <span class="w-1.5 h-1.5 rounded-full {{ $wa_bot_aktif ? 'bg-emerald-500' : 'bg-gray-300' }}" title="Bot {{ $wa_bot_aktif ? 'aktif' : 'nonaktif' }}"></span>
                    @endif
                </button>
            @endforeach
        </nav>
    </div>

    @if($subTab === 'marketing')
        {{-- Panel marketing: navigasi bagian & seluruh isinya milik komponen MarketingPanel. --}}
        <livewire:backend.marketing.marketing-panel />

    @elseif($subTab === 'percakapan')
        <div class="grid grid-cols-1 lg:grid-cols-[360px_minmax(0,1fr)] gap-4 items-start">

            {{-- ================= DAFTAR PERCAKAPAN ================= --}}
            <div
                class="{{ $panel }} overflow-hidden lg:sticky lg:top-4 scroll-mt-20 {{ $chatAktif ? 'hidden lg:block' : '' }}"
                x-data
                x-on:kembali-ke-daftar.window="$nextTick(() => { if (window.innerWidth < 1024) $el.scrollIntoView({ behavior: 'smooth', block: 'start' }) })"
            >
                <div class="px-2.5 py-2 border-b space-y-1.5 {{ $divider }}">
                    <div class="flex items-center gap-1.5">
                        <div class="relative min-w-0 flex-1">
                            <i data-lucide="search" class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 {{ $hp ? 'text-gray-400' : 'text-slate-400' }} pointer-events-none"></i>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="cari"
                                placeholder="Cari nomor / nama"
                                class="{{ $input }} pl-8 pr-7"
                                aria-label="Cari percakapan berdasarkan nomor, nama kontak, atau judul laporan"
                                title="Cari berdasarkan nomor WhatsApp, nama kontak, atau judul laporan"
                            >
                            @if($cari !== '')
                                <button type="button" wire:click="$set('cari', '')" class="absolute right-1.5 top-1/2 -translate-y-1/2 p-1 rounded-md {{ $hp ? 'text-gray-400 hover:text-hpanel-text hover:bg-gray-100' : 'text-slate-400 hover:text-slate-700 hover:bg-slate-100' }} transition-colors cursor-pointer" title="Hapus pencarian" aria-label="Hapus pencarian">
                                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                </button>
                            @endif
                        </div>
                        <select
                            wire:model.live="filterBot"
                            class="{{ $input }} !h-8 !w-auto min-w-[118px] shrink-0 pr-6 text-[10.5px] font-semibold"
                            aria-label="Filter bot"
                            title="Filter berdasarkan bot"
                        >
                            <option value="Semua">Semua bot</option>
                            @foreach($daftarBot as $botFilter)
                                <option value="{{ $botFilter->id }}">{{ $botFilter->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <div class="flex min-w-0 flex-1 items-center gap-1 overflow-x-auto scrollbar-none" role="group" aria-label="Filter status percakapan">
                            @foreach($opsiFilterChat as $opsi)
                                @php $aktifFilter = $filterStatus === $opsi['key']; @endphp
                                <button
                                    type="button"
                                    wire:click="$set('filterStatus', '{{ $opsi['key'] }}')"
                                    aria-pressed="{{ $aktifFilter ? 'true' : 'false' }}"
                                    class="shrink-0 inline-flex items-center gap-1 h-[26px] rounded-full border px-2 text-[10px] font-semibold transition-colors cursor-pointer {{ $aktifFilter ? $filterChatAktif : $filterChatPasif }}"
                                    @if(!$hp && $aktifFilter) style="background-color: color-mix(in srgb, var(--cms-primary) 9%, #fff); color: var(--cms-primary); border-color: color-mix(in srgb, var(--cms-primary) 22%, #fff);" @endif
                                >
                                    {{ $opsi['label'] }}
                                    <span
                                        class="inline-flex items-center justify-center min-w-[14px] h-3.5 px-1 rounded-full text-[9px] tabular-nums {{ $aktifFilter ? ($hp ? 'bg-white/70 text-hpanel-purple' : 'bg-white text-[#0049B8]') : ($hp ? 'bg-gray-100 text-gray-500' : 'bg-slate-100 text-slate-500') }}"
                                        @if(!$hp && $aktifFilter) style="color: var(--cms-primary);" @endif
                                    >{{ number_format($opsi['jumlah']) }}</span>
                                </button>
                            @endforeach
                        </div>
                        <p class="{{ $muted }} shrink-0 tabular-nums">{{ number_format($chatList->total()) }}<span class="hidden sm:inline"> cocok</span></p>
                        @if($cari !== '' || $filterStatus !== 'Semua' || $filterBot !== 'Semua')
                            <button type="button" wire:click="resetFilterPercakapan" class="{{ $link }} shrink-0 text-[10px] inline-flex items-center gap-1" title="Hapus pencarian dan semua filter">
                                <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                Reset
                            </button>
                        @endif
                    </div>
                </div>

                @if($chatList->isEmpty())
                    <div class="px-5 py-8 text-center">
                        <div class="w-9 h-9 rounded-lg mx-auto flex items-center justify-center {{ $hp ? 'bg-gray-50 border border-gray-200 text-gray-400' : 'bg-slate-50 border border-slate-200 text-slate-400' }}">
                            <i data-lucide="messages-square" class="w-[18px] h-[18px]"></i>
                        </div>
                        <h3 class="mt-2 text-[12px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">
                            {{ $cari !== '' ? 'Pencarian tidak ditemukan' : ($filterBot !== 'Semua' ? 'Tidak ada percakapan bot ini' : ($filterStatus !== 'Semua' ? 'Tidak ada percakapan ' . strtolower($statusMeta[$filterStatus]['label'] ?? '') : 'Belum ada percakapan')) }}
                        </h3>
                        <p class="mt-1 {{ $muted }} max-w-[250px] mx-auto">
                            @if($cari !== '')
                                Tidak ada yang cocok dengan “{{ $cari }}”. Coba kata kunci lain atau reset filter.
                            @elseif($filterStatus !== 'Semua')
                                Tidak ada percakapan berstatus {{ strtolower($statusMeta[$filterStatus]['label'] ?? $filterStatus) }}.
                            @else
                                Percakapan warga via WhatsApp bot akan muncul di sini.
                            @endif
                        </p>
                    </div>
                @else
                    <div class="divide-y max-h-[420px] lg:max-h-[calc(100vh_-_330px)] overflow-y-auto {{ $divider }}" wire:loading.class="opacity-60 pointer-events-none" wire:target="cari,filterStatus,filterBot,resetFilterPercakapan">
                        @foreach($chatList as $chat)
                            @php
                                $pesanTerakhir = $chat->pesanTerakhir;
                                $namaKontak = $chat->nama_kontak ?: $chat->push_name ?: $chat->nomor_whatsapp;
                                $metaStatus = $statusMeta[$chat->status] ?? ['label' => ucfirst((string) $chat->status), 'dot' => 'bg-gray-300'];
                                $aktif = $chatTerpilih === $chat->id;
                                $previewPesan = $pesanTerakhir ? trim(preg_replace('/\s+/', ' ', (string) $pesanTerakhir->isi)) : '';
                                $chatBerita = (bool) ($chat->bot?->adalahBerita());
                                $chatSiaran = (bool) ($chat->bot?->adalahSiaran());
                                if ($pesanTerakhir && $previewPesan === '') {
                                    $previewPesan = '[' . ($pesanTerakhir->tipe ?: 'pesan') . ']';
                                }
                            @endphp
                            <button
                                type="button"
                                wire:key="chat-{{ $chat->id }}"
                                wire:click="pilihChat('{{ $chat->id }}')"
                                class="w-full text-left px-2.5 py-2 border-l-2 transition-colors cursor-pointer {{ $aktif ? ($hp ? 'border-l-hpanel-purple bg-hpanel-purpleLight/60' : 'border-l-[#0049B8] bg-slate-50') : 'border-l-transparent ' . ($hp ? 'hover:bg-gray-50' : 'hover:bg-slate-50/70') }}"
                                aria-current="{{ $aktif ? 'true' : 'false' }}"
                                @if(!$hp && $aktif) style="border-left-color: var(--cms-primary);" @endif
                            >
                                <div class="flex items-start gap-2">
                                    <span class="relative w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 {{ $hp ? 'bg-gray-100 text-gray-600' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $inisial($namaKontak) }}
                                        <span class="absolute -bottom-px -right-px h-2 w-2 rounded-full ring-2 ring-white {{ $metaStatus['dot'] }}" title="{{ $metaStatus['label'] }}"></span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-baseline justify-between gap-2">
                                            <span class="truncate {{ $value }}">{{ $namaKontak }}</span>
                                            <span class="shrink-0 text-[9.5px] tabular-nums {{ $hp ? 'text-gray-400' : 'text-slate-400 font-medium' }}" title="{{ $waktuLengkap($chat->terakhir_pesan_pada) }}">{{ $waktuSingkat($chat->terakhir_pesan_pada) }}</span>
                                        </span>
                                        <span class="flex items-center gap-1.5 mt-0.5">
                                            <span class="shrink-0 font-mono text-[9.5px] {{ $hp ? 'text-gray-400' : 'text-slate-400' }}">{{ $chat->nomor_whatsapp }}</span>
                                            <span class="min-w-0 flex-1 truncate text-[11px] {{ $hp ? 'text-hpanel-muted' : 'text-slate-500' }}">
                                                {{ $pesanTerakhir ? ($pesanTerakhir->arah === 'keluar' ? 'Anda: ' : '') . \Illuminate\Support\Str::limit($previewPesan, 80) : 'Belum ada pesan' }}
                                            </span>
                                            @if($chat->laporan)
                                                <i data-lucide="file-text" class="w-3 h-3 shrink-0 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}" title="{{ $chat->laporan->nomor_laporan }} — {{ $chat->laporan->judul }}"></i>
                                            @elseif($chat->berita)
                                                <i data-lucide="{{ $chatSiaran ? 'megaphone' : 'newspaper' }}" class="w-3 h-3 shrink-0 {{ $chatSiaran ? 'text-sky-500' : 'text-amber-500' }}" title="{{ $chatSiaran ? 'Siaran pers terbit: ' : 'Draf berita: ' }}{{ $chat->berita->judul }}"></i>
                                            @elseif($chatSiaran)
                                                <i data-lucide="megaphone" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-300' : 'text-slate-300' }}" title="Bot siaran pers — belum diterbitkan"></i>
                                            @elseif($chatBerita)
                                                <i data-lucide="newspaper" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-300' : 'text-slate-300' }}" title="Bot berita — belum ada draf"></i>
                                            @else
                                                <i data-lucide="file-warning" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-300' : 'text-slate-300' }}" title="Belum tertaut laporan"></i>
                                            @endif
                                            @if($chat->bot_aktif)
                                                <i data-lucide="bot" class="w-3 h-3 shrink-0 {{ $hp ? 'text-hpanel-purple' : 'text-indigo-500' }}" title="Bot aktif untuk percakapan ini"></i>
                                            @endif
                                        </span>
                                    </span>
                                </div>
                            </button>
                        @endforeach
                    </div>
                @endif

                @if($chatList->hasPages())
                    <div class="px-3 py-2.5 border-t {{ $divider }}">
                        {{ $chatList->links() }}
                    </div>
                @endif
            </div>

            {{-- ================= DETAIL PERCAKAPAN ================= --}}
            <div
                class="min-w-0 scroll-mt-20 {{ $chatAktif ? '' : 'hidden lg:block' }}"
                x-data
                x-on:pilih-chat.window="$nextTick(() => { if (window.innerWidth < 1024) $el.scrollIntoView({ behavior: 'smooth', block: 'start' }) })"
            >
                @if(!$chatAktif)
                    <div class="{{ $panel }} px-6 py-10 text-center">
                        <div class="w-10 h-10 rounded-lg mx-auto flex items-center justify-center {{ $hp ? 'bg-gray-50 border border-gray-200 text-gray-400' : 'bg-slate-50 border border-slate-200 text-slate-400' }}">
                            <i data-lucide="message-square-dashed" class="w-[18px] h-[18px]"></i>
                        </div>
                        <h3 class="mt-2 text-[12.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Pilih percakapan</h3>
                        <p class="mt-1 {{ $muted }} max-w-xs mx-auto">Klik satu percakapan untuk melihat transkrip, data terkumpul, dan laporan terkait.</p>
                    </div>
                @else
                    @php
                        $namaKontak = $chatAktif->nama_kontak ?: $chatAktif->push_name ?: $chatAktif->nomor_whatsapp;
                        $metaStatus = $statusMeta[$chatAktif->status] ?? ['label' => ucfirst((string) $chatAktif->status), 'dot' => 'bg-gray-300'];
                        $chatBot = $chatAktif->bot;
                        $chatBerita = (bool) ($chatBot?->adalahBerita());
                        $chatSiaran = (bool) ($chatBot?->adalahSiaran());
                        $dataTerkumpul = is_array($chatAktif->data_terkumpul) ? $chatAktif->data_terkumpul : [];
                        $kunciInternal = $chatSiaran
                            ? ['foto_path', 'foto_paths', 'lokasi_peta', 'naskah', 'tahap', 'judul', 'gambar_terbit']
                            : ['foto_path', 'foto_paths', 'lokasi_peta'];
                        $dataTerkumpul = array_filter(
                            $dataTerkumpul,
                            fn ($kunci) => ! in_array($kunci, $kunciInternal, true),
                            ARRAY_FILTER_USE_KEY
                        );
                        $sudahDitutup = $chatAktif->status === 'ditutup';

                        // Urutan render "Data Terkumpul" mengikuti alur wawancara bot (isi data tidak diubah).
                        $urutanData = $chatSiaran
                            ? []
                            : ($chatBerita
                                ? ['nama', 'judul', 'apa', 'siapa', 'kapan', 'di_mana', 'mengapa', 'bagaimana', 'kronologi', 'lokasi', 'tanggal_kejadian', 'provinsi', 'kabupaten', 'kecamatan', 'desa']
                                : ['nama', 'kategori', 'judul', 'lokasi', 'tanggal_kejadian', 'kronologi', 'provinsi', 'kabupaten', 'kecamatan', 'desa']);
                        $indeksUrutan = array_flip($urutanData);
                        $kunciTerkumpul = array_keys($dataTerkumpul);
                        usort($kunciTerkumpul, static function ($a, $b) use ($indeksUrutan) {
                            $ra = $indeksUrutan[strtolower((string) $a)] ?? PHP_INT_MAX;
                            $rb = $indeksUrutan[strtolower((string) $b)] ?? PHP_INT_MAX;
                            return $ra <=> $rb; // PHP 8+ stabil: key tak dikenal ikut urutan asli
                        });
                    @endphp

                    <div class="{{ $panel }} overflow-hidden">
                        {{-- Header kontak --}}
                        <div class="border-b px-3.5 py-2.5 {{ $divider }}">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <button type="button" wire:click="tutupDetailChat" class="{{ $iconBtn }} shrink-0 lg:hidden" title="Kembali ke daftar percakapan" aria-label="Kembali ke daftar percakapan">
                                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                                </button>

                                <div class="relative shrink-0">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-full border text-[11px] font-semibold {{ $hp ? 'border-hpanel-purple/15 bg-gradient-to-br from-hpanel-purpleLight to-white text-hpanel-purple' : 'border-blue-100 bg-gradient-to-br from-blue-50 to-white text-[#0049B8]' }}">{{ $inisial($namaKontak) }}</span>
                                    <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-white {{ $chatAktif->status === 'aktif' ? 'bg-emerald-500' : 'bg-gray-300' }}" title="{{ $metaStatus['label'] }}"></span>
                                </div>

                                <h2 class="min-w-0 flex-1 truncate text-[14px] font-semibold leading-tight {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $namaKontak }}</h2>

                                <div class="flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        wire:click="toggleBot"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleBot"
                                        class="{{ $iconBtn }} {{ $chatAktif->bot_aktif ? ($hp ? '!border-hpanel-purple/40 !bg-hpanel-purpleLight !text-hpanel-purple' : '!border-indigo-200 !bg-indigo-50 !text-indigo-600') : '' }}"
                                        title="{{ $chatAktif->bot_aktif ? 'Nonaktifkan bot untuk percakapan ini' : 'Aktifkan bot untuk percakapan ini' }}"
                                        aria-label="{{ $chatAktif->bot_aktif ? 'Nonaktifkan bot untuk percakapan ini' : 'Aktifkan bot untuk percakapan ini' }}"
                                    >
                                        <i data-lucide="bot" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="tutupChat"
                                        wire:confirm="Tutup percakapan dengan {{ $namaKontak }}?"
                                        wire:loading.attr="disabled"
                                        wire:target="tutupChat"
                                        class="{{ $iconBtn }} hover:!border-rose-200 hover:!bg-rose-50/60 hover:!text-rose-600"
                                        @disabled($sudahDitutup)
                                        title="Tutup percakapan"
                                        aria-label="Tutup percakapan"
                                    >
                                        <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <button type="button" wire:click="muatUlangPercakapan" class="{{ $iconBtn }}" title="Muat ulang percakapan" aria-label="Muat ulang percakapan">
                                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5" wire:loading.class="animate-spin" wire:target="muatUlangPercakapan"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 pl-[84px] text-[10.5px] tabular-nums lg:pl-[46px] {{ $hp ? 'text-hpanel-muted' : 'text-slate-400 font-medium' }}">
                                <span class="inline-flex items-center gap-1 rounded-full border px-1.5 py-0.5 text-[9px] font-semibold {{ $statusChip[$chatAktif->status] ?? $toneChip['neutral'] }}">
                                    <span class="h-1 w-1 rounded-full {{ $metaStatus['dot'] }}"></span>
                                    {{ $metaStatus['label'] }}
                                </span>
                                @if($chatBot)
                                    <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[9px] font-semibold {{ $chatSiaran
                                        ? ($hp ? 'border-sky-200/70 bg-sky-50 text-sky-700' : 'border-sky-200 bg-sky-50 text-sky-700')
                                        : ($chatBerita
                                            ? ($hp ? 'border-amber-200/70 bg-amber-50 text-amber-700' : 'border-amber-200 bg-amber-50 text-amber-700')
                                            : ($hp ? 'border-hpanel-purple/20 bg-hpanel-purpleLight text-hpanel-purple' : 'border-blue-200/70 bg-blue-50 text-[#0049B8]')) }}" title="Bot {{ $chatBot->nama }} ({{ $chatSiaran ? 'siaran pers' : ($chatBerita ? 'berita 5W+1H' : 'laporan') }})">
                                        <i data-lucide="{{ $chatSiaran ? 'megaphone' : ($chatBerita ? 'newspaper' : 'file-text') }}" class="w-2.5 h-2.5"></i>
                                        <span class="sm:hidden">{{ $chatSiaran ? 'Bot Siaran' : ($chatBerita ? 'Bot Berita' : 'Bot Lapor') }}</span>
                                        <span class="hidden sm:inline">{{ \Illuminate\Support\Str::limit($chatBot->nama, 16) }}</span>
                                    </span>
                                @endif
                                <span class="font-mono" @if($chatAktif->push_name && $chatAktif->push_name !== $chatAktif->nama_kontak) title="Nama WhatsApp: {{ $chatAktif->push_name }}" @endif>{{ $chatAktif->nomor_whatsapp }}</span>
                                @if($chatAktif->bot_aktif)
                                    <span class="inline-flex items-center gap-0.5 font-semibold {{ $hp ? 'text-hpanel-purple' : 'text-indigo-600' }}" title="Bot aktif untuk percakapan ini">
                                        <i data-lucide="bot" class="w-2.5 h-2.5"></i>Bot aktif
                                    </span>
                                @endif
                                @if($chatAktif->terakhir_pesan_pada)
                                    <span class="inline-flex items-center gap-0.5" title="Waktu pesan terakhir">
                                        <i data-lucide="clock-3" class="w-2.5 h-2.5"></i>
                                        <span class="sm:hidden">{{ \Carbon\Carbon::parse($chatAktif->terakhir_pesan_pada)->timezone('Asia/Jakarta')->translatedFormat('d M • H:i') }}</span>
                                        <span class="hidden sm:inline">{{ $waktuLengkap($chatAktif->terakhir_pesan_pada) }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Banner laporan/berita tertaut atau aksi membuat --}}
                        @if($chatSiaran)
                            @if($chatAktif->berita)
                                <div class="px-3 py-1.5 border-b flex flex-col items-stretch gap-1.5 sm:flex-row sm:flex-wrap sm:items-center sm:gap-2 {{ $divider }}">
                                    <a
                                        href="{{ route('admin.berita.edit', $chatAktif->berita_id) }}"
                                        wire:navigate
                                        class="flex min-w-0 sm:flex-1 items-center gap-1.5 rounded-md border px-2 py-1 transition-colors {{ $hp ? 'border-gray-200/90 bg-gray-50/60 hover:bg-gray-50' : 'border-slate-200/80 bg-slate-50/70 hover:bg-slate-50' }}"
                                        title="{{ $chatAktif->berita->judul }}"
                                    >
                                        <i data-lucide="megaphone" class="w-3.5 h-3.5 shrink-0 text-sky-500"></i>
                                        <span class="shrink-0 {{ $label }}">Siaran pers</span>
                                        <span class="min-w-0 truncate {{ $value }}">{{ \Illuminate\Support\Str::limit($chatAktif->berita->judul, 90) }}</span>
                                        <span class="{{ $chipNetral }} shrink-0">{{ ucfirst((string) $chatAktif->berita->status_publikasi) }}</span>
                                        <i data-lucide="arrow-up-right" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                                    </a>
                                    <a
                                        href="{{ route('berita.detail', $chatAktif->berita->slug) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="{{ $btnSecondary }} w-full shrink-0 sm:w-auto"
                                        title="Buka halaman publik siaran pers"
                                    >
                                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                        <span>Lihat publik</span>
                                    </a>
                                </div>
                            @else
                                <div class="flex flex-col items-stretch gap-2 border-b px-3.5 py-2 sm:flex-row sm:items-center sm:justify-between {{ $divider }}">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-sky-200/70 bg-sky-50 text-sky-600">
                                            <i data-lucide="megaphone" class="w-3.5 h-3.5"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Siaran Pers</p>
                                            <p class="{{ $muted }}">{{ $siaranInfo['jumlah_karakter'] }} karakter · {{ $siaranInfo['jumlah_foto'] }} gambar — {{ $siaranInfo['status_label'] }}</p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="publishSiaran"
                                        wire:confirm="Terbitkan siaran pers ini sekarang? Berita akan langsung tampil di portal."
                                        wire:loading.attr="disabled"
                                        wire:target="publishSiaran"
                                        class="{{ $btnPrimary }} w-full shrink-0 !h-8 sm:w-auto"
                                        @disabled(! $siaranInfo['siap'])
                                        title="{{ $siaranInfo['siap'] ? 'Terbitkan siaran pers sebagai berita published' : 'Naskah belum siap atau percakapan sudah ditutup' }}"
                                    >
                                        <i data-lucide="send" class="w-3.5 h-3.5" wire:loading.remove wire:target="publishSiaran"></i>
                                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="publishSiaran"></i>
                                        <span wire:loading.remove wire:target="publishSiaran">Konfirmasi Publish</span>
                                        <span wire:loading wire:target="publishSiaran">Menerbitkan...</span>
                                    </button>
                                </div>

                                @if($siaranInfo && $siaranInfo['judul'] !== '')
                                    <div class="space-y-1.5 border-b px-3.5 py-2 {{ $divider }}">
                                        <div class="min-w-0">
                                            <p class="{{ $label }}">Prakiraan judul</p>
                                            <p class="text-[11.5px] font-semibold leading-snug {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">{{ $siaranInfo['judul'] }}</p>
                                            <p class="mt-0.5 {{ $muted }}">{{ \Illuminate\Support\Str::limit($siaranInfo['ringkasan'], 160) }}</p>
                                        </div>
                                        @if($siaranInfo['galeri'] !== [])
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach(array_slice($siaranInfo['galeri'], 0, 10) as $fotoSiaran)
                                                    <img
                                                        src="{{ $fotoSiaran['url'] }}"
                                                        alt="Gambar pendukung siaran pers {{ $loop->iteration }}"
                                                        class="h-12 w-12 rounded-md border object-cover {{ $hp ? 'border-gray-200' : 'border-slate-200' }}"
                                                        loading="lazy"
                                                    >
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            @endif
                        @elseif($chatAktif->laporan)
                            <div class="px-3 py-1.5 border-b flex flex-col items-stretch gap-1.5 sm:flex-row sm:flex-wrap sm:items-center sm:gap-2 {{ $divider }}">
                                <a
                                    href="{{ route('admin.laporan.detail', $chatAktif->laporan_id) }}"
                                    wire:navigate
                                    class="flex min-w-0 sm:flex-1 items-center gap-1.5 rounded-md border px-2 py-1 transition-colors {{ $hp ? 'border-gray-200/90 bg-gray-50/60 hover:bg-gray-50' : 'border-slate-200/80 bg-slate-50/70 hover:bg-slate-50' }}"
                                    title="{{ $chatAktif->laporan->judul }}"
                                >
                                    <i data-lucide="file-text" class="w-3.5 h-3.5 shrink-0 {{ $hp ? 'text-hpanel-purple' : 'text-[#0049B8]' }}"></i>
                                    <span class="shrink-0 {{ $label }}">Laporan</span>
                                    <span class="min-w-0 truncate {{ $value }}">{{ $chatAktif->laporan->nomor_laporan }} — {{ $chatAktif->laporan->judul }}</span>
                                    <span class="{{ $chipNetral }} shrink-0">{{ ucfirst((string) $chatAktif->laporan->status) }}</span>
                                    <i data-lucide="arrow-up-right" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                                </a>
                                @if(!$pratinjauBerita)
                                    <button
                                        type="button"
                                        wire:click="generateBerita"
                                        wire:confirm="Susun pratinjau berita dari laporan {{ $chatAktif->laporan->nomor_laporan }}?"
                                        wire:loading.attr="disabled"
                                        wire:target="generateBerita"
                                        class="{{ $btnPrimary }} w-full shrink-0 sm:w-auto"
                                        title="Susun pratinjau berita dari laporan ini menggunakan AI"
                                        aria-label="Susun pratinjau berita dari laporan ini"
                                    >
                                        <i data-lucide="sparkles" class="w-3.5 h-3.5" wire:loading.remove wire:target="generateBerita"></i>
                                        <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="generateBerita"></i>
                                        <span wire:loading.remove wire:target="generateBerita">Pratinjau Berita</span>
                                        <span wire:loading wire:target="generateBerita">Menyusun...</span>
                                    </button>
                                @endif
                            </div>
                        @elseif($chatAktif->berita)
                            <div class="px-3 py-1.5 border-b {{ $divider }}">
                                <a
                                    href="{{ route('admin.berita.edit', $chatAktif->berita_id) }}"
                                    wire:navigate
                                    class="flex min-w-0 items-center gap-1.5 rounded-md border px-2 py-1 transition-colors {{ $hp ? 'border-gray-200/90 bg-gray-50/60 hover:bg-gray-50' : 'border-slate-200/80 bg-slate-50/70 hover:bg-slate-50' }}"
                                    title="{{ $chatAktif->berita->judul }}"
                                >
                                    <i data-lucide="newspaper" class="w-3.5 h-3.5 shrink-0 text-amber-500"></i>
                                    <span class="shrink-0 {{ $label }}">Draf berita</span>
                                    <span class="min-w-0 truncate {{ $value }}">{{ \Illuminate\Support\Str::limit($chatAktif->berita->judul, 90) }}</span>
                                    <span class="{{ $chipNetral }} shrink-0">{{ ucfirst((string) $chatAktif->berita->status_publikasi) }}</span>
                                    <i data-lucide="arrow-up-right" class="w-3 h-3 shrink-0 {{ $hp ? 'text-gray-400' : 'text-slate-400' }}"></i>
                                </a>
                            </div>
                        @elseif($chatBerita)
                            <div class="flex flex-col items-stretch gap-2 border-b px-3.5 py-2 sm:flex-row sm:items-center sm:justify-between {{ $divider }}">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-amber-200/70 bg-amber-50 text-amber-600">
                                        <i data-lucide="newspaper" class="w-3.5 h-3.5"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Draf Berita 5W+1H</p>
                                        <p class="{{ $muted }}">Dibuat otomatis setelah semua unsur lengkap.</p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    wire:click="buatBerita"
                                    wire:confirm="Susun draf berita dari percakapan ini?"
                                    wire:loading.attr="disabled"
                                    wire:target="buatBerita"
                                    class="{{ $btnPrimary }} w-full shrink-0 !h-8 sm:w-auto"
                                >
                                    <i data-lucide="file-plus-2" class="w-3.5 h-3.5" wire:loading.remove wire:target="buatBerita"></i>
                                    <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="buatBerita"></i>
                                    <span wire:loading.remove wire:target="buatBerita">Buat Draf</span>
                                    <span wire:loading wire:target="buatBerita">Menyusun...</span>
                                </button>
                            </div>
                        @else
                            <div class="flex flex-col items-stretch gap-2 border-b px-3.5 py-2 sm:flex-row sm:items-center sm:justify-between {{ $divider }}">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border {{ $hp ? 'border-gray-200/90 bg-gray-50 text-gray-500' : 'border-slate-200/80 bg-slate-50 text-slate-500' }}">
                                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Belum tertaut laporan</p>
                                        <p class="{{ $muted }}">Buat laporan warga dari percakapan ini.</p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    wire:click="buatLaporan"
                                    wire:confirm="Buat laporan warga dari percakapan ini?"
                                    wire:loading.attr="disabled"
                                    wire:target="buatLaporan"
                                    class="{{ $btnPrimary }} w-full shrink-0 !h-8 sm:w-auto"
                                >
                                    <i data-lucide="file-plus-2" class="w-3.5 h-3.5" wire:loading.remove wire:target="buatLaporan"></i>
                                    <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="buatLaporan"></i>
                                    <span>Buat Laporan</span>
                                </button>
                            </div>
                        @endif

                        {{-- Pratinjau berita sebelum dikirim ke menu Berita --}}
                        @if($pratinjauBerita)
                            @php
                                $kataNaskah = str_word_count(strip_tags($pratinjauBerita['isi_konten']));
                                $menitBaca = max(1, (int) ceil($kataNaskah / 200));
                            @endphp
                            <div
                                class="relative scroll-mt-24 border-b {{ $divider }}"
                                wire:key="pratinjau-berita"
                                role="region"
                                aria-label="Pratinjau berita sebelum dikirim"
                                x-data
                                x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                            >
                                {{-- Header pratinjau --}}
                                <div class="flex items-start justify-between gap-2 border-b px-3.5 py-2.5 {{ $hp ? 'border-gray-100 bg-hpanel-purpleLight/50' : 'border-indigo-100/70 bg-indigo-50/60' }}">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border bg-white {{ $hp ? 'border-gray-200 text-hpanel-purple' : 'border-indigo-200/70 text-indigo-600' }}">
                                            <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="text-[12.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">Pratinjau Berita</p>
                                                <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wider {{ $hp ? 'border-amber-200/70 bg-amber-50 text-amber-700' : 'border-amber-200 bg-amber-50 text-amber-700' }}">Draf</span>
                                            </div>
                                            <p class="{{ $muted }} mt-0.5 truncate">Belum dikirim — periksa foto dan naskah sebelum lanjut.</p>
                                        </div>
                                    </div>
                                    <button type="button" wire:click="tutupPratinjau" class="{{ $iconBtn }} shrink-0" title="Tutup pratinjau" aria-label="Tutup pratinjau berita">
                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>

                                <div class="max-h-[min(46vh,420px)] space-y-3 overflow-y-auto px-3.5 py-3">
                                    {{-- Foto laporan --}}
                                    <figure class="overflow-hidden rounded-lg border {{ $hp ? 'border-gray-200/90' : 'border-slate-200' }}">
                                        @if(filled($pratinjauBerita['gambar_url']))
                                            <img
                                                src="{{ $pratinjauBerita['gambar_url'] }}"
                                                alt="Foto laporan untuk berita {{ $pratinjauBerita['judul'] }}"
                                                class="h-44 w-full object-cover"
                                                loading="lazy"
                                            >
                                            @if(filled($pratinjauBerita['keterangan_gambar']))
                                                <figcaption class="border-t px-2.5 py-1.5 text-center text-[10px] italic {{ $hp ? 'border-gray-100 bg-gray-50/70 text-hpanel-muted' : 'border-slate-100 bg-slate-50 text-slate-500' }}">{{ $pratinjauBerita['keterangan_gambar'] }}</figcaption>
                                            @endif
                                        @else
                                            <div class="flex items-center gap-2.5 px-3 py-3 {{ $hp ? 'bg-gray-50/70' : 'bg-slate-50/80' }}">
                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-dashed {{ $hp ? 'border-gray-300 bg-white text-gray-400' : 'border-slate-300 bg-white text-slate-400' }}">
                                                    <i data-lucide="image-off" class="w-4 h-4"></i>
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="text-[11px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">Laporan tanpa foto</p>
                                                    <p class="{{ $muted }}">Berita tetap bisa dikirim; tambahkan gambar lewat form edit.</p>
                                                </div>
                                            </div>
                                        @endif
                                    </figure>

                                    {{-- Kepala artikel --}}
                                    <div class="space-y-1.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="{{ $chipNetral }}">{{ $pratinjauBerita['kategori_nama'] }}</span>
                                            @if($chatAktif->laporan)
                                                <span class="{{ $chipNetral }}"><i data-lucide="file-text" class="w-2.5 h-2.5"></i>{{ $chatAktif->laporan->nomor_laporan }}</span>
                                            @endif
                                            <span class="{{ $chipNetral }}"><i data-lucide="clock-3" class="w-2.5 h-2.5"></i>{{ $menitBaca }} mnt baca</span>
                                        </div>
                                        <h3 class="text-[14px] font-bold leading-snug {{ $hp ? 'text-hpanel-text' : 'text-slate-900' }}">{{ $pratinjauBerita['judul'] }}</h3>
                                        <p class="text-[11.5px] leading-relaxed {{ $hp ? 'text-hpanel-muted' : 'text-slate-600' }}">{{ $pratinjauBerita['ringkasan'] }}</p>
                                    </div>

                                    {{-- Naskah --}}
                                    <div class="border-t pt-2.5 {{ $divider }}">
                                        <div class="mb-1.5 flex items-center justify-between gap-2">
                                            <p class="{{ $label }}">Naskah Artikel</p>
                                            <p class="{{ $muted }}">{{ number_format($kataNaskah, 0, ',', '.') }} kata</p>
                                        </div>
                                        <div class="text-[12px] leading-relaxed {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }} [&_p]:mb-2 [&_p:last-child]:mb-0 [&_h2]:mt-3 [&_h2]:mb-1 [&_h2]:text-[12.5px] [&_h2]:font-bold [&_h3]:mt-2.5 [&_h3]:mb-1 [&_h3]:text-[12px] [&_h3]:font-bold [&_strong]:font-semibold [&_ul]:list-disc [&_ul]:pl-4 [&_ul]:mb-2 [&_ol]:list-decimal [&_ol]:pl-4 [&_ol]:mb-2 [&_li]:mb-0.5 [&_blockquote]:border-l-2 [&_blockquote]:pl-2.5 [&_blockquote]:italic [&_blockquote]:my-2 {{ $hp ? '[&_blockquote]:border-gray-300' : '[&_blockquote]:border-slate-300' }}">
                                            {!! $pratinjauBerita['isi_konten'] !!}
                                        </div>
                                    </div>

                                    @if(!empty($pratinjauBerita['tag']))
                                        <div class="flex flex-wrap items-center gap-1 border-t pt-2.5 {{ $divider }}">
                                            <span class="{{ $label }} mr-0.5">Tag</span>
                                            @foreach($pratinjauBerita['tag'] as $tagBerita)
                                                <span class="{{ $chipNetral }}">#{{ $tagBerita }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                {{-- Aksi pratinjau (selalu terlihat) --}}
                                <div class="flex flex-col gap-2 border-t px-3.5 py-2.5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between {{ $hp ? 'border-gray-100 bg-gray-50/50' : 'border-slate-100 bg-slate-50/60' }}">
                                    <p class="{{ $muted }} flex min-w-0 items-center gap-1.5">
                                        <i data-lucide="info" class="w-3 h-3 shrink-0"></i>
                                        <span class="truncate">Masuk sebagai draf — belum tayang di portal.</span>
                                    </p>
                                    <div class="flex flex-wrap items-center gap-1.5 sm:ml-auto">
                                        <button
                                            type="button"
                                            wire:click="tutupPratinjau"
                                            class="{{ $btnSecondary }}"
                                            title="Batalkan pratinjau berita"
                                        >
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            <span>Batal</span>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="generateBerita"
                                            wire:confirm="Susun ulang pratinjau berita? Naskah saat ini akan diganti."
                                            wire:loading.attr="disabled"
                                            wire:target="generateBerita"
                                            class="{{ $btnSecondary }}"
                                            title="Minta AI menyusun ulang pratinjau"
                                        >
                                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5" wire:loading.remove wire:target="generateBerita"></i>
                                            <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="generateBerita"></i>
                                            <span wire:loading.remove wire:target="generateBerita">Susun Ulang</span>
                                            <span wire:loading wire:target="generateBerita">Menyusun...</span>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="kirimKeBerita"
                                            wire:confirm="Kirim berita ini ke menu Berita sebagai draf?"
                                            wire:loading.attr="disabled"
                                            wire:target="kirimKeBerita"
                                            class="{{ $btnPrimary }}"
                                            title="Kirim berita ini ke menu Berita sebagai draf"
                                        >
                                            <i data-lucide="send" class="w-3.5 h-3.5" wire:loading.remove wire:target="kirimKeBerita"></i>
                                            <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="kirimKeBerita"></i>
                                            <span wire:loading.remove wire:target="kirimKeBerita">Kirim ke Menu Berita</span>
                                            <span wire:loading wire:target="kirimKeBerita">Mengirim...</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Overlay proses --}}
                                <div
                                    class="absolute inset-0 z-20 hidden flex-col items-center justify-center gap-2 bg-white/85 backdrop-blur-[1px]"
                                    wire:loading.flex
                                    wire:target="generateBerita"
                                >
                                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin {{ $hp ? 'text-hpanel-purple' : 'text-indigo-600' }}"></i>
                                    <p class="text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">Menyusun ulang naskah berita...</p>
                                </div>
                                <div
                                    class="absolute inset-0 z-20 hidden flex-col items-center justify-center gap-2 bg-white/85 backdrop-blur-[1px]"
                                    wire:loading.flex
                                    wire:target="kirimKeBerita"
                                >
                                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin {{ $hp ? 'text-hpanel-purple' : 'text-indigo-600' }}"></i>
                                    <p class="text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">Mengirim ke menu Berita...</p>
                                </div>
                            </div>
                        @endif

                        {{-- Kontrol prospek marketing (D3): hanya untuk percakapan bot marketing. --}}
                        @if($chatAktif->bot?->adalahMarketing())
                            <div class="border-b px-3.5 py-3 {{ $divider }}">
                                <livewire:backend.marketing.marketing-percakapan :chat="$chatAktif->id" />
                            </div>
                        @endif

                        {{-- Resume & data terkumpul --}}
                        @php
                            $jumlahData = count($kunciTerkumpul);
                            $punyaResume = filled($chatAktif->resume);
                        @endphp
                        @if($punyaResume || $dataTerkumpul !== [])
                            <div class="border-b {{ $divider }}" x-data="{ rincian: {{ $jumlahData <= 4 ? 'true' : 'false' }} }">
                                <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border {{ $hp ? 'border-gray-200/90 bg-gray-50 text-gray-500' : 'border-slate-200/80 bg-slate-50 text-slate-500' }}">
                                            <i data-lucide="clipboard-list" class="w-3.5 h-3.5"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-[11px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Data percakapan</p>
                                            <p class="{{ $muted }}">{{ $jumlahData }} field terkumpul{{ $punyaResume ? ' · resume tersedia' : '' }}</p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        @click="rincian = !rincian"
                                        class="inline-flex shrink-0 items-center gap-1 rounded-md border px-1.5 py-1 text-[10px] font-semibold transition-colors {{ $hp ? 'border-gray-200/90 text-gray-500 hover:bg-gray-50' : 'border-slate-200/80 text-slate-500 hover:bg-slate-50' }}"
                                        :aria-expanded="rincian.toString()"
                                        aria-controls="rincian-data-percakapan"
                                    >
                                        <span x-text="rincian ? 'Tutup' : 'Lihat'">Lihat</span>
                                        <i data-lucide="chevron-down" class="w-3 h-3 transition-transform duration-200" :class="rincian && 'rotate-180'"></i>
                                    </button>
                                </div>

                                <div id="rincian-data-percakapan" x-show="rincian" x-cloak>
                                    <div class="space-y-2.5 px-3.5 pb-3">
                                        @if($punyaResume)
                                            <div class="{{ $softBox }}">
                                                <p class="{{ $label }} flex items-center gap-1.5">
                                                    <i data-lucide="align-left" class="w-3 h-3"></i>
                                                    Resume Percakapan
                                                </p>
                                                <p class="mt-1 text-[11px] leading-relaxed whitespace-pre-line {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">{{ $chatAktif->resume }}</p>
                                            </div>
                                        @endif

                                        @if($dataTerkumpul !== [])
                                            <div>
                                                <p class="{{ $label }} mb-1.5">Data Terkumpul</p>
                                                <div class="grid grid-cols-1 gap-x-4 gap-y-2.5 sm:grid-cols-2 xl:grid-cols-3">
                                                    @foreach($kunciTerkumpul as $kunciData)
                                                        @php $nilaiData = $dataTerkumpul[$kunciData]; @endphp
                                                        <div class="min-w-0 border-l-2 pl-2.5 {{ $hp ? 'border-gray-200' : 'border-slate-200' }}">
                                                            <p class="text-[9px] font-semibold uppercase tracking-wide {{ $hp ? 'text-gray-400' : 'text-slate-400' }}">{{ \Illuminate\Support\Str::headline((string) $kunciData) }}</p>
                                                            <p class="mt-0.5 text-[11px] font-medium leading-snug break-words {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">
                                                                {{ is_scalar($nilaiData) ? \Illuminate\Support\Str::limit((string) $nilaiData, 90) : \Illuminate\Support\Str::limit(json_encode($nilaiData, JSON_UNESCAPED_UNICODE) ?: '-', 90) }}
                                                            </p>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Transkrip --}}
                        <div
                            id="transkrip-bot"
                            class="space-y-2 overflow-y-auto overscroll-contain px-3.5 py-3 max-h-[56vh] min-h-[220px] {{ $hp ? 'bg-[#FAFBFD]' : 'bg-slate-50/40' }}"
                            wire:loading.class="opacity-60"
                            wire:target="muatUlangPercakapan"
                            x-data
                            x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                            x-on:scroll-transkrip.window="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                            role="log"
                            aria-label="Transkrip percakapan dengan {{ $namaKontak }}"
                        >
                            @php $tanggalSebelumnya = null; @endphp
                            @forelse($daftarPesan as $pesan)
                                @php
                                    $keluar = $pesan->arah === 'keluar';
                                    $waktuPesan = \Carbon\Carbon::parse($pesan->dibuat_pada)->timezone('Asia/Jakarta');
                                    $tanggalPesan = $waktuPesan->toDateString();
                                    $labelTanggal = $waktuPesan->isToday()
                                        ? 'Hari ini'
                                        : ($waktuPesan->isYesterday() ? 'Kemarin' : $waktuPesan->translatedFormat('l, d M Y'));
                                @endphp
                                @if($tanggalPesan !== $tanggalSebelumnya)
                                    <div class="flex items-center gap-2 py-1" wire:key="tanggal-{{ $tanggalPesan }}">
                                        <span class="h-px flex-1 {{ $hp ? 'bg-gray-200/80' : 'bg-slate-200/80' }}"></span>
                                        <span class="rounded-full border px-2 py-0.5 text-[9.5px] font-semibold {{ $hp ? 'border-gray-200 bg-white text-gray-500' : 'border-slate-200 bg-white text-slate-400' }}">{{ $labelTanggal }}</span>
                                        <span class="h-px flex-1 {{ $hp ? 'bg-gray-200/80' : 'bg-slate-200/80' }}"></span>
                                    </div>
                                @endif
                                @php $tanggalSebelumnya = $tanggalPesan; @endphp
                                <div class="flex {{ $keluar ? 'justify-end' : 'justify-start' }}" wire:key="pesan-{{ $pesan->id }}">
                                    <div class="max-w-[85%] rounded-2xl border px-3 py-2 shadow-[0_1px_2px_rgba(15,23,42,0.04)] sm:max-w-[74%] {{ $keluar ? ($hp ? 'rounded-br-md border-hpanel-purple/15 bg-hpanel-purpleLight' : 'rounded-br-md border-indigo-200/60 bg-indigo-50') : ($hp ? 'rounded-bl-md border-gray-200/80 bg-white' : 'rounded-bl-md border-slate-200/80 bg-white') }}">
                                        @if($pesan->media_url)
                                            <a href="{{ $pesan->media_url }}" target="_blank" rel="noopener" class="mb-1 block">
                                                <img src="{{ $pesan->media_url }}" alt="Gambar WhatsApp dari {{ $namaKontak }}" class="max-h-40 w-auto max-w-full rounded-lg border object-cover {{ $hp ? 'border-gray-200' : 'border-slate-200' }}" loading="lazy">
                                            </a>
                                        @endif
                                        @if($pesan->lokasi_peta)
                                            <a href="https://www.google.com/maps?q={{ $pesan->lokasi_peta['lat'] }},{{ $pesan->lokasi_peta['lng'] }}" target="_blank" rel="noopener" class="mb-1 inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-[10px] font-semibold {{ $hp ? 'border-gray-200 bg-white text-hpanel-purple' : 'border-indigo-200 bg-indigo-50/60 text-indigo-600' }}">
                                                <i data-lucide="map-pin" class="w-3 h-3"></i>
                                                Lihat shareloc
                                            </a>
                                        @endif
                                        <p class="text-[11.5px] leading-relaxed whitespace-pre-line break-words {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}"><span class="sr-only">{{ $keluar ? 'Anda' : $namaKontak }}: </span>{{ filled($pesan->isi) ? $pesan->isi : '[' . ($pesan->tipe ?: 'pesan') . ']' }}</p>
                                        <p class="mt-1 flex items-center justify-end gap-1 text-[9px] tabular-nums {{ $hp ? 'text-gray-400' : 'text-slate-400 font-medium' }}" title="{{ $waktuLengkap($pesan->dibuat_pada) }}">
                                            @if($keluar)
                                                <i data-lucide="check-check" class="w-2.5 h-2.5"></i>
                                            @endif
                                            {{ $waktuPesan->isToday() ? $waktuPesan->format('H:i') : $waktuPesan->translatedFormat('d M • H:i') }}
                                        </p>
                                    </div>
                                </div>
                            @empty
                                <div class="py-10 text-center">
                                    <div class="mx-auto flex h-9 w-9 items-center justify-center rounded-full {{ $hp ? 'border border-gray-200 bg-white text-gray-400' : 'border border-slate-200 bg-white text-slate-400' }}">
                                        <i data-lucide="message-square" class="w-4 h-4"></i>
                                    </div>
                                    <p class="mt-2 text-[12px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-700' }}">Belum ada pesan</p>
                                    <p class="mt-0.5 text-[11px] {{ $muted }}">Transkrip akan tampil setelah warga mengirim pesan.</p>
                                </div>
                            @endforelse
                        </div>

                        {{-- Balasan manual --}}
                        @if($sudahDitutup)
                            <div class="flex items-center gap-2.5 border-t px-3.5 py-2.5 {{ $divider }} {{ $hp ? 'bg-gray-50/70' : 'bg-slate-50/70' }}">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border {{ $hp ? 'border-gray-200 bg-white text-gray-400' : 'border-slate-200 bg-white text-slate-400' }}">
                                    <i data-lucide="lock" class="w-3 h-3"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[11.5px] font-semibold {{ $hp ? 'text-hpanel-text' : 'text-slate-800' }}">Percakapan ditutup</p>
                                    <p class="{{ $muted }}">Balasan manual nonaktif.</p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="bukaChat"
                                    wire:loading.attr="disabled"
                                    wire:target="bukaChat"
                                    class="{{ $btnSecondary }} shrink-0 !h-8"
                                >
                                    <i data-lucide="rotate-ccw" class="w-3 h-3" wire:loading.remove wire:target="bukaChat"></i>
                                    <i data-lucide="loader-2" class="w-3 h-3 animate-spin" wire:loading wire:target="bukaChat"></i>
                                    Buka Kembali
                                </button>
                            </div>
                        @else
                            <div
                                class="border-t px-3.5 py-2.5 {{ $divider }}"
                                x-data="{ panjang: {{ \Illuminate\Support\Str::length($balasan) }} }"
                                wire:key="balas-{{ $chatAktif->id }}"
                                x-on:balasan-terkirim.window="panjang = 0"
                            >
                                <label for="balasan-bot" class="sr-only">Balas manual untuk {{ $namaKontak }}</label>
                                <div class="rounded-xl border bg-white p-2 transition-shadow focus-within:ring-2 {{ $hp ? 'border-gray-200/90 focus-within:border-hpanel-purple/50 focus-within:ring-hpanel-purple/10' : 'border-slate-200/80 focus-within:border-indigo-400/60 focus-within:ring-indigo-100' }}">
                                    <textarea
                                        id="balasan-bot"
                                        rows="2"
                                        wire:model="balasan"
                                        placeholder="Tulis balasan untuk {{ $namaKontak }}..."
                                        class="block w-full resize-none border-0 bg-transparent px-0.5 py-0 text-[12px] leading-relaxed focus:outline-none focus:ring-0 {{ $hp ? 'text-hpanel-text placeholder:text-gray-400' : 'text-slate-700 placeholder:text-slate-400' }}"
                                        maxlength="2000"
                                        @input="panjang = [...$event.target.value].length"
                                    ></textarea>
                                    <div class="mt-1 flex items-center justify-between gap-2 border-t pt-1.5 {{ $hp ? 'border-gray-100' : 'border-slate-100' }}">
                                        <span class="text-[9.5px] tabular-nums {{ $hp ? 'text-gray-400' : 'text-slate-400 font-medium' }}"><span x-text="panjang">{{ \Illuminate\Support\Str::length($balasan) }}</span>/2000</span>
                                        <button
                                            type="button"
                                            wire:click="kirimBalasan"
                                            wire:loading.attr="disabled"
                                            wire:target="kirimBalasan"
                                            class="{{ $btnPrimary }} !h-8"
                                            aria-label="Kirim balasan"
                                        >
                                            <i data-lucide="send" class="w-3.5 h-3.5" wire:loading.remove wire:target="kirimBalasan"></i>
                                            <i data-lucide="loader-2" class="w-3.5 h-3.5 animate-spin" wire:loading wire:target="kirimBalasan"></i>
                                            <span>Kirim</span>
                                        </button>
                                    </div>
                                </div>
                                @error('balasan')
                                    <p class="mt-1 text-[10.5px] font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @else
        @include('livewire.backend.laporan.partials.pengaturan-bot')
    @endif
</div>
