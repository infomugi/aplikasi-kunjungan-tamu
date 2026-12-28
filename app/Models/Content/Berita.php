<?php

namespace App\Models\Content;

use App\Models\Core\Pengguna;

use App\Models\Core\ModelDasar;
use App\Support\AsetMedia;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Berita extends ModelDasar
{
    use SoftDeletes;

    const DELETED_AT = 'dihapus_pada';

    /** Kelompok tag entitas yang dikenali sistem. */
    const JENIS_TAG = [
        'person' => 'Personal',
        'kota' => 'Wilayah (Lokasi/Area/Tempat)',
        'instansi' => 'Instansi',
        'organisasi' => 'Organisasi/Kelompok',
        'kegiatan' => 'Kegiatan',
    ];

    /**
     * Opsi `robots` per-artikel (kolom M-1). Kunci kosong = tidak menimpa,
     * halaman mengikuti `seo_robots_default` + gerbang `seo_indexing` situs.
     * Nilai ditulis apa adanya ke `<meta name="robots">` lewat
     * `SeoSitus::robotsUntuk()`.
     */
    const SEO_ROBOTS_PILIHAN = [
        '' => 'Ikuti pengaturan situs',
        'index, follow' => 'index, follow',
        'index, nofollow' => 'index, nofollow',
        'noindex, follow' => 'noindex, follow',
        'noindex, nofollow' => 'noindex, nofollow',
    ];

    protected $table = 'media_berita';

    protected $casts = [
        'status_unggulan' => 'boolean',
        'status_headline' => 'boolean',
        'status_pilihan_editor' => 'boolean',
        'noindex' => 'boolean',
        'tanggal_publikasi' => 'datetime',
        'jadwal_publikasi_pada' => 'datetime',
        'dipublikasikan_pada' => 'datetime',
        'jumlah_dilihat' => 'integer',
        'skor_sentimen' => 'float',
        'tag' => 'array',
        'tag_entitas' => 'array',
    ];

    public function scopeTerbit($query)
    {
        return $query->where('status_publikasi', 'published');
    }

    public function scopeHeadline($query)
    {
        return $query->where('status_headline', true);
    }

    public function scopePilihanEditor($query)
    {
        return $query->where('status_pilihan_editor', true);
    }

    public function scopeWilayah($query, ?string $wilayah)
    {
        return $wilayah && $wilayah !== 'Semua Wilayah'
            ? $query->where('wilayah', $wilayah)
            : $query;
    }

    /**
     * Ekspresi SQL portabel untuk mencocokkan kolom `tag` (pola LIKE `?`).
     *
     * MySQL/MariaDB menyimpan `tag` sebagai JSON: LIKE pada kolom JSON tidak
     * pernah cocok karena nilainya dibandingkan sebagai JSON, sehingga harus
     * di-CAST ke teks dulu. Postgres memetakan `CHAR` ke `character(1)` yang
     * memotong nilai — `CAST(tag AS TEXT)` benar dan aman untuk kolom JSON
     * maupun teks (skema Neon). SQLite memperlakukan CHAR sebagai TEXT.
     *
     * @param  bool  $abaikanKapitalisasi  true = LOWER() dipakai agar perbandingan
     *                                     tidak peka kapitalisasi (resolusi slug tag).
     *                                     false = meniru `tag LIKE ?` apa adanya di
     *                                     MySQL/SQLite supaya semantik pencarian tidak
     *                                     berubah; di Postgres tetap CAST ke TEXT.
     * @param  string|null  $driver  Override driver untuk uji grammar lintas basis data.
     */
    public static function ekspresiTag(bool $abaikanKapitalisasi = false, ?string $driver = null): string
    {
        $driver ??= DB::connection()->getDriverName();

        if (! $abaikanKapitalisasi && $driver !== 'pgsql') {
            return 'tag LIKE ?';
        }

        $kolom = $driver === 'pgsql' ? 'CAST(tag AS TEXT)' : 'CAST(tag AS CHAR)';

        return $abaikanKapitalisasi
            ? "LOWER({$kolom}) LIKE ?"
            : "{$kolom} LIKE ?";
    }

    public function getWaktuLabelAttribute(): string
    {
        if (!$this->tanggal_publikasi) {
            return 'Baru saja';
        }

        return str_replace(' yang lalu', ' lalu', $this->tanggal_publikasi->locale('id')->diffForHumans());
    }

    public function getJumlahDilihatLabelAttribute(): string
    {
        $jumlah = (int) $this->jumlah_dilihat;

        if ($jumlah >= 1000000) {
            return rtrim(rtrim(number_format($jumlah / 1000000, 1, ',', '.'), '0'), ',') . 'jt';
        }

        if ($jumlah >= 1000) {
            return rtrim(rtrim(number_format($jumlah / 1000, 1, ',', '.'), '0'), ',') . 'rb';
        }

        return (string) $jumlah;
    }

    /**
     * Nama penulis yang tampil di publik: override pengirim WhatsApp untuk
     * artikel bot siaran, fallback ke nama akun penulis.
     */
    public function getNamaPenulisTampilAttribute(): string
    {
        $namaPenerbit = trim((string) ($this->nama_penerbit ?? ''));

        if ($namaPenerbit !== '') {
            return $namaPenerbit;
        }

        return $this->penulis?->nama_lengkap ?: 'Redaksi Jabar Istimewa';
    }

    public function getTagListAttribute(): array
    {
        return is_array($this->tag) ? $this->tag : [];
    }

    /**
     * Tag terkelompok: person, kota, instansi, organisasi, kegiatan.
     *
     * @return array<string, array<int, string>>
     */
    public function getTagEntitasGrupAttribute(): array
    {
        $grup = is_array($this->tag_entitas) ? $this->tag_entitas : [];
        $hasil = [];

        foreach (array_keys(self::JENIS_TAG) as $jenis) {
            $nilai = $grup[$jenis] ?? [];
            $hasil[$jenis] = is_array($nilai)
                ? array_values(array_filter(array_map(fn ($v) => trim((string) $v), $nilai), fn ($v) => $v !== ''))
                : [];
        }

        return $hasil;
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriBerita::class, 'kategori_id');
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'penulis_id');
    }

    public function galeri(): HasMany
    {
        return $this->hasMany(BeritaGaleri::class, 'berita_id')->orderBy('urutan');
    }

    /** Sumber integrasi asal artikel (null untuk artikel manual/import lama). */
    public function sumberIntegrasi(): BelongsTo
    {
        return $this->belongsTo(BeritaSumber::class, 'berita_sumber_id');
    }

    public function menungguJadwalPublikasi(): bool
    {
        return $this->status_publikasi === 'draft' && $this->jadwal_publikasi_pada !== null;
    }

    /**
     * Gambar cadangan bawaan. Sengaja tetap URL eksternal: tidak ada perubahan
     * tampilan untuk artikel tanpa gambar utama.
     */
    const GAMBAR_BAWAAN = 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800';

    /**
     * URL gambar utama untuk HTML/XML publik.
     *
     * Path disk privat TIDAK lagi memakai signed URL 7 hari: tanda tangan S3
     * memuat `X-Amz-Credential` (Access Key ID asli) dan bocor lewat `og:image`,
     * `<link rel="preload">`, JSON-LD, `window.PORTAL_DATA`, `<enclosure>` RSS
     * (ter-cache 300 d dan tersindikiasi), serta respons API publik. Sebagai
     * gantinya URL rute stream non-expiring + cache-buster `?v=` dari stempel
     * baris, sehingga penggantian gambar terbit lagi tanpa `immutable`.
     *
     * URL eksternal (CDN, Unsplash, artikel hasil integrasi) dikembalikan utuh.
     *
     * Artikel yang belum terbit (draft/arsip — pratinjau modal `berita-kelola`
     * dan daftar `berita-rekap`) diarahkan ke rute stream backend yang dijaga
     * `auth`+`peran`, karena rute publik tidak memuat session sehingga tidak
     * tahu bahwa pemanggilnya editor.
     */
    public function getGambarUrlAttribute(): string
    {
        $gambar = trim((string) ($this->gambar_utama ?? ''));

        if ($gambar === '') {
            return self::GAMBAR_BAWAAN;
        }

        if (str_starts_with($gambar, 'http://') || str_starts_with($gambar, 'https://')) {
            return $gambar;
        }

        // Slug kosong tidak punya URL stream yang bermakna.
        $slug = trim((string) ($this->slug ?? ''));

        if ($slug === '') {
            return self::GAMBAR_BAWAAN;
        }

        // Kolom status tidak selalu ikut ter-select. Bila tidak diketahui,
        // anggap terbit: lebih baik pratinjau kehilangan gambarnya daripada
        // gambar artikel publik pindah ke rute backend yang tidak bisa dibuka
        // pembaca (dan crawler).
        $terbit = ! array_key_exists('status_publikasi', $this->getAttributes())
            || $this->status_publikasi === 'published';

        // Rute belum terpasang (deploys bertahap): fallback, jangan 500 dan
        // jangan pernah mengembalikan signed URL.
        $url = AsetMedia::urlAset(
            'berita.gambar',
            ['slug' => $slug],
            $terbit ? null : 'admin.gambar.pratinjau',
            ['jenis' => 'berita', 'id' => $slug],
            $this->diperbarui_pada ?? $this->tanggal_publikasi
        );

        return $url ?? self::GAMBAR_BAWAAN;
    }

    public function getIsiKontenHtmlAttribute(): string
    {
        $isi = trim((string) ($this->isi_konten ?? ''));

        if ($isi === '') {
            return '';
        }

        if (preg_match('~<(p|div|ul|ol|li|blockquote|h[1-6]|table|figure|br)\b~i', $isi)) {
            return $isi;
        }

        if (preg_match('/<[a-zA-Z][^>]*>/', $isi)) {
            return nl2br($isi, false);
        }

        return collect(preg_split('/\R{2,}/', $isi) ?: [])
            ->map(fn ($paragraf) => trim($paragraf))
            ->filter()
            ->map(fn ($paragraf) => '<p>' . nl2br(e($paragraf), false) . '</p>')
            ->implode("\n");
    }

    public function getEstimasiMenitBacaAttribute(): int
    {
        $jumlahKata = str_word_count(strip_tags($this->isi_konten ?? ''));
        return max(1, (int) ceil($jumlahKata / 200));
    }
}

