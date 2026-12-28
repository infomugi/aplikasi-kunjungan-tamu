@props([
    'halaman' => [],
    'slotMap' => [],
    'masterAktif' => true,
    'sorotan' => [],
    'statusBlok' => [],
    'bisaFilter' => false,
])

@php
    $kunciTerpetakan = [];
    foreach ($halaman as $defHalaman) {
        foreach ($defHalaman['zona'] as $zona) {
            if (! empty($zona['kunci'])) {
                $kunciTerpetakan[] = $zona['kunci'];
            }
        }
    }

    $kustom = [];
    foreach ($slotMap as $kunciSlot => $dataSlot) {
        if (! in_array($kunciSlot, $kunciTerpetakan, true)) {
            $kustom[$kunciSlot] = $dataSlot;
        }
    }

    $adaSlotZona = false;
    foreach ($halaman as $defHalaman) {
        foreach ($defHalaman['zona'] as $zona) {
            if (($zona['tipe'] ?? '') === 'slot') {
                $adaSlotZona = true;
                break 2;
            }
        }
    }

    $statusSlot = function (string $kunci) use ($slotMap, $masterAktif): ?string {
        if (! array_key_exists($kunci, $slotMap)) {
            return null;
        }

        if (! $masterAktif) {
            return 'master-off';
        }

        return ! empty($slotMap[$kunci]['status']) ? 'aktif' : 'nonaktif';
    };

    $kelasKotakSlot = [
        'aktif' => 'border-emerald-300 bg-white',
        'nonaktif' => 'border-slate-300 bg-slate-50',
        'master-off' => 'border-amber-200 bg-amber-50',
        'tanpa-data' => 'border-slate-200 bg-white',
    ];

    $kelasBadgeSlot = [
        'aktif' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'nonaktif' => 'bg-slate-100 text-slate-500 border-slate-200',
        'master-off' => 'bg-amber-50 text-amber-700 border-amber-200',
        'tanpa-data' => 'bg-slate-100 text-slate-500 border-slate-200',
    ];

    $labelBadgeSlot = [
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
        'master-off' => 'Master off',
        'tanpa-data' => 'Tanpa data',
    ];
@endphp

<div class="space-y-4">

    {{-- LEGEND --}}
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Keterangan</span>
        <span class="inline-flex items-center gap-1.5 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Slot aktif
        </span>
        <span class="inline-flex items-center gap-1.5 rounded border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500">
            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Slot nonaktif
        </span>
        @if($adaSlotZona && ! empty($slotMap))
            <span class="inline-flex items-center gap-1.5 rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Master iklan off
            </span>
        @endif
        <span class="inline-flex items-center gap-1.5 rounded border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-bold text-slate-600">
            <span class="h-2 w-2 rounded border-2 border-dashed border-slate-400"></span> Kotak iklan
        </span>
        <span class="inline-flex items-center gap-1.5 rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-bold text-slate-600">
            Konten halaman
        </span>
    </div>

    @if($adaSlotZona && empty($slotMap))
        <p class="text-[10.5px] text-slate-500">
            Status slot iklan tidak dimuat di sini. Buka <span class="font-bold">Iklan → Slot &amp; Pengaturan</span> untuk melihat status aktif/nonaktif tiap kotak.
        </p>
    @endif

    @foreach($halaman as $defHalaman)
        @php
            $zonaUtama = array_values(array_filter($defHalaman['zona'], fn ($z) => ($z['kolom'] ?? 'utama') === 'utama'));
            $zonaSisi = array_values(array_filter($defHalaman['zona'], fn ($z) => ($z['kolom'] ?? 'utama') === 'sisi'));
            $duaKolom = ! empty($defHalaman['dua_kolom']) && $zonaSisi !== [];
        @endphp

        <div class="rounded-2xl border border-slate-200/80 bg-white p-4 space-y-3" wire:key="peta-halaman-{{ $loop->index }}">

            {{-- JUDUL HALAMAN --}}
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-[12.5px] font-extrabold text-slate-900">{{ $defHalaman['label'] }}</p>
                    <p class="text-[10.5px] text-slate-500 leading-snug">{{ $defHalaman['deskripsi'] }}</p>
                </div>
                @if(! empty($defHalaman['route']))
                    <a href="{{ route($defHalaman['route']) }}" target="_blank" rel="noopener"
                        class="inline-flex items-center gap-1 rounded border border-slate-200 bg-white px-2 py-1 text-[10px] font-bold text-slate-600">
                        <i data-lucide="external-link" class="w-3 h-3"></i>
                        <span>{{ $defHalaman['label_tautan'] ?: 'Buka halaman' }}</span>
                    </a>
                @endif
            </div>

            {{-- MINI WIREFRAME --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">

                    <div class="{{ $duaKolom ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-2">
                        @foreach($zonaUtama as $zona)
                            @if(($zona['tipe'] ?? 'konten') === 'konten')
                                <div class="rounded border border-slate-200 bg-white px-2.5 py-1.5 text-[10.5px] font-semibold text-slate-600">
                                    {{ $zona['judul'] }}
                                </div>
                            @elseif(($zona['tipe'] ?? '') === 'slot')
                                @php
                                    $kunciZona = (string) $zona['kunci'];
                                    $statusZona = $statusSlot($kunciZona);
                                    $kunciKelas = $statusZona ?? 'tanpa-data';
                                    $dataZona = $slotMap[$kunciZona] ?? null;
                                    $kelompokZona = $dataZona['kelompok']
                                        ?? (str_contains($kunciZona, '.') ? explode('.', $kunciZona)[0] : 'global');
                                @endphp
                                <div
                                    @if($bisaFilter) wire:click="setFilterKelompok('{{ $kelompokZona }}')" title="Filter tabel ke kelompok {{ $kelompokZona }}" @endif
                                    class="rounded border-2 border-dashed px-2.5 py-2 space-y-1 {{ $kelasKotakSlot[$kunciKelas] }} {{ $bisaFilter ? 'cursor-pointer' : '' }}">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-[9px] font-extrabold uppercase tracking-wider text-slate-400">{{ $zona['judul'] ?? 'Slot iklan' }}</span>
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded border text-[9px] font-extrabold uppercase tracking-wider {{ $kelasBadgeSlot[$kunciKelas] }}">
                                            {{ $labelBadgeSlot[$kunciKelas] }}
                                        </span>
                                    </div>
                                    <p class="text-[10.5px] font-bold text-slate-800 leading-snug line-clamp-2">{{ $dataZona['nama'] ?? $zona['judul'] }}</p>
                                    <p class="font-mono text-[10px] text-slate-500 truncate">{{ $kunciZona }}</p>
                                    @if(! empty($zona['catatan']))
                                        <p class="text-[10px] text-slate-500 leading-snug">{{ $zona['catatan'] }}</p>
                                    @endif
                                    @if(! empty($zona['penanda']))
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[9px] font-bold text-slate-500">{{ $zona['penanda'] }}</span>
                                    @endif
                                </div>
                            @elseif(($zona['tipe'] ?? '') === 'blok')
                                @php
                                    $idBlok = (string) ($zona['blok'] ?? '');
                                    $statusBlokIni = $statusBlok[$idBlok] ?? null;
                                    $disorot = in_array($idBlok, $sorotan, true);
                                @endphp
                                <div class="rounded border-2 px-2.5 py-2 space-y-1 {{ $disorot ? 'border-emerald-400 bg-emerald-50' : 'border-slate-200 bg-white' }}">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-[9px] font-extrabold uppercase tracking-wider text-slate-400">Blok video</span>
                                        <div class="flex items-center gap-1">
                                            @if($disorot)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-100 border border-emerald-200 text-[9px] font-extrabold text-emerald-700">Sorotan tab ini</span>
                                            @endif
                                            @if($statusBlokIni === true)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-[9px] font-extrabold text-emerald-700">Blok tampil</span>
                                            @elseif($statusBlokIni === false)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-[9px] font-extrabold text-rose-700">Blok disembunyikan</span>
                                            @else
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[9px] font-extrabold text-slate-500">Blok video</span>
                                            @endif
                                        </div>
                                    </div>
                                    <p class="text-[10.5px] font-bold text-slate-800 leading-snug">{{ $zona['judul'] }}</p>
                                    @if(! empty($zona['catatan']))
                                        <p class="text-[10px] text-slate-500 leading-snug">{{ $zona['catatan'] }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>

                    @if($duaKolom)
                        <div class="lg:col-span-4 space-y-2">
                            <div class="text-[9px] font-extrabold uppercase tracking-wider text-slate-400">Sidebar kanan</div>
                            @foreach($zonaSisi as $zona)
                                @if(($zona['tipe'] ?? 'konten') === 'konten')
                                    <div class="rounded border border-slate-200 bg-white px-2.5 py-1.5 text-[10.5px] font-semibold text-slate-600">
                                        {{ $zona['judul'] }}
                                    </div>
                                @elseif(($zona['tipe'] ?? '') === 'slot')
                                    @php
                                        $kunciZona = (string) $zona['kunci'];
                                        $statusZona = $statusSlot($kunciZona);
                                        $kunciKelas = $statusZona ?? 'tanpa-data';
                                        $dataZona = $slotMap[$kunciZona] ?? null;
                                        $kelompokZona = $dataZona['kelompok']
                                            ?? (str_contains($kunciZona, '.') ? explode('.', $kunciZona)[0] : 'global');
                                    @endphp
                                    <div
                                        @if($bisaFilter) wire:click="setFilterKelompok('{{ $kelompokZona }}')" title="Filter tabel ke kelompok {{ $kelompokZona }}" @endif
                                        class="rounded border-2 border-dashed px-2.5 py-2 space-y-1 {{ $kelasKotakSlot[$kunciKelas] }} {{ $bisaFilter ? 'cursor-pointer' : '' }}">
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="text-[9px] font-extrabold uppercase tracking-wider text-slate-400">{{ $zona['judul'] ?? 'Slot iklan' }}</span>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded border text-[9px] font-extrabold uppercase tracking-wider {{ $kelasBadgeSlot[$kunciKelas] }}">
                                                {{ $labelBadgeSlot[$kunciKelas] }}
                                            </span>
                                        </div>
                                        <p class="text-[10.5px] font-bold text-slate-800 leading-snug line-clamp-2">{{ $dataZona['nama'] ?? $zona['judul'] }}</p>
                                        <p class="font-mono text-[10px] text-slate-500 truncate">{{ $kunciZona }}</p>
                                        @if(! empty($zona['catatan']))
                                            <p class="text-[10px] text-slate-500 leading-snug">{{ $zona['catatan'] }}</p>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                <p class="text-[9px] text-slate-400 leading-snug">Versi mobile: kolom utama dan sidebar bertumpuk; kedua blok video beranda tetap full-width.</p>
            </div>

            @if(! empty($defHalaman['catatan']))
                <ul class="space-y-1">
                    @foreach($defHalaman['catatan'] as $catatan)
                        <li class="flex items-start gap-1.5 text-[10.5px] text-slate-500 leading-snug">
                            <span class="text-slate-400">•</span>
                            <span>{{ $catatan }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endforeach

    {{-- SLOT KUSTOM / TIDAK TERPETAKAN --}}
    @if(! empty($kustom))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 space-y-2">
            <p class="text-[11px] font-extrabold text-amber-900">
                Tidak terpetakan / Slot kustom ({{ count($kustom) }})
            </p>
            <p class="text-[10.5px] text-amber-800 leading-snug">
                Kunci ini dibuat manual oleh admin dan tidak ada di peta statis halaman. Posisi nyatanya bergantung pada blade yang merujuk kunci tersebut.
            </p>
            <div class="flex flex-wrap gap-1.5">
                @foreach($kustom as $kunciKustom => $dataKustom)
                    <span class="inline-flex flex-col rounded bg-white border border-amber-200 px-2 py-1">
                        <span class="font-mono text-[10px] font-bold text-amber-900">{{ $kunciKustom }}</span>
                        @if(! empty($dataKustom['nama']))
                            <span class="text-[9px] text-amber-700">{{ $dataKustom['nama'] }}</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    @endif
</div>