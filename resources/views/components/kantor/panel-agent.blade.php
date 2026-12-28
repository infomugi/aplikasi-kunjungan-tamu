@props([
    'agent' => null,
    'status' => [],
    'ruangan' => [],
])

@php
    $st = $status[$agent['status']] ?? ['label' => $agent['status'], 'ikon' => 'circle', 'warna' => 'antre'];
    $ruangNama = $ruangan[$agent['ruangan']]['nama'] ?? $agent['ruangan'];
    $riwayat = array_slice((array) ($agent['riwayat'] ?? []), -6);
@endphp

@if($agent)
<div class="kantor-agent" style="--k-status: var(--k-{{ $st['warna'] }});">
    <div class="kantor-panel__judul">
        <h2>Detail agent</h2>
        <button type="button" class="kantor-btn kantor-btn--ikon" wire:click="tutup" aria-label="Tutup detail (Esc)">
            <i data-lucide="x"></i>
        </button>
    </div>

    <div class="kantor-agent__kepala">
        <span class="kantor-avatar" aria-hidden="true">{{ $agent['inisial'] }}</span>
        <div style="min-width:0; flex:1;">
            <p class="kantor-agent__nama">{{ $agent['nama'] }}</p>
            <p class="kantor-agent__meta">{{ $agent['peran'] }}</p>
            <p class="kantor-agent__meta">{{ $agent['id'] }} · {{ $agent['model'] }}</p>
        </div>
        <span class="kantor-badge">
            <i data-lucide="{{ $st['ikon'] }}"></i>
            {{ $st['label'] }}
        </span>
    </div>

    <p style="margin:10px 0 6px; font-size:0.74rem; line-height:1.5; color:var(--k-ink-lemah);">{{ $st['teks'] }}</p>

    <div style="display:grid; gap:6px; margin-bottom:12px;">
        <div style="display:flex; align-items:baseline; justify-content:space-between; gap:8px;">
            <span style="font-size:0.68rem; font-weight:700; color:var(--k-ink-lemah);">Progres tahap · {{ $ruangNama }}</span>
            <span style="font-size:0.68rem; font-variant-numeric:tabular-nums;">{{ (int) round($agent['progress'] * 100) }}%</span>
        </div>
        <span class="kantor-meter"><span class="kantor-meter__isi" style="width: {{ max(2, round($agent['progress'] * 100)) }}%;"></span></span>
        <p style="margin:0; font-size:0.75rem; font-weight:600;">{{ $agent['aksi'] }}</p>
    </div>

    <dl class="kantor-dl" style="margin-bottom:12px;">
        <div class="kantor-dl__item">
            <dt>Tugas aktif</dt>
            <dd style="font-weight:600; font-size:0.74rem; line-height:1.4;">{{ $agent['tugas'] }}</dd>
        </div>
        <div class="kantor-dl__item">
            <dt>Durasi tugas</dt>
            <dd>{{ $agent['durasiDetik'] }}s <span style="font-weight:500; color:var(--k-ink-lemah);">· mulai {{ $agent['mulaiPada'] }}</span></dd>
        </div>
        <div class="kantor-dl__item">
            <dt>Token masuk</dt>
            <dd>{{ number_format($agent['tokenIn'], 0, ',', '.') }}</dd>
        </div>
        <div class="kantor-dl__item">
            <dt>Token keluar</dt>
            <dd>{{ number_format($agent['tokenOut'], 0, ',', '.') }}</dd>
        </div>
        <div class="kantor-dl__item" style="grid-column: 1 / -1;">
            <dt>Sesi</dt>
            <dd style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size:0.72rem;">{{ $agent['sesi'] }}</dd>
        </div>
    </dl>

    @if($agent['ringkas'] !== '')
        <div class="kantor-note" style="margin-bottom:10px;">
            <i data-lucide="circle-check-big"></i>
            <span>{{ $agent['ringkas'] }}</span>
        </div>
    @endif

    <p style="font-size:0.655rem; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; color:var(--k-ink-lemah); margin:0 0 5px;">
        5 pemanggilan tool terakhir
    </p>
    <ul class="kantor-list" style="margin-bottom:12px;">
        @forelse(array_slice($agent['toolCallTerkini'], 0, 5) as $tool)
            <li class="kantor-list__item">
                <i data-lucide="chevron-right"></i>
                <code>{{ $tool }}</code>
            </li>
        @empty
            <li class="kantor-list__item">
                <i data-lucide="moon"></i>
                <span>Monitor padam — agent sedang antre.</span>
            </li>
        @endforelse
    </ul>

    <p style="font-size:0.655rem; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; color:var(--k-ink-lemah); margin:0 0 5px;">
        Riwayat {{ count($riwayat) }} peristiwa
    </p>
    <ul class="kantor-list">
        @forelse(array_reverse($riwayat) as $riw)
            <li class="kantor-list__item" style="--k-status: var(--k-{{ $status[$riw['status']]['warna'] ?? 'antre' }});">
                <i data-lucide="{{ $status[$riw['status']]['ikon'] ?? 'circle' }}"></i>
                <span style="font-variant-numeric:tabular-nums; color:var(--k-ink-lemah); font-size:0.68rem;">{{ $riw['waktu'] }}</span>
                <span style="min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $riw['pesan'] }}</span>
            </li>
        @empty
            <li class="kantor-list__item"><i data-lucide="history"></i><span>Belum ada riwayat untuk benih ini.</span></li>
        @endforelse
    </ul>
</div>
@endif
