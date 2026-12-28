@props([
    'peristiwa' => [],
    'status' => [],
    'judul' => 'Arus peristiwa',
    'ikon' => 'activity',
    'id' => 'kantor-stream',
])

<div class="kantor-kotak kantor-kotak--pad" style="min-width:0;">
    <div class="kantor-panel__judul">
        <h2>{{ $judul }}</h2>
        <span class="kantor-jam">
            <i data-lucide="{{ $ikon }}"></i>
            {{ count($peristiwa) }}
        </span>
    </div>

    <ol class="kantor-stream" id="{{ $id }}" data-kantor-stream aria-live="polite" aria-relevant="additions text">
        @forelse($peristiwa as $evt)
            @php $st = $status[$evt['status']] ?? ['ikon' => 'circle', 'warna' => 'antre']; @endphp
            <li class="kantor-stream__item" style="--k-status: var(--k-{{ $st['warna'] }});">
                <span class="kantor-stream__waktu">{{ $evt['waktu'] }}</span>
                <span class="kantor-stream__titik" aria-hidden="true"></span>
                <span class="kantor-stream__pesan">
                    <b>{{ $evt['agent'] }}</b> {{ $evt['pesan'] }}
                    <span>{{ $st['label'] ?? $evt['jenis'] }} · {{ $evt['jenis'] }}</span>
                </span>
            </li>
        @empty
            <li class="kantor-stream__item">
                <span class="kantor-stream__waktu">—</span>
                <span class="kantor-stream__titik" aria-hidden="true"></span>
                <span class="kantor-stream__pesan">Belum ada peristiwa pada tick ini.</span>
            </li>
        @endforelse
    </ol>
</div>
