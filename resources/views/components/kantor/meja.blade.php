@props([
    'meja' => [],
    'agent' => null,
    'status' => [],
    'terpilih' => false,
    'redup' => false,
])

@php
    $st = $agent ? ($status[$agent['status']] ?? null) : null;
    $kunci = $agent['status'] ?? 'kosong';
    $label = $st['label'] ?? 'Kosong';
    $ikon = $st['ikon'] ?? 'square';
    $nama = $agent['nama'] ?? 'Meja kosong';
    $skrin = $agent['toolCallTerkini'] ?? [];
    $gelembung = $agent['gelembung'] ?? 'Tidak ada tugas berjalan';
@endphp

<button
    type="button"
    class="kantor-desk"
    data-kantor-desk="{{ $meja['id'] }}"
    data-kantor-status="{{ $kunci }}"
    data-kantor-arah="{{ $meja['arah'] ?? 'timur' }}"
    data-kantor-berjalan="{{ $agent && ($agent['berjalan'] ?? false) ? '1' : '0' }}"
    data-kantor-redup="{{ $redup ? '1' : '0' }}"
    style="--x: {{ $meja['x'] }}px; --y: {{ $meja['y'] }}px; --z: {{ $meja['z'] }}; --k-ak: var(--k-{{ $agent['warna'] ?? 'slate' }});"
    @if($agent) wire:click="pilih('{{ $agent['id'] }}')" @else disabled @endif
    @if($agent) @click="bukaSheet()" @endif
    aria-pressed="{{ $terpilih ? 'true' : 'false' }}"
    aria-label="{{ $agent ? $nama.' — '.$label.' di '.$meja['ruangan'] : 'Meja kosong di '.$meja['ruangan'] }}"
>
    <span class="kantor-desk__halo" aria-hidden="true"></span>

    <svg class="kantor-desk__svg" viewBox="0 0 132 118" role="presentation" aria-hidden="true">
        <ellipse class="kantor-desk__bayangan" cx="70" cy="105" rx="44" ry="13"></ellipse>

        {{-- kursi: dudukan berlian + sandaran menjulang --}}
        <g class="kantor-kursi">
            <path class="kantor-kursi__dudukan" d="M40 78 L52 84 L40 90 L28 84 Z"></path>
            <path class="kantor-kursi__sandaran" d="M28 84 L40 78 L40 64 L28 70 Z"></path>
            <path class="kantor-kursi__kaki" d="M40 90 L40 98"></path>
        </g>

        {{-- permukaan meja 2:1 --}}
        <g class="kantor-meja">
            <path class="kantor-meja__sisi" d="M70 108 L108 89 L108 95 L70 114 Z"></path>
            <path class="kantor-meja__sisi" d="M32 89 L70 108 L70 114 L32 95 Z"></path>
            <path class="kantor-meja__atas" d="M70 70 L108 89 L70 108 L32 89 Z"></path>
        </g>

        {{-- monitor: badan + layar + dudukan --}}
        <g class="kantor-monitor">
            <path class="kantor-monitor__dudukan" d="M62 76 L78 76 L82 84 L58 84 Z"></path>
            <rect class="kantor-monitor__badan" x="46" y="40" width="48" height="36" rx="4"></rect>
            <rect class="kantor-monitor__layar" x="49" y="43" width="42" height="30" rx="2"></rect>
            @if($kunci === 'kosong')
                <path class="kantor-monitor__mati" d="M49 43 L91 73 M91 43 L49 73"></path>
            @endif
        </g>
        <path class="kantor-keyboard" d="M70 92 L88 101 L70 110 L52 101 Z"></path>

        {{-- figur agent abstrak (bukan foto) --}}
        @if($agent)
            <g class="kantor-person kantor-person--tangan">
                <path class="kantor-leg" d="M104 100 L104 110 M110 100 L110 110"></path>
                <path class="kantor-baju kantor-person__badan" d="M98 80 h18 v16 a4 4 0 0 1 -4 4 h-10 a4 4 0 0 1 -4 -4 Z"></path>
                <path class="kantor-kulit kantor-person__lengan" d="M98 84 L88 92"></path>
                <circle class="kantor-kulit kantor-person__tangan" cx="87" cy="93" r="2.6"></circle>
                <circle class="kantor-kulit kantor-person__kepala" cx="107" cy="72" r="8"></circle>
                <path class="kantor-rambut" d="M99 70 a8 8 0 0 1 16 0 Z"></path>
                @if($kunci === 'error')
                    <path class="kantor-tangan--angkat" d="M116 84 L122 74"></path>
                @endif
            </g>
        @endif
    </svg>

    @if($agent)
        <span class="kantor-desk__lampu" aria-hidden="true"></span>

        <span class="kantor-skrin__teks" aria-hidden="true">
            @foreach(array_slice($skrin, 0, 3) as $baris)
                <span>{{ $baris }}</span>
            @endforeach
            @if($skrin === [])
                <em>{{ $label }}</em>
            @endif
        </span>

        <span class="kantor-gelembung">{{ $gelembung }}</span>

        <span class="kantor-desk__plat">
            <i data-lucide="{{ $ikon }}"></i>
            <span class="kantor-desk__plat-inisial">{{ $agent['inisial'] }}</span>
            <span class="kantor-desk__plat-nama">· {{ $nama }}</span>
        </span>
    @else
        <span class="kantor-desk__plat kantor-desk__plat--kosong">{{ $meja['id'] }}</span>
    @endif

    <span class="kantor-sr">{{ $agent ? $gelembung : 'Meja kosong' }}</span>
</button>
