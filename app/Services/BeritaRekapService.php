<?php

namespace App\Services;

use App\Models\Content\Berita;
use App\Models\Core\PengaturanSitus;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Logika bersama halaman pratinjau "Rekap Laporan Berita" dan ekspor PDF-nya.
 *
 * - Filter status/tanggal/keyword dipakai di kedua sisi agar hasil konsisten.
 * - Gambar diubah menjadi data URI JPEG agar PDF tidak memerlukan akses jaringan.
 * - Isi konten disanitasi sebelum dirender ke PDF.
 */
class BeritaRekapService
{
    /** Batas aman artikel per PDF (lihat riset: 150 artikel + thumbnail ≈ 113 halaman). */
    public const BATAS_ARTIKEL = 150;

    public const STATUS_SAH = ['published', 'draft', 'archived', 'Semua'];

    public const STATUS_LABEL = [
        'published' => 'Terbit',
        'draft' => 'Draf',
        'archived' => 'Arsip',
        'Semua' => 'Semua status',
    ];

    public const URUTAN_SAH = ['terbaru', 'terlama', 'terpopuler', 'judul_asc'];

    /** @var array<string, string|null> */
    protected array $cacheGambar = [];

    protected ?string $logoDataUri = null;

    protected bool $logoSudahDiambil = false;

    /** Batas waktu (unix) pengambilan gambar agar satu filter tidak menggantung. */
    protected int $batasWaktuGambar = 0;

    // =====================================================================
    // FILTER & QUERY
    // =====================================================================

    /**
     * Normalisasi filter menjadi bentuk yang selalu aman dipakai query.
     *
     * @param  array{dari?: string|null, sampai?: string|null, q?: string|null, status?: string|null, kategori?: string|null, urutkan?: string|null}  $filter
     * @return array{dari: string|null, sampai: string|null, q: string, status: string, kategori: string|null, urutkan: string}
     */
    public function normalisasi(array $filter): array
    {
        $status = (string) ($filter['status'] ?? 'published');
        $kategori = trim((string) ($filter['kategori'] ?? ''));
        $urutkan = (string) ($filter['urutkan'] ?? 'terbaru');

        if ($kategori === 'Semua' || ! Str::isUuid($kategori)) {
            $kategori = null;
        }

        return [
            'dari' => $this->tanggalSah($filter['dari'] ?? null),
            'sampai' => $this->tanggalSah($filter['sampai'] ?? null),
            'q' => Str::limit(trim((string) ($filter['q'] ?? '')), 120, ''),
            'status' => in_array($status, self::STATUS_SAH, true) ? $status : 'published',
            'kategori' => $kategori,
            'urutkan' => in_array($urutkan, self::URUTAN_SAH, true) ? $urutkan : 'terbaru',
        ];
    }

    /**
     * @param  array{dari?: string|null, sampai?: string|null, q?: string|null, status?: string|null, kategori?: string|null, urutkan?: string|null}  $filter
     */
    public function query(array $filter): Builder
    {
        $f = $this->normalisasi($filter);

        $query = Berita::query()
            ->with([
                'kategori:id,nama_kategori,kode_warna_hex',
                'penulis:id,nama_lengkap',
            ])
            ->select([
                'id',
                'judul',
                'slug',
                'kategori_id',
                'penulis_id',
                'ringkasan',
                'tag',
                'tag_entitas',
                'isi_konten',
                'gambar_utama',
                'status_publikasi',
                'tanggal_publikasi',
                'jumlah_dilihat',
                'dibuat_pada',
            ]);

        $this->terapkanBasis($query, $f);

        // Status tetap difilter agar jumlah artikel = cap PDF akurat.
        if ($f['status'] !== 'Semua') {
            $query->where('status_publikasi', $f['status']);
        }

        return $this->terapkanUrutan($query, $f['urutkan']);
    }

    /**
     * @param  array{dari?: string|null, sampai?: string|null, q?: string|null, status?: string|null, kategori?: string|null, urutkan?: string|null}  $filter
     * @return array{total: int, dengan_gambar: int}
     */
    public function hitung(array $filter): array
    {
        $query = $this->query($filter);

        return [
            'total' => (clone $query)->count(),
            'dengan_gambar' => (clone $query)
                ->whereNotNull('gambar_utama')
                ->where('gambar_utama', '<>', '')
                ->count(),
        ];
    }

    /**
     * Statistik kartu halaman rekap: basis tanggal + kata kunci + kategori
     * TANPA filter status, agar kartu status tetap informatif saat satu status
     * sedang dipilih. Satu query agregat untuk enam angka.
     *
     * @param  array{dari?: string|null, sampai?: string|null, q?: string|null, status?: string|null, kategori?: string|null, urutkan?: string|null}  $filter
     * @return array{total: int, published: int, draft: int, archived: int, dengan_gambar: int, total_dilihat: int}
     */
    public function statistik(array $filter): array
    {
        $f = $this->normalisasi($filter);

        $query = Berita::query();
        $this->terapkanBasis($query, $f);

        $baris = $query->selectRaw(
            'COUNT(*) as total,'
            . " SUM(CASE WHEN status_publikasi = 'published' THEN 1 ELSE 0 END) as published,"
            . " SUM(CASE WHEN status_publikasi = 'draft' THEN 1 ELSE 0 END) as draft,"
            . " SUM(CASE WHEN status_publikasi = 'archived' THEN 1 ELSE 0 END) as archived,"
            . " SUM(CASE WHEN gambar_utama IS NOT NULL AND gambar_utama <> '' THEN 1 ELSE 0 END) as dengan_gambar,"
            . ' COALESCE(SUM(jumlah_dilihat), 0) as total_dilihat'
        )->first();

        return [
            'total' => (int) ($baris->total ?? 0),
            'published' => (int) ($baris->published ?? 0),
            'draft' => (int) ($baris->draft ?? 0),
            'archived' => (int) ($baris->archived ?? 0),
            'dengan_gambar' => (int) ($baris->dengan_gambar ?? 0),
            'total_dilihat' => (int) ($baris->total_dilihat ?? 0),
        ];
    }

    /**
     * Filter tanggal, kata kunci, dan kategori yang dipakai bersama oleh
     * daftar, statistik, dan PDF.
     *
     * @param  array{dari: string|null, sampai: string|null, q: string, kategori: string|null}  $f
     */
    protected function terapkanBasis(Builder $query, array $f): void
    {
        $query
            ->when($f['dari'] !== null, fn (Builder $q) => $q->whereDate('tanggal_publikasi', '>=', $f['dari']))
            ->when($f['sampai'] !== null, fn (Builder $q) => $q->whereDate('tanggal_publikasi', '<=', $f['sampai']))
            ->when($f['kategori'] !== null, fn (Builder $q) => $q->where('kategori_id', $f['kategori']))
            ->when($f['q'] !== '', function (Builder $q) use ($f) {
                // Escape wildcard LIKE agar kata kunci "%"/"_" tidak memperluas hasil.
                $pola = '%' . addcslashes($f['q'], '%_\\') . '%';

                $q->where(function (Builder $sub) use ($pola) {
                    $sub->where('judul', 'like', $pola)
                        ->orWhere('ringkasan', 'like', $pola)
                        ->orWhere('isi_konten', 'like', $pola);
                });
            });
    }

    /**
     * Urutan daftar & PDF. Tie-breaker id menjaga urutan deterministik
     * antar halaman dan antar render PDF.
     */
    protected function terapkanUrutan(Builder $query, string $urutkan): Builder
    {
        return match ($urutkan) {
            'terlama' => $query
                ->orderBy('tanggal_publikasi')
                ->orderBy('dibuat_pada')
                ->orderBy('id'),
            'terpopuler' => $query
                ->orderByDesc('jumlah_dilihat')
                ->orderByDesc('tanggal_publikasi')
                ->orderBy('id'),
            'judul_asc' => $query
                ->orderBy('judul')
                ->orderBy('id'),
            default => $query
                ->orderByDesc('tanggal_publikasi')
                ->orderByDesc('dibuat_pada')
                ->orderBy('id'),
        };
    }

    // =====================================================================
    // RENDER PDF
    // =====================================================================

    /**
     * Siapkan data laporan bersama untuk halaman cetak dan PDF.
     *
     * @param  array{dari?: string|null, sampai?: string|null, q?: string|null, status?: string|null}  $filter
     */
    public function dataLaporan(array $filter): array
    {
        $f = $this->normalisasi($filter);

        $this->batasWaktuGambar = time() + 20;
        $this->cacheGambar = [];

        $namaSitus = (string) (PengaturanSitus::ambil('nama_situs', config('app.name', 'Jabar Istimewa')) ?? 'Jabar Istimewa');

        $artikel = $this->query($f)
            ->limit(self::BATAS_ARTIKEL)
            ->get()
            ->values()
            ->map(function (Berita $berita, int $index): array {
                $kategori = $berita->kategori?->nama_kategori ?: 'Tanpa Kategori';
                $tautan = trim((string) $berita->slug) !== ''
                    ? route('berita.detail', $berita->slug)
                    : '';

                return [
                    'nomor' => $index + 1,
                    'judul' => trim((string) $berita->judul),
                    'ref_id' => self::refId((string) $berita->id),
                    'kategori' => $kategori,
                    'tags' => collect($berita->tag_list)
                        ->merge(collect($berita->tag_entitas_grup)->flatten())
                        ->filter(fn ($tag) => is_string($tag) && trim($tag) !== '')
                        ->map(fn ($tag) => ltrim(trim($tag), '#'))
                        ->filter()
                        ->unique()
                        ->values()
                        ->all(),
                    'topik' => '#' . Str::upper($kategori),
                    'tanggal' => $berita->tanggal_publikasi
                        ? $berita->tanggal_publikasi->copy()->locale('id')->translatedFormat('d M Y') . ' WIB'
                        : 'Tanggal tidak tersedia',
                    'penulis' => $berita->penulis?->nama_lengkap ?: 'Redaksi',
                    'dilihat' => number_format((int) $berita->jumlah_dilihat, 0, ',', '.'),
                    'status' => self::STATUS_LABEL[$berita->status_publikasi] ?? ucfirst((string) $berita->status_publikasi),
                    'status_kunci' => (string) $berita->status_publikasi,
                    'status_warna' => $this->warnaStatus($berita->status_publikasi),
                    'tautan' => $tautan,
                    'tautan_qr' => $berita->status_publikasi === 'published' && $tautan !== ''
                        ? $tautan
                        : route('admin.berita.edit', ['id' => $berita->id]),
                    'ringkasan' => trim((string) $berita->ringkasan),
                    'gambar' => $this->gambarDataUri($berita->gambar_utama, true),
                    'isi' => $this->bersihkanIsi($berita->isi_konten),
                ];
            })
            ->all();

        $data = [
            'artikel' => $artikel,
            'total' => count($artikel),
            'situs' => [
                'nama' => $namaSitus,
                'tagline' => (string) (PengaturanSitus::ambil('tagline_situs', '') ?? ''),
                'logo' => $this->logoDataUri(),
            ],
            'filter' => [
                'periode' => $this->labelPeriode($f['dari'], $f['sampai']),
                'kata_kunci' => $f['q'],
                'status' => self::STATUS_LABEL[$f['status']] ?? $f['status'],
            ],
            'dicetak' => now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y H:i') . ' WIB',
        ];

        return $data;
    }

    public function buatPdf(array $filter): string
    {
        File::ensureDirectoryExists(storage_path('fonts'));
        $data = $this->dataLaporan($filter);

        $pdf = Pdf::loadView('pdf.berita-rekap', $data)
            ->setPaper('a4')
            ->setOptions([
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
                'chroot' => base_path(),
                'dpi' => 96,
            ], true);

        $pdf->addInfo([
            'Title' => 'Rekap Laporan Berita - ' . $data['situs']['nama'],
            'Author' => $data['situs']['nama'],
            'Creator' => 'CMS ' . $data['situs']['nama'],
            'Subject' => 'Rekap artikel berita ' . $data['filter']['periode'],
        ]);

        $pdf->render();

        // counter(pages) tidak didukung Dompdf; nomor halaman ditulis setelah render.
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $metrik = $dompdf->getFontMetrics();
        $font = $metrik->getFont('DejaVu Sans', 'normal');
        $teks = 'Halaman {PAGE_NUM} dari {PAGE_COUNT}';
        $lebar = $metrik->getTextWidth('Halaman 000 dari 000', $font, 8);
        $canvas->page_text(
            max(36, ($canvas->get_width() - $lebar) / 2),
            $canvas->get_height() - 24,
            $teks,
            $font,
            8,
            [0.35, 0.35, 0.35]
        );

        return (string) $pdf->output();
    }

    /**
     * Nama berkas unduhan: Rekap-Berita-YYYYMMDD_sd_YYYYMMDD[-keyword].pdf
     *
     * @param  array{dari?: string|null, sampai?: string|null, q?: string|null, status?: string|null}  $filter
     */
    public function namaBerkas(array $filter): string
    {
        $f = $this->normalisasi($filter);
        $hariIni = now('Asia/Jakarta')->format('Ymd');
        $dari = $f['dari'] ? CarbonImmutable::parse($f['dari'])->format('Ymd') : $hariIni;
        $sampai = $f['sampai'] ? CarbonImmutable::parse($f['sampai'])->format('Ymd') : $hariIni;

        $nama = 'Rekap-Berita-' . $dari . '_sd_' . $sampai;

        if ($f['q'] !== '') {
            $slug = Str::limit(Str::slug($f['q']), 30, '');
            if ($slug !== '') {
                $nama .= '-' . $slug;
            }
        }

        return $nama . '.pdf';
    }

    public function labelPeriode(?string $dari, ?string $sampai): string
    {
        $format = fn (?string $tanggal) => $tanggal
            ? CarbonImmutable::parse($tanggal)->locale('id')->translatedFormat('d F Y')
            : null;

        $awal = $format($dari);
        $akhir = $format($sampai);

        if ($awal && $akhir) {
            return $awal === $akhir ? $awal : $awal . ' s.d. ' . $akhir;
        }

        if ($awal) {
            return 'Sejak ' . $awal;
        }

        if ($akhir) {
            return 'Sampai ' . $akhir;
        }

        return 'Semua tanggal';
    }

    // =====================================================================
    // GAMBAR
    // =====================================================================

    /**
     * REF-ID kartu laporan: 8 karakter terakhir UUID artikel, tanpa tanda hubung.
     *
     * UUIDv7 menyimpan timestamp pada bagian awal sehingga 8 karakter pertama
     * bisa sama untuk artikel yang dibuat berdekatan. Bagian akhir UUID acak,
     * sehingga lebih aman dipakai sebagai identitas kartu yang unik.
     */
    public static function refId(string $id): string
    {
        $bersih = (string) preg_replace('/[^A-Za-z0-9]/', '', $id);

        return strtoupper(substr($bersih, -8));
    }

    /**
     * Warna titik status publikasi pada kartu laporan.
     */
    protected function warnaStatus(?string $status): string
    {
        return match ($status) {
            'published' => '#059669',
            'draft' => '#d97706',
            'archived' => '#64748b',
            default => '#94a3b8',
        };
    }

    /**
     * Ubah sumber gambar (key storage atau URL http) menjadi data URI JPEG.
     *
     * @param  string|null  $sumber  Key disk storage atau URL absolut.
     * @param  bool  $potongKartu  true = crop tengah 16:9 (600x338) untuk hero PDF.
     */
    public function gambarDataUri(?string $sumber, bool $potongKartu = false): ?string
    {
        $sumber = trim((string) $sumber);

        if ($sumber === '') {
            return null;
        }

        $kunci = md5($sumber) . ($potongKartu ? ':kartu' : '');

        if (! array_key_exists($kunci, $this->cacheGambar)) {
            $this->cacheGambar[$kunci] = $this->prosesGambar($sumber, $potongKartu);
        }

        return $this->cacheGambar[$kunci];
    }

    public function logoDataUri(): ?string
    {
        if ($this->logoSudahDiambil) {
            return $this->logoDataUri;
        }

        $this->logoSudahDiambil = true;

        $sumber = trim((string) (PengaturanSitus::ambil('logo_path') ?? ''));

        if ($sumber === '') {
            return null;
        }

        try {
            $bytes = $this->ambilBytes($sumber, 2 * 1024 * 1024);

            if ($bytes === null) {
                return null;
            }

            $gambar = (new ImageManager(new Driver()))
                ->read($bytes)
                ->scaleDown(height: 56)
                ->toPng();

            return 'data:image/png;base64,' . base64_encode((string) $gambar);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function prosesGambar(string $sumber, bool $potongKartu = false): ?string
    {
        if ($this->batasWaktuGambar > 0 && time() > $this->batasWaktuGambar) {
            return null;
        }

        try {
            $bytes = $this->ambilBytes($sumber, 5 * 1024 * 1024);

            if ($bytes === null || @getimagesizefromstring($bytes) === false) {
                return null;
            }

            $gambar = (new ImageManager(new Driver()))->read($bytes);

            if ($potongKartu) {
                // Hero kartu laporan: crop tengah 16:9, JPEG kecil agar PDF ringan.
                $gambar = $gambar->cover(600, 338)->toJpeg(72);
            } else {
                $gambar = $gambar->scaleDown(width: 600)->toJpeg(70);
            }

            return 'data:image/jpeg;base64,' . base64_encode((string) $gambar);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function ambilBytes(string $sumber, int $maksByte): ?string
    {
        if (Str::startsWith($sumber, ['http://', 'https://'])) {
            $respons = Http::connectTimeout(3)
                ->timeout(6)
                ->withHeaders(['Accept' => 'image/jpeg,image/png,image/webp,image/*;q=0.8'])
                ->get($sumber);

            if (! $respons->successful()) {
                return null;
            }

            $tipe = strtolower((string) $respons->header('Content-Type'));

            if (! str_starts_with($tipe, 'image/')) {
                return null;
            }

            $isi = $respons->body();

            return (is_string($isi) && $isi !== '' && strlen($isi) <= $maksByte) ? $isi : null;
        }

        $disk = Storage::disk(config('filesystems.default', 'minio'));

        if (! $disk->exists($sumber)) {
            return null;
        }

        if ((int) $disk->size($sumber) > $maksByte) {
            return null;
        }

        $isi = $disk->get($sumber);

        return (is_string($isi) && $isi !== '') ? $isi : null;
    }

    // =====================================================================
    // SANITASI KONTEN
    // =====================================================================

    /**
     * Bersihkan HTML artikel agar aman & rapi dirender Dompdf:
     * hanya tag paragraf/list/kutipan/heading, tanpa atribut apa pun.
     * Sekaligus membuang artefak sumber (widget reaksi redaksi, anchor
     * gambar placeholder, penanda markdown "###", baris "_"/"-").
     */
    public function bersihkanIsi(?string $isi): string
    {
        $html = trim((string) $isi);

        if ($html === '') {
            return '';
        }

        // 0. Artefak sumber dibuang sebelum struktur HTML disederhanakan.
        $html = $this->buangAnchorPlaceholder($html);
        $html = $this->potongWidgetRedaksi($html);

        $blokTerlarang = 'script|style|iframe|svg|img|video|audio|object|embed|noscript|form|select|textarea|button|input|link|meta|canvas|map|picture|source|template';
        $tagDiizinkan = '<p><br><strong><b><em><i><u><ul><ol><li><blockquote><h2><h3><h4>';

        // 1. Buang elemen berbahaya beserta isinya.
        $html = (string) preg_replace('#<(' . $blokTerlarang . ')\b[^>]*>.*?</\1>#is', ' ', $html);
        $html = (string) preg_replace('#<(' . $blokTerlarang . ')\b[^>]*/?>#is', ' ', $html);

        // 2. Blok generik dijadikan paragraf agar pemisahan teks tetap terjaga.
        $html = (string) preg_replace('#<(div|section|article|main|header|footer|figure|figcaption)\b[^>]*>#i', '<p>', $html);
        $html = (string) preg_replace('#</(div|section|article|main|header|footer|figure|figcaption)>#i', '</p>', $html);

        // 3. Hanya tag daftar putih yang dipertahankan, lalu seluruh atribut dihapus.
        $html = strip_tags($html, $tagDiizinkan);
        $html = (string) preg_replace('#<([a-zA-Z][a-zA-Z0-9]*)(\s[^>]*)?>#', '<$1>', $html);

        // 4. Decode entitas, lalu bersihkan ulang bila hasil decode membentuk tag (mis. &lt;script&gt;).
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = strip_tags($html, $tagDiizinkan);
        $html = (string) preg_replace('#<([a-zA-Z][a-zA-Z0-9]*)(\s[^>]*)?>#', '<$1>', $html);

        // 4b. Ratakan paragraf bersarang hasil konversi div (p di dalam p tidak valid).
        for ($i = 0; $i < 3; $i++) {
            $sebelum = $html;
            $html = (string) preg_replace('#(<p>)\s*<p>#i', '$1', $html);
            $html = (string) preg_replace('#</p>\s*</p>#i', '</p>', $html);
            if ($html === $sebelum) {
                break;
            }
        }

        // 5. Teks tanpa struktur blok dirapikan tanpa merusak tag inline yang tersisa.
        if (! preg_match('~<(p|ul|ol|blockquote|h[1-6])\b~i', $html)) {
            if (preg_match('~<[a-zA-Z]~', $html)) {
                // Dua <br> berurutan dianggap pemisah paragraf; tag inline tetap dipertahankan.
                $html = (string) preg_replace('#(?:\s*<br\s*/?>\s*){2,}#i', '</p><p>', $html);
                $html = '<p>' . $html . '</p>';
                $html = (string) preg_replace('#<p>\s*(?:<br\s*/?>\s*)+#i', '<p>', $html);
                $html = (string) preg_replace('#(?:<br\s*/?>\s*)+</p>#i', '</p>', $html);
            } else {
                $paragraf = preg_split('/\R{2,}/', trim($html)) ?: [];
                $html = collect($paragraf)
                    ->map(fn ($bagian) => trim((string) $bagian))
                    ->filter()
                    ->map(fn ($bagian) => '<p>' . nl2br(e($bagian), false) . '</p>')
                    ->implode('');
            }
        }

        // 6. Heading markdown "### Teks" menjadi <h3>; baris "###" kosong dibuang.
        $html = $this->rapikanPenandaMarkdown($html);

        // 7. Buang paragraf/baris yang tersisa hanya berisi "_", "-", "###", dst.
        $html = $this->buangBarisSampah($html);

        // 8. Rapikan baris kosong berlebih, underscore inline, dan sisa penanda "###".
        $html = str_replace("\u{00A0}", ' ', $html);
        $html = (string) preg_replace('~(?:<br\s*/?>\s*){3,}~i', '<br><br>', $html);
        $html = (string) preg_replace('/(?:^|(?<=[\s>]))#{1,6}\s+/u', '', $html);
        $html = (string) preg_replace('#<p>\s*(?:<br\s*/?>)?\s*</p>#i', '', $html);

        return trim($html);
    }

    /**
     * Anchor yang teksnya hanya underscore/spasi adalah placeholder gambar dari
     * sumber berita; dibuang agar tidak mencetak garis/underscore di PDF.
     */
    protected function buangAnchorPlaceholder(string $html): string
    {
        return (string) preg_replace_callback('#<a\b[^>]*>(.*?)</a>#is', function (array $m): string {
            $teks = html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $teks = str_replace("\u{00A0}", ' ', $teks);

            return preg_match('/^[\s_\-–—]*$/u', $teks) ? '' : $m[0];
        }, $html);
    }

    /**
     * Widget reaksi redaksi (Editors Team + Like/Dislike/Funny/Angry/Sad/Wow)
     * selalu berada di ekor konten. Potong hanya bila pola reaksinya lengkap,
     * supaya kalimat sah yang sekadar menyebut "Editors Team" tidak ikut hilang.
     */
    protected function potongWidgetRedaksi(string $html): string
    {
        if (! preg_match('/Editors?\s*Team/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return $html;
        }

        $posisi = (int) $m[0][1];
        $ekor = html_entity_decode(strip_tags(substr($html, $posisi)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        foreach (['Like', 'Dislike', 'Wow', 'Angry', 'Sad'] as $label) {
            if (! preg_match('/\b' . $label . '\b/i', $ekor)) {
                return $html;
            }
        }

        return substr($html, 0, $posisi);
    }

    /**
     * "### Judul" dijadikan <h3>Judul</h3>; baris "###"/"_"/"-" berdiri sendiri dibuang.
     */
    protected function rapikanPenandaMarkdown(string $html): string
    {
        if (! str_contains($html, '#')) {
            return $html;
        }

        return (string) preg_replace_callback(
            '#<p\b[^>]*>((?:(?!</?p\b).)*?)</p>#is',
            function (array $m): string {
                if (! preg_match('/#{1,6}(\s|$)/u', $m[1])) {
                    return $m[0];
                }

                $baris = preg_split('#(<br\s*/?>)#i', $m[1], -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
                $keluar = '';
                $buffer = [];

                $flush = function () use (&$buffer, &$keluar): void {
                    $teks = trim(implode('', $buffer));
                    $teks = (string) preg_replace('#(?:<br\s*/?>\s*)+$#i', '', $teks);
                    if ($teks !== '' && ! $this->barisSampah($teks)) {
                        $keluar .= '<p>' . $teks . '</p>';
                    }
                    $buffer = [];
                };

                foreach ($baris as $potong) {
                    if (preg_match('#^<br\s*/?>$#i', $potong)) {
                        $buffer[] = $potong;
                        continue;
                    }

                    $polos = $this->teksPolos($potong);

                    if (preg_match('/^#{1,6}\s*$/u', $polos) || $this->barisSampah($potong)) {
                        continue;
                    }

                    if (preg_match('/^#{1,6}\s+(.+)$/su', $polos, $h)) {
                        $flush();
                        $judul = trim($h[1]);
                        if ($judul !== '' && ! $this->barisSampah($judul)) {
                            $keluar .= '<h3>' . e($judul) . '</h3>';
                        }
                        continue;
                    }

                    // Penanda "### " yang menempel setelah teks/sampah tetap dibuang.
                    if (preg_match('/#{1,6}(\s|$)/u', $potong)) {
                        $potong = (string) preg_replace('/(?:^|(?<=\s))#{1,6}\s+/u', '', $potong);
                        $potong = (string) preg_replace('/\s+#{1,6}\s*$/u', '', $potong);

                        if ($this->barisSampah($potong)) {
                            continue;
                        }
                    }

                    $buffer[] = $potong;
                }

                $flush();

                return $keluar;
            },
            $html
        );
    }

    /**
     * Buang baris/paragraf sisa yang hanya berisi tanda baca (mis. "_", "-", "###").
     */
    protected function buangBarisSampah(string $html): string
    {
        return (string) preg_replace_callback(
            '#<p\b[^>]*>((?:(?!</?p\b).)*?)</p>#is',
            function (array $m): string {
                $baris = preg_split('#(<br\s*/?>)#i', $m[1], -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
                $buffer = [];

                foreach ($baris as $potong) {
                    if (preg_match('#^<br\s*/?>$#i', $potong)) {
                        $buffer[] = $potong;
                        continue;
                    }

                    if ($this->barisSampah($potong)) {
                        continue;
                    }

                    $buffer[] = $potong;
                }

                $teks = implode('', $buffer);
                $teks = (string) preg_replace('#(?:<br\s*/?>\s*){3,}#i', '<br><br>', $teks);
                $teks = (string) preg_replace('#^(?:\s*<br\s*/?>)+#i', '', $teks);
                $teks = (string) preg_replace('#(?:<br\s*/?>\s*)+$#i', '', $teks);

                // Underscore liar yang diapit spasi (sisa placeholder) dibuang.
                $teks = (string) preg_replace('/(?<=\s)_{1,}(?=\s)/u', ' ', $teks);
                $teks = (string) preg_replace('/[ \t]{2,}/u', ' ', $teks);

                if ($this->teksPolos($teks) === '') {
                    return '';
                }

                return '<p>' . $teks . '</p>';
            },
            $html
        );
    }

    /**
     * Teks polos (tanpa tag/entitas/spasi ganda) untuk heuristik kebersihan.
     */
    protected function teksPolos(string $html): string
    {
        $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = str_replace("\u{00A0}", ' ', $teks);

        return trim((string) preg_replace('/\s+/u', ' ', $teks));
    }

    /**
     * Baris dianggap sampah bila kosong atau hanya berisi underscore/tanda baca.
     */
    protected function barisSampah(string $html): bool
    {
        $polos = $this->teksPolos($html);

        if ($polos === '') {
            return true;
        }

        return (bool) preg_match('/^[\s_\-–—.,;:•·*#]+$/u', $polos);
    }

    protected function tanggalSah(mixed $tanggal): ?string
    {
        $tanggal = trim((string) $tanggal);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $tanggal);

            return $parsed && $parsed->format('Y-m-d') === $tanggal ? $tanggal : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}