@props([
    'kpi' => [],
    'status' => [],
    'jam' => [],
])

@php
    $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    $sekat = [
        ['kunci' => 'bekerja', 'ikon' => 'terminal', 'nilai' => $kpi['bekerja'], 'judul' => 'Agent bekerja', 'catatan' => 'dari '.$kpi['jumlahAgent'].' agent'],
        ['kunci' => 'berpikir', 'ikon' => 'brain', 'nilai' => $kpi['berpikir'], 'judul' => 'Agent berpikir', 'catatan' => 'membaca kode / papan'],
        ['kunci' => 'antre', 'ikon' => 'hourglass', 'nilai' => $kpi['antre'], 'judul' => 'Agent antre', 'catatan' => 'di lounge & lobi'],
        ['kunci' => 'selesai', 'ikon' => 'circle-check-big', 'nilai' => $kpi['selesai'], 'judul' => 'Selesai', 'catatan' => 'hasil tayang di lobi'],
        ['kunci' => 'error', 'ikon' => 'triangle-alert', 'nilai' => $kpi['error'], 'judul' => 'Terhambat', 'catatan' => 'menunggu pemulihan'],
    ];
@endphp

<div class="kantor-kpi" role="group" aria-label="Indikator kerja agent">
    @foreach($sekat as $k)
        <div class="kantor-kpi__kotak" style="--k-status: var(--k-{{ $status[$k['kunci']]['warna'] ?? 'antre' }});">
            <p class="kantor-kpi__atas">
                <i data-lucide="{{ $k['ikon'] }}"></i>
                {{ $k['judul'] }}
            </p>
            <p class="kantor-kpi__angka">{{ $angka($k['nilai']) }}</p>
            <p class="kantor-kpi__catatan">{{ $k['catatan'] }}</p>
        </div>
    @endforeach

    <div class="kantor-kpi__kotak" style="--k-status: var(--k-teal);">
        <p class="kantor-kpi__atas">
            <i data-lucide="wrench"></i>
            Total pemanggilan tool
        </p>
        <p class="kantor-kpi__angka">{{ $angka($kpi['totalToolCall']) }}</p>
        <p class="kantor-kpi__catatan">{{ $kpi['jumlahAgent'] }} agent · tick {{ $jam['tick'] ?? 0 }} berjalan</p>
    </div>

    <div class="kantor-kpi__kotak" style="--k-status: var(--k-violet);">
        <p class="kantor-kpi__atas">
            <i data-lucide="coins"></i>
            Total token
        </p>
        <p class="kantor-kpi__angka">{{ $angka($kpi['totalToken']) }}</p>
        <span class="kantor-meter" style="margin-top:5px;">
            <span class="kantor-meter__isi" style="width: {{ min(100, (int) $kpi['persenToken']) }}%; --k-status: var(--k-violet);"></span>
        </span>
        <p class="kantor-kpi__catatan">
            {{ $angka($kpi['tokenIn']) }} masuk · {{ $angka($kpi['tokenOut']) }} keluar · batas {{ $angka($kpi['batasToken']) }}/sesi
        </p>
    </div>

    <div class="kantor-kpi__kotak" style="--k-status: var(--k-cyan);">
        <p class="kantor-kpi__atas">
            <i data-lucide="timer"></i>
            Rata-rata durasi tugas
        </p>
        <p class="kantor-kpi__angka">{{ $angka($kpi['rataDurasi']) }}<span style="font-size:0.72rem; font-weight:600;">s</span></p>
        <p class="kantor-kpi__catatan">{{ $kpi['jumlahTugas'] }} tugas selesai · sisanya sedang berjalan</p>
    </div>

    <div class="kantor-kpi__kotak" style="--k-status: var(--k-amber);">
        <p class="kantor-kpi__atas">
            <i data-lucide="arrow-left-right"></i>
            Pindah ruangan
        </p>
        <p class="kantor-kpi__angka">{{ $angka($kpi['handoff']) }}</p>
        <p class="kantor-kpi__catatan">{{ $kpi['jumlahRuangan'] }} ruangan · {{ $kpi['jumlahMeja'] }} meja kerja</p>
    </div>
</div>
