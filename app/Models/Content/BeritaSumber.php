<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Models\Core\PengaturanSitus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Konfigurasi satu sumber integrasi berita (REST JSON atau RSS).
 */
class BeritaSumber extends ModelDasar
{
    public const JENIS_JSON = 'json';
    public const JENIS_RSS = 'rss';

    public const MODE_LIST = 'list';
    public const MODE_KEYWORD_NEWS = 'keyword_news';

    public const MODE_BULAN_BERJALAN = 'berjalan';
    public const MODE_BULAN_TETAP = 'tetap';

    /** Base URL bawaan sumber bertingkat (Simanis / Infomugi). */
    public const BASE_URL_BAWAAN = 'https://app.infomugi.com';

    public const AUTH_NONE = 'none';
    public const AUTH_HEADER = 'header';
    public const AUTH_QUERY = 'query';
    public const AUTH_BEARER = 'bearer';

    public const STATUS_BELUM = 'belum';
    public const STATUS_OK = 'ok';
    public const STATUS_ERROR = 'error';
    public const STATUS_SEBAGIAN = 'sebagian';

    public const PUBLISH_TIDAK = 'tidak';
    public const PUBLISH_DRAFT = 'draft';
    public const PUBLISH_LANGSUNG = 'langsung';
    public const PUBLISH_TERJADWAL = 'terjadwal';

    public const SUMBER_PUBLIKASI_MANUAL = 'manual';
    public const SUMBER_PUBLIKASI_CRON = 'cron';
    public const SUMBER_PUBLIKASI_IMPORT = 'import';
    public const SUMBER_PUBLIKASI_BOT = 'bot';
    public const SUMBER_PUBLIKASI_API = 'api';

    protected $table = 'berita_sumber';

    protected $casts = [
        'headers' => 'array',
        'pagination' => 'array',
        'mapping' => 'array',
        'mapping_kategori' => 'array',
        'parent_query' => 'array',
        'detail_query' => 'array',
        'url_artikel_dedup' => 'boolean',
        'aktif' => 'boolean',
        'sinkron_otomatis' => 'boolean',
        'auto_rewrite' => 'boolean',
        'auto_publish' => 'string',
        'jadwal_offset_menit' => 'integer',
        'publish_broadcast' => 'boolean',
        'bulan_sumber_halaman' => 'boolean',
        'bersihkan_boilerplate' => 'boolean',
        'batas_per_run' => 'integer',
        'maks_per_hari' => 'integer',
        'maks_halaman' => 'integer',
        'batas_keyword' => 'integer',
        'maks_halaman_per_keyword' => 'integer',
        'interval_menit' => 'integer',
        'terakhir_jumlah' => 'integer',
        'terakhir_rewrite' => 'integer',
        'terakhir_sinkron_at' => 'datetime',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriBerita::class, 'kategori_id');
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Core\Pengguna::class, 'penulis_id');
    }

    public function batch(): HasMany
    {
        return $this->hasMany(BeritaSinkronBatch::class, 'sumber_id')->orderByDesc('dibuat_pada');
    }

    /** Keyword hasil "Sinkron Keyword" (FR-18) untuk sumber mode keyword_news. */
    public function keyword(): HasMany
    {
        return $this->hasMany(BeritaSumberKeyword::class, 'berita_sumber_id')->orderBy('label');
    }

    /** Kunci pengaturan penyimpanan API key sumber ini. */
    public function kunciPengaturanApiKey(): string
    {
        return 'berita_sumber_' . $this->id . '_api_key';
    }

    public function ambilApiKey(): string
    {
        return trim((string) PengaturanSitus::ambil($this->kunciPengaturanApiKey(), ''));
    }

    public function simpanApiKey(?string $nilai): void
    {
        PengaturanSitus::simpan($this->kunciPengaturanApiKey(), $nilai, 'integrasi_berita');
    }

    public function hapusApiKey(): void
    {
        PengaturanSitus::query()->where('kunci_pengaturan', $this->kunciPengaturanApiKey())->delete();
    }

    /**
     * Base URL efektif: kolom sumber → pengaturan global → bawaan Simanis.
     */
    public function baseUrlEfektif(): string
    {
        $khusus = trim((string) ($this->base_url ?? ''));

        if ($khusus !== '') {
            return rtrim($khusus, '/');
        }

        try {
            $global = trim((string) PengaturanSitus::ambil('integrasi_berita_base_url', self::BASE_URL_BAWAAN));
        } catch (\Throwable) {
            $global = '';
        }

        return rtrim($global !== '' ? $global : self::BASE_URL_BAWAAN, '/');
    }

    /**
     * Gabungkan endpoint/path relatif ke base URL. URL absolut dibiarkan.
     * Guard SSRF tetap dijalankan klien HTTP setelah resolusi.
     */
    public function resolusiUrl(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            return $this->baseUrlEfektif();
        }

        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }

        return $this->baseUrlEfektif() . '/' . ltrim($path, '/');
    }

    public function memakaiKeywordNews(): bool
    {
        return $this->jenis === self::JENIS_JSON && $this->mode === self::MODE_KEYWORD_NEWS;
    }

    /** Apakah artikel hasil sumber ini harus dijadwalkan terbit otomatis. */
    public function publishOtomatisAktif(): bool
    {
        return in_array((string) $this->auto_publish, [self::PUBLISH_LANGSUNG, self::PUBLISH_TERJADWAL], true);
    }

    /**
     * Apakah sumber memindahkan item penampungan ke Berita tanpa aksi editor.
     * `draft` ikut dihitung karena promosi tetap terjadi (hanya statusnya draft).
     */
    public function promosiOtomatisAktif(): bool
    {
        return in_array((string) $this->auto_publish, [
            self::PUBLISH_DRAFT,
            self::PUBLISH_LANGSUNG,
            self::PUBLISH_TERJADWAL,
        ], true);
    }

    /**
     * Waktu jadwal publikasi berdasarkan konfigurasi sumber.
     * `tidak` mengembalikan null (tidak pernah dijadwalkan).
     */
    public function jadwalPublikasiDari(?\DateTimeInterface $dasar = null): ?\Carbon\CarbonInterface
    {
        if (!$this->publishOtomatisAktif()) {
            return null;
        }

        $dasar = $dasar !== null
            ? \Illuminate\Support\Carbon::instance($dasar)
            : now();

        if ((string) $this->auto_publish === self::PUBLISH_TERJADWAL) {
            return $dasar->copy()->addMinutes(max(0, (int) $this->jadwal_offset_menit));
        }

        return $dasar->copy();
    }

    /** Bulan `YYYY-MM` untuk placeholder {bulan}. */
    public function bulanEfektif(): string
    {
        $tetap = trim((string) ($this->bulan_tetap ?? ''));

        if ($this->mode_bulan === self::MODE_BULAN_TETAP && preg_match('/^\d{4}-\d{2}$/', $tetap) === 1) {
            return $tetap;
        }

        return now()->format('Y-m');
    }

    /** @return Attribute<string,never> */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->terakhir_status) {
            self::STATUS_OK => 'Terhubung',
            self::STATUS_ERROR => 'Gagal',
            self::STATUS_SEBAGIAN => 'Sebagian',
            default => 'Belum sinkron',
        });
    }

    public function jatuhTempo(): bool
    {
        if ($this->terakhir_sinkron_at === null) {
            return true;
        }

        $interval = max(1, (int) $this->interval_menit);

        return $this->terakhir_sinkron_at->lte(now()->subMinutes($interval));
    }
}