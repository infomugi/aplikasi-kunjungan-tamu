@props([
    'perabot' => [],
])

@php
    $jenis = $perabot['jenis'] ?? 'tanaman';
    $ukuran = [
        'whiteboard' => [110, 74],
        'papan' => [78, 62],
        'rak-buku' => [66, 74],
        'sofa' => [86, 50],
        'koafe' => [54, 58],
        'printer' => [50, 40],
        'resepsionis' => [104, 56],
        'rak-server' => [64, 96],
        'panel-webhook' => [74, 66],
        'tanaman' => [34, 52],
    ][$jenis] ?? [40, 44];
@endphp

<div
    class="kantor-perabot"
    data-kantor-perabot="{{ $jenis }}"
    style="--x: {{ $perabot['x'] }}px; --y: {{ $perabot['y'] }}px; --z: {{ $perabot['z'] }}; --k-lebar: {{ $ukuran[0] }}px; --k-tinggi: {{ $ukuran[1] }}px;"
    aria-hidden="true"
>
    <svg width="{{ $ukuran[0] }}" height="{{ $ukuran[1] }}" viewBox="0 0 {{ $ukuran[0] }} {{ $ukuran[1] }}">
        @switch($jenis)
            @case('whiteboard')
                <path class="kantor-perabot__sisi" d="M6 60 L55 84 L55 14 L6 -10 Z"></path>
                <path class="kantor-perabot__papan" d="M104 60 L55 84 L55 14 L104 -10 Z"></path>
                <path class="kantor-perabot__garis" d="M64 26 L96 42 M64 36 L92 50 M64 46 L86 57"></path>
                <path class="kantor-perabot__kaki" d="M55 84 L55 74 M30 66 L30 58 M80 66 L80 58"></path>
                @break

            @case('papan')
                <path class="kantor-perabot__papan" d="M74 46 L39 62 L39 16 L74 0 Z"></path>
                <path class="kantor-perabot__sisi" d="M4 46 L39 62 L39 16 L4 0 Z"></path>
                <path class="kantor-perabot__catatan" d="M10 12 h10 v9 h-10 Z M24 18 h10 v9 h-10 Z M12 28 h10 v9 h-10 Z"></path>
                @break

            @case('rak-buku')
                <path class="kantor-perabot__sisi" d="M62 54 L33 68 L33 20 L62 6 Z"></path>
                <path class="kantor-perabot__papan" d="M4 54 L33 68 L33 20 L4 6 Z"></path>
                <path class="kantor-perabot__garis" d="M8 20 L30 31 M8 34 L30 45 M8 48 L30 59"></path>
                <path class="kantor-perabot__buku" d="M10 14 h4 v8 h-4 Z M16 17 h4 v8 h-4 Z M22 20 h4 v8 h-4 Z"></path>
                @break

            @case('sofa')
                <path class="kantor-perabot__bantal" d="M78 30 L43 46 L43 24 L78 8 Z"></path>
                <path class="kantor-perabot__sisi" d="M8 30 L43 46 L43 24 L8 8 Z"></path>
                <path class="kantor-perabot__sandaran" d="M8 8 L43 24 L78 8 L43 -8 Z"></path>
                <path class="kantor-perabot__kaki" d="M14 40 L14 47 M72 40 L72 47"></path>
                @break

            @case('koafe')
                <path class="kantor-perabot__sisi" d="M50 40 L27 50 L27 22 L50 12 Z"></path>
                <path class="kantor-perabot__papan" d="M4 40 L27 50 L27 22 L4 12 Z"></path>
                <path class="kantor-perabot__cangkir" d="M14 6 a5 5 0 0 1 10 0 v7 a5 5 0 0 1 -10 0 Z M24 8 a4 4 0 0 1 0 6"></path>
                @break

            @case('printer')
                <path class="kantor-perabot__sisi" d="M46 26 L24 36 L24 16 L46 6 Z"></path>
                <path class="kantor-perabot__papan" d="M4 26 L24 36 L24 16 L4 6 Z"></path>
                <path class="kantor-perabot__kertas" d="M14 2 L34 12 L34 20 L14 10 Z"></path>
                @break

            @case('resepsionis')
                <path class="kantor-perabot__sisi" d="M98 40 L52 62 L52 28 L98 6 Z"></path>
                <path class="kantor-perabot__papan" d="M6 40 L52 62 L52 28 L6 6 Z"></path>
                <path class="kantor-perabot__top" d="M52 6 L98 -6 L52 -18 L6 -6 Z"></path>
                <path class="kantor-perabot__catatan" d="M20 22 h14 v6 h-14 Z"></path>
                @break

            @case('rak-server')
                <path class="kantor-perabot__sisi" d="M60 74 L32 88 L32 18 L60 4 Z"></path>
                <path class="kantor-perabot__papan" d="M4 74 L32 88 L32 18 L4 4 Z"></path>
                <path class="kantor-perabot__unit" d="M8 14 L28 24 M8 28 L28 38 M8 42 L28 52 M8 56 L28 66"></path>
                <circle class="kantor-perabot__led" cx="12" cy="20" r="1.7"></circle>
                <circle class="kantor-perabot__led" cx="12" cy="34" r="1.7"></circle>
                <circle class="kantor-perabot__led" cx="12" cy="48" r="1.7"></circle>
                <circle class="kantor-perabot__led kantor-perabot__led--aktif" cx="12" cy="62" r="1.7"></circle>
                @break

            @case('panel-webhook')
                <path class="kantor-perabot__papan" d="M70 48 L37 64 L37 20 L70 4 Z"></path>
                <path class="kantor-perabot__sisi" d="M4 48 L37 64 L37 20 L4 4 Z"></path>
                <path class="kantor-perabot__gelombang" d="M10 30 q7 -10 14 0 t14 0"></path>
                <path class="kantor-perabot__gelombang" d="M10 42 q7 -10 14 0 t14 0"></path>
                @break

            @default
                {{-- tanaman pot: peninggi ruang paling murah --}}
                <path class="kantor-perabot__pot" d="M11 34 h12 l-2 16 h-8 Z"></path>
                <path class="kantor-perabot__daun" d="M17 34 c-10 -6 -8 -20 0 -26 c8 6 10 20 0 26 Z"></path>
                <path class="kantor-perabot__daun kantor-perabot__daun--sisi" d="M17 26 c-8 -2 -12 -10 -10 -16 c7 2 11 8 10 16 Z"></path>
                <path class="kantor-perabot__daun kantor-perabot__daun--sisi" d="M17 26 c8 -2 12 -10 10 -16 c-7 2 -11 8 -10 16 Z"></path>
            @endswitch
    </svg>
</div>
