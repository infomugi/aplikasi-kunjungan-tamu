<?php

namespace App\Support\Kantor;

use DateTimeImmutable;
use DateTimeZone;
use DateTimeInterface;

/**
 * Sumber data simulasi untuk halaman "Kantor Agent 3D Isometrik".
 *
 * Sifat utama: tidak ada state di server dan tidak ada akses basis data. Seluruh
 * bingkai adalah fungsi murni dari (benih, tick), sehingga:
 *   - deterministik: `?seed=42` pada tick yang sama selalu menghasilkan denah,
 *     status, dan stream peristiwa yang identik (mudah direplikasi uji);
 *   - tahan reload: tidak ada yang perlu dipulihkan dari cache atau sesi;
 *   - tanpa angka karangan: KPI (tool call, token, handoff, rata-rata durasi)
 *     adalah akumulasi dari langkah simulasi yang benar-benar dilalui agent,
 *     bukan konstanta yang ditulis di view.
 *
 * Geometri memakai proyeksi dimetri 2:1 yang identik dengan lantai CSS
 * (`rotateX(60deg) rotateZ(45deg)` pada bidang GRID x GRID petak), jadi benda
 * billboard layar dan petak lantai berdiri di satu sistem koordinat:
 *   X(gx,gy) = asX + (UBIN_LEBAR/2) * (gx - gy)
 *   Y(gx,gy) = asY + (UBIN_TINGGI/2) * (gx + gy)
 * dengan UBIN_LEBAR = 2 * UBIN_TINGGI, sehingga kemiringan tepi iso = atan(1/2).
 *
 * @see KantorDataSourceInterface untuk kontrak bentuk data yang dibaca view.
 */
class KantorAgentSimulasi implements KantorDataSourceInterface
{
    /** Zona tampil jam simulasi; mengikuti konvensi `now('Asia/Jakarta')` di repo. */
    public const ZONA_WIB = 'Asia/Jakarta';

    /** Panjang lantai persegi dalam petak grid (GRID x GRID). */
    public const GRID = 12;

    /** Lebar & tinggi satu petak diamond pada layar (rasio 2:1). */
    public const UBIN_LEBAR = 96;

    public const UBIN_TINGGI = 48;

    /** Ruang kosong di atas lantai untuk dinding belakang dan gelembung status. */
    public const HEADROOM = 152;

    public const FOOTROOM = 124;

    /** Tinggi dinding gedung dan partisi rendah antar-ruangan (piksel layar). */
    public const TINGGI_DINDING = 58;

    public const TINGGI_PARTISI = 20;

    /** Sudut kemiringan tepi iso: atan(1/2). */
    public const SUDUT = 26.565;

    /** Peluang satu tool call terbit per tick pada tahap yang punya perkakas. */
    private const LAJU_TOOL = 0.7;

    /** Riwayat peristiwa dihitung mundur sebanyak ini tick dari tick berjalan. */
    private const JENDELA_TICK = 64;

    /** Pagari meter token: batas token satu sesi simulasi (konstanta simulasi). */
    private const BATAS_TOKEN_SESI = 200000;

    /** Batas langkah penelusuran rencana agar biaya per render tetap berhingga. */
    private const BATAS_TUGAS = 400;

    /**
     * Denah ruangan. `x0/y0/w/h` adalah petak grid; `meja` dan `perabot` memakai
     * koordinat titik petak (boleh pecahan).
     */
    private const RUANGAN = [
        'eksekusi' => [
            'nama' => 'Ruang Eksekusi',
            'fungsi' => 'Menulis dan mengubah berkas kode',
            'warna' => 'blue',
            'x0' => 0, 'y0' => 0, 'w' => 4, 'h' => 3,
            'meja' => [[0.8, 0.8], [2.4, 0.8], [0.8, 2.1], [2.4, 2.1]],
            'perabot' => [['jenis' => 'whiteboard', 'gx' => 3.5, 'gy' => 0.5], ['jenis' => 'tanaman', 'gx' => 3.5, 'gy' => 2.6]],
        ],
        'riset' => [
            'nama' => 'Ruang Riset',
            'fungsi' => 'Membaca kode dan mengumpulkan konteks',
            'warna' => 'violet',
            'x0' => 4, 'y0' => 0, 'w' => 4, 'h' => 3,
            'meja' => [[4.8, 0.8], [6.4, 0.8], [4.8, 2.1]],
            'perabot' => [['jenis' => 'papan', 'gx' => 7.5, 'gy' => 0.5], ['jenis' => 'rak-buku', 'gx' => 7.3, 'gy' => 2.5]],
        ],
        'review' => [
            'nama' => 'Ruang Review',
            'fungsi' => 'Meninjau diff dan mencatat temuan',
            'warna' => 'amber',
            'x0' => 8, 'y0' => 0, 'w' => 4, 'h' => 3,
            'meja' => [[8.8, 0.9], [10.3, 0.9]],
            'perabot' => [['jenis' => 'papan', 'gx' => 11.4, 'gy' => 0.5], ['jenis' => 'tanaman', 'gx' => 9.6, 'gy' => 2.5]],
        ],
        'antrean' => [
            'nama' => 'Antrean & Lounge',
            'fungsi' => 'Menunggu giliran tugas berikutnya',
            'warna' => 'slate',
            'x0' => 0, 'y0' => 3, 'w' => 4, 'h' => 3,
            'meja' => [[0.8, 3.9], [2.4, 3.9], [0.8, 5.2]],
            'perabot' => [['jenis' => 'sofa', 'gx' => 3.2, 'gy' => 3.6], ['jenis' => 'koafe', 'gx' => 3.3, 'gy' => 5.3]],
        ],
        'qa' => [
            'nama' => 'Ruang QA',
            'fungsi' => 'Menjalankan uji dan memverifikasi alur',
            'warna' => 'teal',
            'x0' => 4, 'y0' => 3, 'w' => 4, 'h' => 3,
            'meja' => [[4.8, 3.9], [6.4, 3.9]],
            'perabot' => [['jenis' => 'papan', 'gx' => 7.5, 'gy' => 3.5], ['jenis' => 'printer', 'gx' => 7.3, 'gy' => 5.4]],
        ],
        'dukungan' => [
            'nama' => 'Ruang Dukungan',
            'fungsi' => 'Agent terhambat, menunggu pemulihan',
            'warna' => 'rose',
            'x0' => 8, 'y0' => 3, 'w' => 4, 'h' => 3,
            'meja' => [[8.8, 3.9], [10.3, 4.8]],
            'perabot' => [['jenis' => 'papan', 'gx' => 11.4, 'gy' => 3.5], ['jenis' => 'tanaman', 'gx' => 9.5, 'gy' => 5.5]],
        ],
        'lobi' => [
            'nama' => 'Lobi Hasil',
            'fungsi' => 'Serah terima hasil dan ringkasan',
            'warna' => 'emerald',
            'x0' => 0, 'y0' => 6, 'w' => 6, 'h' => 6,
            'meja' => [[1.1, 7.1], [2.9, 8.4], [1.1, 9.7]],
            'perabot' => [['jenis' => 'resepsionis', 'gx' => 4.2, 'gy' => 6.9], ['jenis' => 'papan', 'gx' => 5.4, 'gy' => 8.5], ['jenis' => 'tanaman', 'gx' => 2.1, 'gy' => 11.1]],
        ],
        'server' => [
            'nama' => 'Ruang Server',
            'fungsi' => 'Antrean job, meter token, dan webhook',
            'warna' => 'cyan',
            'x0' => 6, 'y0' => 6, 'w' => 6, 'h' => 6,
            'meja' => [[6.9, 7.1], [8.7, 7.1], [7.5, 9.3]],
            'perabot' => [
                ['jenis' => 'rak-server', 'gx' => 11.1, 'gy' => 6.7],
                ['jenis' => 'rak-server', 'gx' => 10.1, 'gy' => 7.3],
                ['jenis' => 'panel-webhook', 'gx' => 8.8, 'gy' => 10.5],
                ['jenis' => 'tanaman', 'gx' => 6.7, 'gy' => 10.9],
            ],
        ],
    ];

    /** Peta tahap kerja -> ruangan, status, rentang durasi (tick), dan label aktivitas. */
    private const TAHAP = [
        'riset' => ['ruangan' => 'riset', 'status' => 'berpikir', 'min' => 6, 'maks' => 13, 'aksi' => 'Membaca kode & mengumpulkan konteks'],
        'eksekusi' => ['ruangan' => 'eksekusi', 'status' => 'bekerja', 'min' => 10, 'maks' => 24, 'aksi' => 'Menyunting berkas lalu menjalankan build'],
        'review' => ['ruangan' => 'review', 'status' => 'bekerja', 'min' => 7, 'maks' => 16, 'aksi' => 'Meninjau diff dan mencatat temuan'],
        'qa' => ['ruangan' => 'qa', 'status' => 'bekerja', 'min' => 8, 'maks' => 18, 'aksi' => 'Menjalankan uji target dan verifikasi alur'],
        'server' => ['ruangan' => 'server', 'status' => 'bekerja', 'min' => 5, 'maks' => 12, 'aksi' => 'Memeriksa antrean job, token, dan webhook'],
        'lobi' => ['ruangan' => 'lobi', 'status' => 'selesai', 'min' => 4, 'maks' => 9, 'aksi' => 'Menyerahkan ringkasan hasil'],
        'antrean' => ['ruangan' => 'antrean', 'status' => 'antre', 'min' => 5, 'maks' => 12, 'aksi' => 'Duduk di lounge menunggu tugas'],
        'dukungan' => ['ruangan' => 'dukungan', 'status' => 'error', 'min' => 7, 'maks' => 15, 'aksi' => 'Terhambat — menunggu pemulihan'],
    ];

    /** Ruang lingkup pemetaan status -> visual (warna + ikon + teks, bukan warna saja). */
    private const STATUS = [
        'bekerja' => ['label' => 'Bekerja', 'ikon' => 'terminal', 'warna' => 'bekerja', 'teks' => 'Monitor menyala, agent mengeksekusi tool', 'bentuk' => 'penuh'],
        'berpikir' => ['label' => 'Berpikir', 'ikon' => 'brain', 'warna' => 'berpikir', 'teks' => 'Lampu kuning berkedip, agent membaca papan catatan', 'bentuk' => 'kedip'],
        'antre' => ['label' => 'Antre', 'ikon' => 'hourglass', 'warna' => 'antre', 'teks' => 'Monitor padam, agent berada di lounge', 'bentuk' => 'padam'],
        'selesai' => ['label' => 'Selesai', 'ikon' => 'circle-check-big', 'warna' => 'selesai', 'teks' => 'Lampu hijau, ringkasan hasil tampil di monitor', 'bentuk' => 'penuh'],
        'error' => ['label' => 'Terhambat', 'ikon' => 'triangle-alert', 'warna' => 'error', 'teks' => 'Lampu merah, agent menunggu di ruang dukungan', 'bentuk' => 'sirine'],
    ];

    /**
     * Daftar agent. `jalur` urutan tahap baku satu tugas; `sisip` peluang tahap
     * tambahan disisipkan (persen); `cacat` peluang cabang terhambat per tugas (persen).
     */
    private const AGENT = [
        [
            'id' => 'mp-01', 'nama' => 'Manajer Proyek', 'inisial' => 'MP', 'warna' => 'blue',
            'peran' => 'Koordinasi, pemecahan tugas, pelaporan',
            'model' => 'reasoning-large', 'jalur' => ['riset', 'review', 'lobi'], 'sisip' => ['qa' => 30], 'cacat' => 16,
            'tugas' => ['Susun PRD modul Kantor Agent', 'Pecah backlog integrasi API v1', 'Sinkronkan fase kerja antar-agen'],
        ],
        [
            'id' => 'ris-02', 'nama' => 'Insinyur Riset', 'inisial' => 'IR', 'warna' => 'violet',
            'peran' => 'Riset kode, audit dependensi, bandingkan perilaku',
            'model' => 'reasoning-large', 'jalur' => ['riset', 'review', 'lobi'], 'sisip' => ['server' => 18], 'cacat' => 18,
            'tugas' => ['Petakan dependensi WhatsappBotService', 'Audit drift migrasi basis data', 'Bandingkan tema basic vs hostinger'],
        ],
        [
            'id' => 'fs-03', 'nama' => 'Insinyur Full-stack', 'inisial' => 'IF', 'warna' => 'teal',
            'peran' => 'Implementasi fitur, sambungkan rute dan aset',
            'model' => 'balanced-medium', 'jalur' => ['riset', 'eksekusi', 'review', 'qa', 'lobi'], 'sisip' => ['server' => 24], 'cacat' => 22,
            'tugas' => ['Implementasi KantorAgent + simulator', 'Sambungkan rute admin.kantor-agent', 'Refactor blok JSON-LD SeoSitus'],
        ],
        [
            'id' => 'fe-04', 'nama' => 'Insinyur Frontend UI/UX', 'inisial' => 'IU', 'warna' => 'amber',
            'peran' => 'Design system, komponen Blade/Tailwind, QA visual',
            'model' => 'balanced-medium', 'jalur' => ['riset', 'eksekusi', 'qa', 'lobi'], 'sisip' => ['review' => 26], 'cacat' => 20,
            'tugas' => ['Perbaiki drawer responsif 390px', 'Rapikan galeri foto artikel', 'Kloning shell hPanel ke tema admin'],
        ],
        [
            'id' => 'rv-05', 'nama' => 'Peninjau Kode', 'inisial' => 'PK', 'warna' => 'cyan',
            'peran' => 'Review independen, cek kontradiksi kontrak',
            'model' => 'reasoning-large', 'jalur' => ['review', 'lobi'], 'sisip' => ['riset' => 45], 'cacat' => 14,
            'tugas' => ['Tinjau diff KontenBeritaService', 'Cek guard soft-delete di agregat', 'Periksa kontrak API v1 tetap stabil'],
        ],
        [
            'id' => 'qa-06', 'nama' => 'Insinyur Uji', 'inisial' => 'IU', 'warna' => 'emerald',
            'peran' => 'Uji fungsional dan verifikasi hasil di peramban',
            'model' => 'balanced-medium', 'jalur' => ['riset', 'qa', 'review', 'lobi'], 'sisip' => ['server' => 20], 'cacat' => 24,
            'tugas' => ['Uji alur lapor warga 3 peran', 'Verifikasi ekspor PDF rekap berita', 'Snapshot dan restore baris live'],
        ],
        [
            'id' => 'pl-07', 'nama' => 'Insinyur Platform', 'inisial' => 'IP', 'warna' => 'rose',
            'peran' => 'Build, deploy, penyimpanan, dan webhook',
            'model' => 'fast-small', 'jalur' => ['server', 'eksekusi', 'qa', 'lobi'], 'sisip' => ['review' => 22], 'cacat' => 30,
            'tugas' => ['Pantau webhook Evolution via tunnel', 'Sinkronkan aset S3 ke stream route', 'Cek build Vercel dan Neon Postgres'],
        ],
        [
            'id' => 'dt-08', 'nama' => 'Insinyur Data', 'inisial' => 'ID', 'warna' => 'slate',
            'peran' => 'Agregat, statistik, dan laporan berkala',
            'model' => 'fast-small', 'jalur' => ['riset', 'eksekusi', 'qa', 'lobi'], 'sisip' => ['review' => 18], 'cacat' => 18,
            'tugas' => ['Rekap statistik tayangan artikel', 'Analisis 76 keyword integrasi berita', 'Hitung rata-rata durasi rewrite AI'],
        ],
    ];

    /** Perkakas yang plausibel per tahap; string inilah yang berjalan di monitor. */
    private const POOL_TOOL = [
        'riset' => ['grep -n "temaLayout" app/', 'Read Dashboard.php:1-204', 'Glob views/livewire/backend', 'git log --oneline -14', 'Read tailwind.config.js', 'Cari pemanggil PengaturanSitus'],
        'eksekusi' => ['Edit routes/backend.php', 'Write KantorAgentSimulasi.php', 'npm run build', 'php artisan route:list', 'Edit kantor-agent.blade.php', 'Read resources/css/app.css'],
        'review' => ['git diff HEAD~1', 'Read WhatsappBotService.php', 'Tandai 12 baris bertanyaan', 'git show --stat', 'Cek guard dihapus_pada'],
        'qa' => ['php -d memory_limit=512M artisan test', 'artisan test --filter=Berita', 'curl -s /admin/kantor-agent', 'Bandingkan baseline 288 lulus', 'Screenshot lebar 390px'],
        'server' => ['php artisan about --only=queue', 'tail -120 storage/logs/laravel.log', 'php artisan config:clear', 'Periksa sisa token sesi', 'Uji payload webhook'],
        'dukungan' => ['Baca storage/logs/laravel.log', 'Coba ulang panggilan model', 'Laporkan hambatan ke Manajer Proyek'],
        'lobi' => ['Tulis ringkasan hasil', 'Serahkan ke antrean berikutnya'],
        'antrean' => [],
    ];

    private const PESAN_GAGAL = [
        'Rate limit penyedia model (HTTP 429)',
        'Konflik pada routes/backend.php saat merge',
        'Uji regresi gagal pada BeritaIndexTest',
        'Token konteks melampaui sisa jendela sesi',
        'Webhook menolak payload: signature tidak cocok',
    ];

    private const HASIL_SELESAI = [
        'Diff siap review — 6 berkas berubah',
        'Build sukses, aset kantor ter-emit',
        'Rangkuman 4 temuan diserahkan ke PM',
        'Uji target hijau, tanpa regresi baru',
        'Ringkasan hasil tayang di lobi',
    ];

    private int $benih;

    private DateTimeImmutable $jamAwal;

    public function __construct(int $benih)
    {
        // Normalisasi: benih berapa pun tetap aman dipakai generator LCG.
        $this->benih = max(1, abs($benih) % 2147483647);
        $this->jamAwal = new DateTimeImmutable();
    }

    /* ------------------------------------------------------------------ */
    /* DENAH STATIS                                                        */
    /* ------------------------------------------------------------------ */

    public function denah(): array
    {
        $sisi = self::GRID * self::UBIN_LEBAR / M_SQRT2; // sisi bidang sebelum dirotasi
        $asX = self::GRID * self::UBIN_LEBAR / 2;
        $asY = self::HEADROOM;
        $pusat = $asY + self::GRID * self::UBIN_TINGGI / 2;

        $ruangan = [];
        $meja = [];

        foreach (self::RUANGAN as $kunci => $r) {
            [$x0, $y0, $w, $h] = [$r['x0'], $r['y0'], $r['w'], $r['h']];
            $bagian = $sisi / self::GRID;

            $daftarMeja = [];
            foreach ($r['meja'] as $i => [$gx, $gy]) {
                $slot = [
                    'id' => $kunci.'-meja-'.($i + 1),
                    'ruangan' => $kunci,
                    'gx' => $gx,
                    'gy' => $gy,
                    'x' => $this->x($gx, $gy, $asX),
                    'y' => $this->y($gx, $gy, $asY),
                    'z' => $this->kedalaman($gx, $gy),
                    'arah' => $i % 2 === 0 ? 'timur' : 'barat',
                ];
                $daftarMeja[] = $slot;
                $meja[] = $slot;
            }

            $ruangan[$kunci] = [
                'key' => $kunci,
                'nama' => $r['nama'],
                'fungsi' => $r['fungsi'],
                'warna' => $r['warna'],
                'x0' => $x0, 'y0' => $y0, 'w' => $w, 'h' => $h,
                // koordinat bidang lantai yang dirotasi CSS (petak x sisi per petak)
                'bidang' => [
                    'x' => round($x0 * $bagian, 2),
                    'y' => round($y0 * $bagian, 2),
                    'lebar' => round($w * $bagian, 2),
                    'tinggi' => round($h * $bagian, 2),
                ],
                // kotak pembatas ruangan di layar (untuk sorotan zona)
                'layar' => [
                    'atas' => $this->y($x0, $y0, $asY),
                    'bawah' => $this->y($x0 + $w, $y0 + $h, $asY),
                    'kiri' => $this->x($x0, $y0 + $h, $asX),
                    'kanan' => $this->x($x0 + $w, $y0, $asX),
                    'tengahX' => $this->x($x0 + $w / 2, $y0 + $h / 2, $asX),
                    'tengahY' => $this->y($x0 + $w / 2, $y0 + $h / 2, $asY),
                ],
                'label' => [
                    'x' => $this->x($x0 + $w - 0.2, $y0 + $h - 0.2, $asX),
                    'y' => $this->y($x0 + $w - 0.2, $y0 + $h - 0.2, $asY),
                ],
                'partisi' => $this->dinding($x0, $y0, $w, $h, $asX, $asY, self::TINGGI_PARTISI),
                'meja' => $daftarMeja,
                'perabot' => array_map(fn (array $p): array => $p + [
                    'x' => $this->x($p['gx'], $p['gy'], $asX),
                    'y' => $this->y($p['gx'], $p['gy'], $asY),
                    'z' => $this->kedalaman($p['gx'], $p['gy']),
                ], $r['perabot']),
            ];
        }

        return [
            'grid' => self::GRID,
            'ubinLebar' => self::UBIN_LEBAR,
            'ubinTinggi' => self::UBIN_TINGGI,
            'sisi' => round($sisi, 2),
            'asX' => $asX,
            'asY' => $asY,
            'sudut' => 'rotateX(60deg) rotateZ(45deg)',
            'miring' => self::SUDUT,
            'lebar' => self::GRID * self::UBIN_LEBAR,
            'tinggi' => self::HEADROOM + self::GRID * self::UBIN_TINGGI + self::FOOTROOM,
            'lantai' => ['x' => round($asX - $sisi / 2, 2), 'y' => round($pusat - $sisi / 2, 2), 'sisi' => round($sisi, 2)],
            'pusat' => ['x' => $asX, 'y' => $pusat],
            'dinding' => $this->dinding(0, 0, self::GRID, self::GRID, $asX, $asY, self::TINGGI_DINDING),
            'ruangan' => $ruangan,
            'meja' => $meja,
            'status' => self::STATUS,
            'jumlahMeja' => count($meja),
            'jumlahRuangan' => count($ruangan),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* BINGKAI                                                             */
    /* ------------------------------------------------------------------ */

    public function bingkai(int $tick, DateTimeInterface $anchor): array
    {
        // Jam halaman selalu WIB walau APP_TIMEZONE=UTC.
        $this->jamAwal = DateTimeImmutable::createFromInterface($anchor)->setTimezone(new DateTimeZone(self::ZONA_WIB));
        $tick = max(0, $tick);
        $denah = $this->denah();

        $kum = ['tool' => 0, 'tokenIn' => 0, 'tokenOut' => 0, 'handoff' => 0, 'tugas' => 0];
        $peristiwa = [];
        $agen = [];

        foreach (self::AGENT as $indeks => $definisi) {
            $agen[] = $this->jejak($indeks, $tick, $kum, $peristiwa);
        }

        // Penempatan meja ditentukan per ruangan berdasar urutan roster agar stabil,
        // dan dua agent di ruangan yang sama tidak pernah bertumpuk persis.
        $penghuni = [];
        foreach ($agen as $a) {
            $penghuni[$a['ruangan']][] = $a['id'];
        }

        foreach ($agen as $idx => $a) {
            $r = $denah['ruangan'][$a['ruangan']];
            $slot = array_search($a['id'], $penghuni[$a['ruangan']], true);
            $meja = $r['meja'][$slot] ?? null;

            if ($meja === null) {
                // Ruangan penuh: geser dari titik tengah ruangan secara deterministik.
                $geser = $this->acak($a['indeks'], 900 + (int) $slot);
                $gx = $r['x0'] + $r['w'] / 2 + (($geser % 5) - 2) * 0.36;
                $gy = $r['y0'] + $r['h'] / 2 + ((intdiv($geser, 5) % 5) - 2) * 0.36;
                $meja = [
                    'id' => $r['key'].'-lorong-'.max(1, $slot - count($r['meja']) + 1),
                    'gx' => $gx, 'gy' => $gy, 'arah' => 'timur', 'z' => $this->kedalaman($gx, $gy),
                    'x' => $this->x($gx, $gy, $denah['asX']), 'y' => $this->y($gx, $gy, $denah['asY']),
                ];
            }

            $agen[$idx]['mejaId'] = $meja['id'];
            $agen[$idx]['meja'] = $meja + ['ruangan' => $a['ruangan']];
            $agen[$idx]['x'] = $this->x($meja['gx'], $meja['gy'], $denah['asX']);
            $agen[$idx]['y'] = $this->y($meja['gx'], $meja['gy'], $denah['asY']);
            $agen[$idx]['z'] = $meja['z'] + 40;
        }

        foreach ($denah['ruangan'] as $kunci => $r) {
            $isi = array_values(array_filter($agen, fn (array $a): bool => $a['ruangan'] === $kunci));
            $denah['ruangan'][$kunci]['penghuni'] = count($isi);
            $denah['ruangan'][$kunci]['penghuniId'] = array_column($isi, 'id');
        }

        usort($peristiwa, fn (array $a, array $b): int => $b['tick'] <=> $a['tick']);
        $peristiwa = array_slice($peristiwa, 0, self::JENDELA_PERISTIWA);

        $hitung = array_fill_keys(array_keys(self::STATUS), 0);
        $durasi = [];
        foreach ($agen as $a) {
            $hitung[$a['status']] = ($hitung[$a['status']] ?? 0) + 1;
            $durasi[] = $a['durasiDetik'];
        }

        $totalToken = $kum['tokenIn'] + $kum['tokenOut'];

        return [
            'denah' => $denah,
            'jam' => [
                'anchor' => $this->jamAwal->format(DATE_ATOM),
                'sekarang' => $this->jam($tick)->format(DATE_ATOM),
                'tick' => $tick,
                'detikPerTick' => self::DETIK_PER_TICK,
                'zonaAktif' => count(array_filter($denah['ruangan'], fn (array $r): bool => $r['penghuni'] > 0)),
            ],
            'agent' => $agen,
            'ruangan' => $denah['ruangan'],
            'meja' => $denah['meja'],
            'peristiwa' => $peristiwa,
            'status' => self::STATUS,
            'kpi' => [
                'bekerja' => $hitung['bekerja'],
                'berpikir' => $hitung['berpikir'],
                'antre' => $hitung['antre'],
                'selesai' => $hitung['selesai'],
                'error' => $hitung['error'],
                'totalToolCall' => $kum['tool'],
                'totalToken' => $totalToken,
                'tokenIn' => $kum['tokenIn'],
                'tokenOut' => $kum['tokenOut'],
                'rataDurasi' => $durasi === [] ? 0 : (int) round(array_sum($durasi) / count($durasi)),
                'handoff' => $kum['handoff'],
                'jumlahTugas' => $kum['tugas'],
                'batasToken' => self::BATAS_TOKEN_SESI,
                'persenToken' => min(100, (int) round($totalToken / self::BATAS_TOKEN_SESI * 100)),
                'jumlahAgent' => count($agen),
                'jumlahMeja' => $denah['jumlahMeja'],
                'jumlahRuangan' => $denah['jumlahRuangan'],
            ],
            'meta' => [
                'sumber' => static::class,
                'benih' => $this->benih,
                'simulasi' => true,
                'catatan' => 'Bangkitan deterministik dari benih — bukan telemetri Qoder yang sebenarnya.',
            ],
        ];
    }

    /**
     * Telusuri rencana kerja satu agent sampai tick berjalan dan kembalikan bingkai.
     *
     * Tahap yang sudah lewat jendela riwayat hanya diakumulasikan (tool call, token,
     * handoff) tanpa membentuk peristiwa, supaya biaya per render tetap kecil.
     */
    private function jejak(int $indeks, int $tick, array &$kum, array &$peristiwa): array
    {
        $d = self::AGENT[$indeks];

        // Hangatkan riwayat tiap agent (14-150 tick) supaya bingkai pertama sudah
        // tersebar di beberapa ruangan, bukan semua agent mulai bersamaan. Stempel
        // waktu dikoreksi mundur sebanyak ini agar jam agent tetap sinkron jam layar.
        $hangat = $this->rentang(14, 150, $indeks, $this->benih);
        $jalani = $tick + $hangat;
        $jendela = $jalani - self::JENDELA_TICK;

        $abs = 0;
        $riwayat = [];
        $ruanganSebelum = null;

        for ($tugas = 0; $tugas < self::BATAS_TUGAS; $tugas++) {
            $rencana = $this->rencana($indeks, $tugas);
            $panjang = array_sum(array_column($rencana, 'durasi'));

            if ($jalani >= $abs + $panjang) {
                foreach ($rencana as $i => $tahap) {
                    $this->bebankan($indeks, $d, $tahap, $i, $abs, $jendela, $hangat, $ruanganSebelum, $kum, $peristiwa, $riwayat);
                    $ruanganSebelum = $tahap['ruangan'];
                    $abs += $tahap['durasi'];
                }
                $riwayat = array_slice($riwayat, -6);

                continue;
            }

            $sejakTugas = $jalani - $abs;
            $lampaui = 0;

            foreach ($rencana as $i => $tahap) {
                if ($sejakTugas < $lampaui + $tahap['durasi']) {
                    return $this->hidup($indeks, $d, $tahap, $i, $abs + $lampaui, $sejakTugas - $lampaui, $sejakTugas, $ruanganSebelum, $jendela, $hangat, $kum, $peristiwa, $riwayat);
                }

                $this->bebankan($indeks, $d, $tahap, $i, $abs + $lampaui, $jendela, $hangat, $ruanganSebelum, $kum, $peristiwa, $riwayat);
                $ruanganSebelum = $tahap['ruangan'];
                $lampaui += $tahap['durasi'];
            }

            break;
        }

        return $this->cadangan($indeks, $d, $hangat, $kum, $riwayat);
    }

    /** Rencana satu tugas: urutan tahap, ruangan, status, dan durasi deterministik. */
    private function rencana(int $indeks, int $tugas): array
    {
        $d = self::AGENT[$indeks];
        $penanda = $indeks * 1000 + $tugas;
        $jalur = $d['jalur'];

        foreach ($d['sisip'] as $tahap => $peluang) {
            if ($this->acak($penanda, 7) % 100 < $peluang && ! in_array($tahap, $jalur, true)) {
                $jangkar = $this->pilih(array_slice($jalur, 0, -1), $penanda, 8);
                $posisi = array_search($jangkar, $jalur, true);
                array_splice($jalur, max(1, (int) $posisi) + 1, 0, [$tahap]);
            }
        }

        $rencana = [];
        foreach ($jalur as $i => $tahap) {
            $rencana[] = $this->tahap($tahap, $this->rentang(self::TAHAP[$tahap]['min'], self::TAHAP[$tahap]['maks'], $penanda, 10 + $i));
        }

        // Cabang terhambat: setelah satu tahap kerja agent pindah ke Ruang Dukungan,
        // lalu mengulang tahap tersebut sebelum melanjutkan sisa tugas.
        $kandidat = array_keys(array_filter($rencana, fn (array $t): bool => in_array($t['tahap'], ['riset', 'eksekusi', 'qa', 'server', 'review'], true)));
        $kandidat = array_values(array_filter($kandidat, fn (int $i): bool => $rencana[$i]['tahap'] !== 'lobi'));

        // Peluang per peran ditambah selang bergilir (tugas + indeks) supaya pada satu
        // siklus setiap peran benar-benar pernah singgah di Ruang Dukungan.
        if ($kandidat !== [] && ($this->acak($penanda, 9) % 100 < $d['cacat'] || ($tugas + $indeks) % 3 === 1)) {
            $posisi = $kandidat[$this->acak($penanda, 11) % count($kandidat)];
            $ulang = $rencana[$posisi]['tahap'];
            array_splice($rencana, $posisi + 1, 0, [
                $this->tahap('dukungan', $this->rentang(self::TAHAP['dukungan']['min'], self::TAHAP['dukungan']['maks'], $penanda, 12)),
                $this->tahap($ulang, $this->rentang(self::TAHAP[$ulang]['min'], max(self::TAHAP[$ulang]['min'], (int) ceil(self::TAHAP[$ulang]['maks'] * 0.7)), $penanda, 13)),
            ]);
        }

        $rencana[] = $this->tahap('antrean', $this->rentang(self::TAHAP['antrean']['min'], self::TAHAP['antrean']['maks'], $penanda, 14));

        return $rencana;
    }

    private function tahap(string $tahap, int $durasi): array
    {
        return self::TAHAP[$tahap] + ['tahap' => $tahap, 'durasi' => max(1, $durasi)];
    }

    /** Bangun bingkai agent yang sedang berada di tengah satu tahap. */
    private function hidup(
        int $indeks,
        array $d,
        array $tahap,
        int $idxTahap,
        int $tickMulai,
        int $jalan,
        int $sejakTugas,
        ?string $ruanganSebelum,
        int $jendela,
        int $hangat,
        array &$kum,
        array &$peristiwa,
        array &$riwayat
    ): array {
        $laju = $this->pool($tahap['tahap']) === [] ? 0.0 : self::LAJU_TOOL;
        $toolTerbit = (int) floor($jalan * $laju);
        $kum['tool'] += $toolTerbit;

        $perTickIn = $this->rentang(48, 240, $indeks, $idxTahap, $tickMulai);
        $perTickOut = $this->rentang(12, 96, $indeks, $idxTahap, $tickMulai, 3);
        $kum['tokenIn'] += $perTickIn * $jalan;
        $kum['tokenOut'] += $perTickOut * $jalan;

        $terkini = [];
        for ($k = max(1, $toolTerbit - 4); $k <= $toolTerbit; $k++) {
            $terkini[] = $this->tool($tahap['tahap'], $indeks, $idxTahap, $k);
        }

        if ($tickMulai > $jendela) {
            if ($ruanganSebelum !== null && $ruanganSebelum !== $tahap['ruangan']) {
                $kum['handoff']++;
                $this->catat($tickMulai, $hangat, $d, 'handoff', $d['nama'].' pindah ke '.$this->namaRuangan($tahap['ruangan']), $tahap['status'], $peristiwa, $riwayat);
            }
            $this->catat($tickMulai, $hangat, $d, 'mulai', $tahap['aksi'], $tahap['status'], $peristiwa, $riwayat);
        }

        // Dua tool call terakhir ikut tampil di stream dengan stempel tick-nya.
        foreach (array_slice($terkini, -2) as $urut => $teks) {
            $nomor = $toolTerbit - count(array_slice($terkini, -2)) + $urut + 1;
            $tickTool = $laju > 0 ? $tickMulai + (int) ceil($nomor / $laju) : $tickMulai;
            if ($teks !== '' && $tickTool <= $tickMulai + $jalan && $tickTool > $jendela) {
                $this->catat($tickTool, $hangat, $d, 'tool', $teks, 'bekerja', $peristiwa, $riwayat);
            }
        }

        if ($tahap['tahap'] === 'lobi') {
            $ringkas = $this->pilih(self::HASIL_SELESAI, $indeks, $tickMulai, 4);
        } else {
            $ringkas = '';
        }

        if ($tahap['tahap'] === 'dukungan') {
            $gelembung = $this->pilih(self::PESAN_GAGAL, $indeks, $tickMulai, 5);
        } elseif ($terkini !== []) {
            $gelembung = (string) end($terkini);
        } else {
            $gelembung = $tahap['aksi'];
        }

        // Awal tugas dipakai sebagai faktor agar judul tugas stabil sepanjang tugas,
        // bukan berubah tiap pergantian tahap.
        $tugasMulai = $tickMulai - $sejakTugas;

        return [
            'indeks' => $indeks,
            'id' => $d['id'],
            'nama' => $d['nama'],
            'inisial' => $d['inisial'],
            'peran' => $d['peran'],
            'model' => $d['model'],
            'warna' => $d['warna'],
            'status' => $tahap['status'],
            'ruangan' => $tahap['ruangan'],
            'tahap' => $tahap['tahap'],
            'tugas' => $this->pilih($d['tugas'], $indeks, $tugasMulai, 2),
            'aksi' => $tahap['aksi'],
            'toolCallTerkini' => $terkini,
            'tokenIn' => $kum['tokenIn'],
            'tokenOut' => $kum['tokenOut'],
            'mulaiPada' => $this->jam($tugasMulai - $hangat)->format('H:i:s'),
            'durasiDetik' => $sejakTugas * self::DETIK_PER_TICK,
            'durasiTahapDetik' => $jalan * self::DETIK_PER_TICK,
            'sisaTahapDetik' => max(0, $tahap['durasi'] - $jalan) * self::DETIK_PER_TICK,
            'progress' => $tahap['durasi'] > 0 ? round(min(1, $jalan / $tahap['durasi']), 3) : 1.0,
            'sesi' => 'ka-'.base_convert((string) $this->acak($indeks, $this->benih, 42), 10, 36).'-'.$d['id'],
            'riwayat' => $riwayat,
            'gelembung' => $gelembung,
            'ringkas' => $ringkas,
            'berjalan' => $jalan < 2 && $ruanganSebelum !== null && $ruanganSebelum !== $tahap['ruangan'],
            'mejaId' => '',
            'x' => 0.0,
            'y' => 0.0,
            'z' => 0,
        ];
    }

    /** Bebankan tahap yang sudah selesai penuh: hitungan + peristiwa (bila dalam jendela). */
    private function bebankan(int $indeks, array $d, array $tahap, int $idxTahap, int $tickMulai, int $jendela, int $hangat, ?string $ruanganSebelum, array &$kum, array &$peristiwa, array &$riwayat): void
    {
        $tool = $this->pool($tahap['tahap']) === [] ? 0 : (int) floor($tahap['durasi'] * self::LAJU_TOOL);
        $kum['tool'] += $tool;
        $kum['tokenIn'] += $this->rentang(48, 240, $indeks, $idxTahap, $tickMulai) * $tahap['durasi'];
        $kum['tokenOut'] += $this->rentang(12, 96, $indeks, $idxTahap, $tickMulai, 3) * $tahap['durasi'];

        $berpindah = $ruanganSebelum !== null && $ruanganSebelum !== $tahap['ruangan'];
        if ($berpindah) {
            $kum['handoff']++;
        }

        if ($tickMulai <= $jendela) {
            return;
        }

        if ($berpindah) {
            $this->catat($tickMulai, $hangat, $d, 'handoff', $d['nama'].' pindah ke '.$this->namaRuangan($tahap['ruangan']), $tahap['status'], $peristiwa, $riwayat);
        }
        $this->catat($tickMulai, $hangat, $d, 'mulai', $tahap['aksi'], $tahap['status'], $peristiwa, $riwayat);

        if ($tahap['tahap'] === 'lobi') {
            $kum['tugas']++;
            $this->catat($tickMulai + $tahap['durasi'], $hangat, $d, 'selesai', $this->pilih(self::HASIL_SELESAI, $indeks, $tickMulai, 4), 'selesai', $peristiwa, $riwayat);
        } elseif ($tahap['tahap'] === 'dukungan') {
            $this->catat($tickMulai, $hangat, $d, 'error', $this->pilih(self::PESAN_GAGAL, $indeks, $tickMulai, 5), 'error', $peristiwa, $riwayat);
        }

        $riwayat = array_slice($riwayat, -6);
    }

    /** Bingkai darurat bila penelusuran melewati batas tugas (tick sangat besar). */
    private function cadangan(int $indeks, array $d, int $hangat, array &$kum, array $riwayat): array
    {
        return [
            'indeks' => $indeks,
            'id' => $d['id'],
            'nama' => $d['nama'],
            'inisial' => $d['inisial'],
            'peran' => $d['peran'],
            'model' => $d['model'],
            'warna' => $d['warna'],
            'status' => 'antre',
            'ruangan' => 'antrean',
            'tahap' => 'antrean',
            'tugas' => $d['tugas'][0],
            'aksi' => self::TAHAP['antrean']['aksi'],
            'toolCallTerkini' => [],
            'tokenIn' => $kum['tokenIn'],
            'tokenOut' => $kum['tokenOut'],
            'mulaiPada' => $this->jam(-$hangat)->format('H:i:s'),
            'durasiDetik' => 0,
            'durasiTahapDetik' => 0,
            'sisaTahapDetik' => 0,
            'progress' => 0.0,
            'sesi' => 'ka-'.base_convert((string) $this->acak($indeks, $this->benih, 42), 10, 36).'-'.$d['id'],
            'riwayat' => $riwayat,
            'gelembung' => 'Menunggu giliran baru',
            'ringkas' => '',
            'berjalan' => false,
            'mejaId' => '',
            'x' => 0.0,
            'y' => 0.0,
            'z' => 0,
        ];
    }

    private function catat(int $tick, int $hangat, array $d, string $jenis, string $pesan, string $status, array &$peristiwa, array &$riwayat): void
    {
        $baris = [
            // tick disimpan relatif jam layar agar urutan antar-agent tetap benar,
            // karena tiap agent punya offsets hang-up berbeda.
            'tick' => $tick - $hangat,
            'waktu' => $this->jam($tick - $hangat)->format('H:i:s'),
            'agentId' => $d['id'],
            'agent' => $d['nama'],
            'jenis' => $jenis,
            'pesan' => $pesan,
            'status' => $status,
        ];

        $peristiwa[] = $baris;
        $riwayat[] = $baris;
        $riwayat = array_slice($riwayat, -6);
    }

    /* ------------------------------------------------------------------ */
    /* GEOMETRI & UTILITAS                                                 */
    /* ------------------------------------------------------------------ */

    private function x(float $gx, float $gy, float $asX): float
    {
        return round($asX + (self::UBIN_LEBAR / 2) * ($gx - $gy), 1);
    }

    private function y(float $gx, float $gy, float $asY): float
    {
        return round($asY + (self::UBIN_TINGGI / 2) * ($gx + $gy), 1);
    }

    /** Semakin besar gx+gy semakin dekat ke pengamat -> semakin tinggi z-index. */
    private function kedalaman(float $gx, float $gy): int
    {
        return (int) round(($gx + $gy) * 10);
    }

    /**
     * Dua dinding belakang satu ruangan: tepi gy=y0 turun ke kanan (miring +) dan
     * tepi gx=x0 turun ke kiri (miring -). Lebar strip = jarak horizontal petak
     * (48 px) sehingga tepi atasnya jatuh tepat pada garis iso lantai.
     */
    private function dinding(int $x0, int $y0, int $w, int $h, float $asX, float $asY, int $tinggi): array
    {
        $langkah = self::UBIN_LEBAR / 2;

        return [
            [
                'sisi' => 'kanan',
                'x' => $this->x($x0, $y0, $asX),
                'y' => round($this->y($x0, $y0, $asY) - $tinggi, 1),
                'lebar' => $w * $langkah,
                'tinggi' => $tinggi,
                'miring' => self::SUDUT,
                'z' => $this->kedalaman($x0, $y0),
            ],
            [
                'sisi' => 'kiri',
                'x' => $this->x($x0, $y0 + $h, $asX),
                'y' => round($this->y($x0, $y0 + $h, $asY) - $tinggi, 1),
                'lebar' => $h * $langkah,
                'tinggi' => $tinggi,
                'miring' => -self::SUDUT,
                'z' => $this->kedalaman($x0, $y0 + $h),
            ],
        ];
    }

    private function pool(string $tahap): array
    {
        return self::POOL_TOOL[$tahap] ?? [];
    }

    private function tool(string $tahap, int $indeks, int $idxTahap, int $ke): string
    {
        $pool = $this->pool($tahap);

        return $pool === [] ? '' : $pool[$this->acak($indeks, $idxTahap, $ke, 21) % count($pool)];
    }

    private function namaRuangan(string $kunci): string
    {
        return self::RUANGAN[$kunci]['nama'] ?? $kunci;
    }

    /** Jam simulasi: waktu nyata saat halaman dibuka digeser tick x DETIK_PER_TICK. */
    private function jam(int $tick): DateTimeImmutable
    {
        $detik = $tick * self::DETIK_PER_TICK;

        return $detik >= 0
            ? $this->jamAwal->modify('+ '.$detik.' seconds')
            : $this->jamAwal->modify('- '.abs($detik).' seconds');
    }

    /* Generator acak deterministik (LCG + xorshift) — tidak menyentuh rand() global. */

    private function acak(int ...$faktor): int
    {
        $h = $this->benih;

        foreach ($faktor as $f) {
            $h = ((int) ($h * 1103515245) + (($f + 7) * 12345) + 12345) & 0x7FFFFFFF;
        }

        $h ^= $h >> 13;
        $h = (int) ($h * 1274126177) & 0x7FFFFFFF;
        $h ^= $h >> 16;

        return $h & 0x7FFFFFFF;
    }

    private function pilih(array $list, int ...$faktor): string
    {
        if ($list === []) {
            return '';
        }

        return (string) $list[$this->acak(...$faktor) % count($list)];
    }

    private function rentang(int $min, int $maks, int ...$faktor): int
    {
        if ($maks <= $min) {
            return $min;
        }

        return $min + ($this->acak(...$faktor) % ($maks - $min + 1));
    }
}
