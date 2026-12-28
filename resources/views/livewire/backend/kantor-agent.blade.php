@php
    $rumus = fn (int $n) => number_format($n, 0, ',', '.');
    $sudut = $denah['sudut'];

    // Satu agent per meja. 22 meja denah selalu tampil; meja lorong (ruangan penuh)
    // ditambahkan dari data agent supaya tidak ada dua agent berbagi satu meja.
    $agentMeja = [];
    foreach ($agent as $a) {
        $agentMeja[$a['mejaId']] = $a;
    }

    $mejaTampil = $meja;
    $adaMeja = array_column($meja, 'id');
    foreach ($agent as $a) {
        if (! in_array($a['mejaId'], $adaMeja, true) && isset($a['meja'])) {
            $mejaTampil[] = $a['meja'];
            $adaMeja[] = $a['mejaId'];
        }
    }

    // Perabot digabung lintas ruangan lalu diurutkan kedalaman sekali (painter's algorithm).
    $perabot = [];
    foreach ($ruangan as $r) {
        foreach ($r['perabot'] as $p) {
            $perabot[] = $p + ['ruangan' => $r['key'], 'zona' => $r['warna']];
        }
    }
    usort($perabot, fn (array $a, array $b): int => $a['z'] <=> $b['z']);

    $partisi = [];
    foreach ($ruangan as $r) {
        foreach ($r['partisi'] as $p) {
            $partisi[] = $p + ['zona' => $r['warna']];
        }
    }

    $terfiltrId = array_column($terfiltr, 'id');

    // Nama pendek untuk chip di layar sempit: buang kata "Ruang"/"Lobi" lalu potong frasa "&".
    $pendek = [];
    foreach ($ruangan as $k => $r) {
        $pendek[$k] = trim(explode('&', trim(preg_replace('/^(ruang|lobi)\s+/i', '', $r['nama'])))[0]);
    }

    $hitungStatus = array_fill_keys(array_keys($status), 0);
    foreach ($agent as $a) {
        $hitungStatus[$a['status']] = ($hitungStatus[$a['status']] ?? 0) + 1;
    }

    // PENTING: x-data sengaja dibiaskan tanpa argumen. Nilai server yang berubah tiap
    // poll (tick, anchor, dijeda, kecepatan) dilewatkan lewat atribut data-kantor-* di
    // bawah; kalau dimasukkan ke ekspresi x-data, Livewire akan menulis ulang atribut
    // x-data tiap bingkai dan Alpine membuat ulang komponen — zoom, geseran, dan sheet
    // mobile ikut ter-reset tiap 4 detik.
@endphp

<div
    class="kantor-root"
    x-data="kantorPantau()"
    x-init="mulai()"
    :data-kantor-mode="mode"
    :style="'--k-zoom-user:' + zoom + '; --k-pan-x:' + panX + 'px; --k-pan-y:' + panY + 'px'"
    data-kantor-tick="{{ $jam['tick'] }}"
    data-kantor-dijeda="{{ $dijeda ? '1' : '0' }}"
    data-kantor-kecepatan="{{ $kecepatan }}"
    data-kantor-detik="{{ $jam['detikPerTick'] }}"
    data-kantor-anchor="{{ $jam['anchor'] }}"
    @keydown.window.escape="tutup()"
    wire:poll.4000ms="maju"
>
    <div class="kantor-app">
        {{-- ================= HEADER ================= --}}
        <header class="kantor-head">
            <div class="kantor-head__judul">
                <span class="kantor-head__ikon"><i data-lucide="building-2"></i></span>
                <div class="kantor-head__teks">
                    <h1>Kantor Agent 3D</h1>
                    <p>
                        Pantau agent bekerja di Qoder — {{ $denah['jumlahRuangan'] }} ruangan,
                        {{ $denah['jumlahMeja'] }} meja kerja, benih {{ $benih }}.
                    </p>
                </div>
            </div>

            <div class="kantor-kontrol">
                <span class="kantor-jam" aria-hidden="true">
                    <i data-lucide="clock"></i>
                    <span x-text="jamTeks()">21:00:00</span> WIB
                </span>
                <span class="kantor-jam" title="Tick simulasi berjalan">
                    <i data-lucide="gauge"></i>
                    <span>tick {{ $jam['tick'] }}</span>
                </span>

                <label class="kantor-cari">
                    <i data-lucide="search"></i>
                    <span class="kantor-sr">Cari nama agent atau tugas</span>
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="cari"
                        placeholder="Cari agent / tugas…"
                        aria-label="Cari agent atau tugas"
                    >
                    @if($cari !== '')
                        <button type="button" class="kantor-cari__bersih" wire:click="resetFilter" aria-label="Bersihkan pencarian">
                            <i data-lucide="x"></i>
                        </button>
                    @endif
                </label>

                <div class="kantor-seg" role="group" aria-label="Kecepatan simulasi">
                    @foreach([1, 2, 4] as $v)
                        <button type="button"
                                class="kantor-btn kantor-btn__seg"
                                wire:click="setKecepatan({{ $v }})"
                                aria-pressed="{{ $kecepatan === $v ? 'true' : 'false' }}">{{ $v }}×</button>
                    @endforeach
                </div>

                <button type="button" class="kantor-btn" wire:click="toggleJeda" aria-pressed="{{ $dijeda ? 'true' : 'false' }}">
                    <i data-lucide="{{ $dijeda ? 'play' : 'pause' }}"></i>
                    {{ $dijeda ? 'Lanjutkan' : 'Jeda' }}
                </button>

                <div class="kantor-seg" role="group" aria-label="Perbesaran denah">
                    <button type="button" class="kantor-btn" @click="zoomKurang()" aria-label="Perkecil denah">
                        <i data-lucide="zoom-out"></i>
                    </button>
                    <button type="button" class="kantor-btn" @click="zoomReset()" x-text="Math.round(zoom * 100) + '%'" title="Atur ulang perbesaran (100% = denah pas dalam kanvas)">100%</button>
                    <button type="button" class="kantor-btn" @click="zoomLebih()" aria-label="Perbesar denah">
                        <i data-lucide="zoom-in"></i>
                    </button>
                </div>

                <button type="button" class="kantor-btn" @click="gantiMode()" :aria-pressed="mode === 'dark' ? 'true' : 'false'">
                    <span x-show="mode === 'light'"><i data-lucide="moon"></i></span>
                    <span x-show="mode === 'dark'"><i data-lucide="sun"></i></span>
                    <span x-text="mode === 'dark' ? 'Terang' : 'Gelap'">Gelap</span>
                </button>
            </div>
        </header>

        {{-- ================= FILTER ================= --}}
        <div class="kantor-kotak kantor-kotak--pad" style="display:grid; gap:8px;">
            <div class="kantor-chips">
                <span style="font-size:0.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--k-ink-lemah);">Status</span>
                @foreach($status as $k => $s)
                    <button type="button"
                            class="kantor-chip"
                            style="--k-chip: var(--k-{{ $s['warna'] }});"
                            wire:click="setFilterStatus('{{ $k }}')"
                            aria-pressed="{{ $filterStatus === $k ? 'true' : 'false' }}">
                        <span class="kantor-chip__titik" aria-hidden="true"></span>
                        <i data-lucide="{{ $s['ikon'] }}" style="width:12px;height:12px;"></i>
                        <span class="kantor-chip__label">{{ $s['label'] }}</span>
                        <span class="kantor-chip__angka">{{ $hitungStatus[$k] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>
            <div class="kantor-chips">
                <span style="font-size:0.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--k-ink-lemah);">Ruangan</span>
                @foreach($ruangan as $k => $r)
                    <button type="button"
                            class="kantor-chip kantor-chip--ruangan"
                            style="--k-chip: var(--k-{{ $r['warna'] }});"
                            wire:click="setFilterRuangan('{{ $k }}')"
                            aria-pressed="{{ $filterRuangan === $k ? 'true' : 'false' }}">
                        <span class="kantor-chip__label">{{ $r['nama'] }}</span>
                        <span class="kantor-chip__label kantor-chip__label--pendek">{{ $pendek[$k] ?? $r['nama'] }}</span>
                        <span class="kantor-chip__angka">{{ $r['penghuni'] }}</span>
                    </button>
                @endforeach
                @if($filterStatus !== '' || $filterRuangan !== '' || $cari !== '')
                    <button type="button" class="kantor-btn" wire:click="resetFilter">
                        <i data-lucide="filter-x"></i> Bersihkan filter
                    </button>
                @endif
                <span class="kantor-hint" style="margin-left:auto;">
                    {{ count($terfiltr) }} dari {{ count($agent) }} agent tampil · klik meja untuk detail, Tab untuk berpindah
                </span>
            </div>
        </div>

        {{-- ================= KANVAS + PANEL ================= --}}
        <div class="kantor-main">
            <section class="kantor-viewport"
                     style="min-width:0;"
                     :data-kantor-drag="menyeret ? '1' : '0'"
                     @pointerdown="mulaiSeret($event)"
                     @pointermove="geser($event)"
                     @pointerup="lepasSeret()"
                     @pointercancel="lepasSeret()"
                     @wheel.prevent="zoomRoda($event)"
                     role="group"
                     aria-label="Denah kantor isometrik">
                <div class="kantor-stage"
                     style="--k-lantai-sisi: {{ $denah['lantai']['sisi'] }}px; --k-pusat-x: {{ $denah['pusat']['x'] }}px; --k-pusat-y: {{ $denah['pusat']['y'] }}px;">

                    {{-- lantai: bidang datar yang diputar (proyeksi dimetri 2:1) --}}
                    <div class="kantor-lantai-bidang" style="transform: {{ $sudut }};">
                        @foreach($ruangan as $r)
                            <div class="kantor-zona"
                                 style="left: {{ $r['bidang']['x'] }}px; top: {{ $r['bidang']['y'] }}px; width: {{ $r['bidang']['lebar'] }}px; height: {{ $r['bidang']['tinggi'] }}px; --k-zona: var(--k-{{ $r['warna'] }});"
                                 data-kantor-aktif="{{ $filterRuangan === $r['key'] || $r['penghuni'] > 0 ? '1' : '0' }}"></div>
                        @endforeach
                    </div>

                    {{-- dinding belakang gedung (selalu di belakang objek lain) --}}
                    @foreach($denah['dinding'] as $dinding)
                        <div class="kantor-dinding kantor-dinding--{{ $dinding['sisi'] }}"
                             style="--x: {{ $dinding['x'] }}px; --y: {{ $dinding['y'] }}px; --k-w: {{ $dinding['lebar'] }}px; --k-h: {{ $dinding['tinggi'] }}px; --k-miring: {{ $dinding['miring'] }}deg; --z: {{ $loop->index }};"></div>
                    @endforeach

                    @foreach($partisi as $p)
                        <div class="kantor-partisi kantor-partisi--{{ $p['sisi'] }}"
                             style="--x: {{ $p['x'] }}px; --y: {{ $p['y'] }}px; --k-w: {{ $p['lebar'] }}px; --k-h: {{ $p['tinggi'] }}px; --k-miring: {{ $p['miring'] }}deg; --z: {{ 4 + $p['z'] }}; --k-zona: var(--k-{{ $p['zona'] }});"></div>
                    @endforeach

                    @foreach($perabot as $p)
                        <x-kantor.perabot :perabot="$p" />
                    @endforeach

                    @foreach($mejaTampil as $m)
                        @php $a = $agentMeja[$m['id']] ?? null; @endphp
                        <x-kantor.meja
                            :meja="$m"
                            :agent="$a"
                            :status="$status"
                            :terpilih="$a && $a['id'] === $agentTerpilih"
                            :redup="$a !== null && ! in_array($a['id'], $terfiltrId, true)"
                        />
                    @endforeach

                    @foreach($ruangan as $r)
                        <span class="kantor-label"
                              style="--x: {{ $r['label']['x'] }}px; --y: {{ $r['label']['y'] }}px; --k-zona: var(--k-{{ $r['warna'] }});">
                            <i data-lucide="{{ $r['penghuni'] > 0 ? 'users' : 'door-closed' }}"></i>
                            {{ $r['nama'] }}
                            <span class="kantor-label__angka">{{ $r['penghuni'] }}</span>
                        </span>
                    @endforeach
                </div>

                @if($detail)
                    <p class="kantor-sr" role="status">
                        {{ $detail['nama'] }} — {{ $status[$detail['status']]['label'] ?? $detail['status'] }} di
                        {{ $ruangan[$detail['ruangan']]['nama'] ?? $detail['ruangan'] }}: {{ $detail['gelembung'] }}
                    </p>
                @endif
            </section>

            <aside class="kantor-sisi kantor-sisi--desktop">
                <div class="kantor-kotak kantor-kotak--pad" style="min-width:0;">
                    @if($detail)
                        <x-kantor.panel-agent :agent="$detail" :status="$status" :ruangan="$ruangan" />
                    @else
                        <div class="kantor-panel__judul">
                            <h2>Detail agent</h2>
                            <span class="kantor-jam"><i data-lucide="mouse-pointer-click"></i></span>
                        </div>
                        <div class="kantor-kosong">
                            <i data-lucide="hand"></i>
                            <span>Pilih salah satu meja di denah untuk melihat tugas, lima tool call terakhir, token, durasi, dan riwayat agent.</span>
                        </div>
                    @endif
                </div>

                <x-kantor.stream :peristiwa="$peristiwa" :status="$status" id="kantor-stream-desktop" />
            </aside>
        </div>

        {{-- ================= KPI + CATATAN ================= --}}
        <x-kantor.kpi :kpi="$kpi" :status="$status" :jam="$jam" />

        <div class="kantor-kotak kantor-kotak--pad">
            <p class="kantor-note">
                <i data-lucide="{{ $meta['simulasi'] ? 'flask-conical' : 'radio' }}"></i>
                <span>
                    Sumber data: <b>{{ class_basename($meta['sumber']) }}</b>{{ $meta['simulasi'] ? ' (simulasi)' : '' }} —
                    {{ $meta['catatan'] ?? '' }}
                    Satu tick = {{ $jam['detikPerTick'] }} detik jam simulasi; pembaruan state lewat poll 4 detik,
                    gerakan meja, lampu, dan jam murni CSS/Alpine.
                </span>
            </p>
        </div>
    </div>

    {{-- ================= SHEET <=1024px ================= --}}
    <div class="kantor-sheet" :data-kantor-buka="sheet ? '1' : '0'">
        <div class="kantor-sheet__latar" @click="sheet = false" aria-hidden="true"></div>
        <div class="kantor-sheet__isi" role="dialog" aria-modal="true" aria-label="Detail agent">
            @if($detail)
                <x-kantor.panel-agent :agent="$detail" :status="$status" :ruangan="$ruangan" />
            @else
                <p class="kantor-hint">Tidak ada agent terpilih.</p>
            @endif
            <div style="height:12px;"></div>
            <x-kantor.stream :peristiwa="$peristiwa" :status="$status" :judul="'Arus peristiwa'" :ikon="'activity'" id="kantor-stream-sheet" />
        </div>
    </div>

    @vite(['resources/css/kantor.css', 'resources/js/kantor.js'])
</div>
