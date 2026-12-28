<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\Local\LocalFilesystemAdapter;

/**
 * Pembaca bersama aset gambar yang tersimpan sebagai path privat di disk.
 *
 * Hanya boleh ada SATU mekanisme baca multi-disk + guard traversal: dulu dipakai
 * `SeoController::baca()` untuk ikon/branding, kini dipakai juga oleh rute stream
 * gambar konten (`/gambar/...`). Alasannya `StorageService::getUrl()` dan
 * `getTemporaryUrl()` menghasilkan signed URL S3 yang memuat
 * `X-Amz-Credential` — kredensial itu ikut tercetak di `og:image`,
 * `<enclosure>` RSS, dan `window.PORTAL_DATA` yang publik serta ter-cache.
 *
 * Kelas ini sengaja tidak menyediakan "URL publik" sendiri: pemanggil (model)
 * yang menyusun URL rute stream lewat `urlStream()`. Urutan disk yang dicoba
 * dibedakan: penuh untuk aset branding (tahan pindah profil penyimpanan),
 * terbatas untuk gambar konten (lihat DISK_KADANG_KONTEN).
 */
final class AsetMedia
{
    /** Raster yang boleh dialirkan searah. SVG ditolak (vektor XSS same-origin). */
    private const MIME_RASTER = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'avif' => 'image/avif',
    ];

    /** Penanda cache ukuran berkas; dipisah per disk aktif. */
    private const KUNCI_UKURAN = 'media:ukuran:';

    /** Ukuran gambar di-cache sehari: satu HEAD per berkas, bukan per permintaan. */
    private const UMUR_UKURAN = 86400;

    /**
     * Disk cadangan yang sah untuk GAMBAR KONTEN, selain disk aktif.
     *
     * Penelusuran SEMUA disk terdaftar (R-4: profil penyimpanan bisa berpindah
     * dan aset lama tertinggal di disk sebelumnya) hanya dipertahankan untuk aset
     * BRANDING. Gambar konten selalu ditulis ke disk aktif, sedangkan mencoba
     * disk S3 tanpa kredensial berarti satu request jaringan + exception per
     * permintaan pada setiap baris menggantung — noise log yang tidak sepadan.
     */
    private const DISK_KADANG_KONTEN = ['public', 'local'];

    /** Kesiapan disk, dinilai sekali per request (config tidak berubah sendiri). */
    /** @var array<string, bool> */
    private static array $siap = [];

    /** Path yang sudah dicatat kegagalannya request ini: catat sekali, bukan per disk. */
    /** @var array<string, true> */
    private static array $dicatat = [];

    /**
     * Path disk yang aman dari nilai kolom gambar. Kosong, URL absolut, dan
     * path traversal => null.
     */
    public static function pathDisk(mixed $nilai): ?string
    {
        $mentah = trim((string) $nilai);

        // URL absolut maupun protocol-relative bukan path disk.
        if (Str::startsWith(strtolower($mentah), ['http://', 'https://', '//', 'data:'])) {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', $mentah), '/');

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        return $path;
    }

    /**
     * Isi berkas dari disk aktif lalu disk cadangan yang sah; gagal = null.
     *
     * `$konten = true` mempersempit percobaan ke disk aktif + `public`/`local`
     * (lihat DISK_KADANG_KONTEN). Kegagalan dibaca SEKALI per path per request
     * pada level `info`: rute gambar konten dipanggil tiap tayangan halaman, dan
     * satu baris `warning` per disk per permintaan hanya menimbun log saat ada
     * baris database yang menunjuk berkas yang sudah tidak ada.
     */
    public static function baca(?string $path, bool $konten = false): ?string
    {
        $path = self::pathDisk($path);

        if ($path === null) {
            return null;
        }

        $gagal = [];

        foreach (self::diskKandidat($konten) as $disk) {
            try {
                $filer = Storage::disk($disk);

                if ($filer->exists($path)) {
                    $isi = $filer->get($path);

                    if (is_string($isi) && $isi !== '') {
                        return $isi;
                    }
                }
            } catch (\Throwable $e) {
                $gagal[] = $disk;
            }
        }

        if ($gagal !== [] && ! isset(self::$dicatat[$path])) {
            self::$dicatat[$path] = true;
            Log::info('AsetMedia: '.implode(', ', $gagal).' tidak dapat membaca '.$path.'.');
        }

        return null;
    }

    /**
     * Disk yang layak dicoba, diurutkan: disk aktif pertama.
     *
     * Disk S3 tanpa kredensial/bucket dilewati lebih dulu — `Storage::disk()`
     * memang berhasil dibuat, tapi `exists()` baru melempar
     * `UnableToCheckFileExistence` setelah satu percobaan jaringan.
     *
     * @return array<int, string>
     */
    public static function diskKandidat(bool $hanyaKonten = false): array
    {
        $aktif = (string) config('filesystems.default', '');

        $kandidat = $hanyaKonten
            ? array_merge([$aktif], self::DISK_KADANG_KONTEN)
            : array_merge([$aktif], array_keys((array) config('filesystems.disks', [])));

        return array_values(array_unique(array_filter(
            $kandidat,
            fn (string $disk): bool => $disk !== '' && self::diskSiap($disk)
        )));
    }

    /**
     * Disk bisa ditelusuri? Adapter lokal — termasuk disk hasil
     * `Storage::fake()` — selalu ya, sehingga tes tidak bergantung pada isi
     * `.env`. Disk S3 harus punya key + secret + bucket: tanpa itu `exists()`
     * hanya menghasilkan exception setelah percobaan jaringan.
     */
    public static function diskSiap(string $disk): bool
    {
        if (isset(self::$siap[$disk])) {
            return self::$siap[$disk];
        }

        try {
            $filer = Storage::disk($disk);
        } catch (\Throwable $e) {
            return self::$siap[$disk] = false;
        }

        if ($filer->getAdapter() instanceof LocalFilesystemAdapter) {
            return self::$siap[$disk] = true;
        }

        if ((string) config("filesystems.disks.{$disk}.driver", '') !== 's3') {
            return self::$siap[$disk] = false;
        }

        foreach (['key', 'secret', 'bucket'] as $atribut) {
            if (trim((string) config("filesystems.disks.{$disk}.{$atribut}", '')) === '') {
                return self::$siap[$disk] = false;
            }
        }

        return self::$siap[$disk] = true;
    }

    /**
     * MIME hasil sniff byte pertama, fallback ke ekstensi. Format tak dikenal
     * dan SVG => null agar rute konten tidak pernah mengirim markup searah.
     */
    public static function mimeGambar(?string $path, string $isi): ?string
    {
        if (str_starts_with(ltrim($isi), '<')) {
            return null;
        }

        if (str_starts_with($isi, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }

        if (str_starts_with($isi, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }

        if (preg_match('~^GIF8[79]a~', $isi) === 1) {
            return 'image/gif';
        }

        if (strlen($isi) >= 12 && substr($isi, 0, 4) === 'RIFF' && substr($isi, 8, 4) === 'WEBP') {
            return 'image/webp';
        }

        if (strlen($isi) >= 12 && substr($isi, 4, 4) === 'ftyp' && preg_match('~avif|avis~', substr($isi, 8, 4)) === 1) {
            return 'image/avif';
        }

        $ekstensi = strtolower((string) pathinfo((string) parse_url((string) $path, PHP_URL_PATH), PATHINFO_EXTENSION));

        return self::MIME_RASTER[$ekstensi] ?? null;
    }

    /**
     * Ukuran berkas dalam byte, untuk `<enclosure length>` pada RSS.
     *
     * `null` berarti tidak dapat dipastikan (URL eksternal, berkas hilang, atau
     * disk gagal menjawab) — pemanggil TIDAK boleh menulis angka pengganti;
     * panjang bohong `0` lebih buruk daripada atribut yang tidak ada.
     */
    public static function ukuran(mixed $nilai): ?int
    {
        $path = self::pathDisk($nilai);

        if ($path === null) {
            return null;
        }

        $kunci = self::KUNCI_UKURAN.config('filesystems.default').':'.$path;

        try {
            $tersimpan = Cache::get($kunci);
        } catch (\Throwable $e) {
            $tersimpan = null;
        }

        if (is_int($tersimpan)) {
            return $tersimpan > 0 ? $tersimpan : null;
        }

        $ukuran = null;

        foreach (self::diskKandidat(true) as $disk) {
            try {
                $filer = Storage::disk($disk);

                if ($filer->exists($path)) {
                    $ukuran = (int) $filer->size($path);

                    break;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        // 0 = "sudah dicoba dan tidak ada": jangan mengulang HEAD tiap permintaan.
        try {
            Cache::put($kunci, $ukuran ?? 0, self::UMUR_UKURAN);
        } catch (\Throwable $e) {
            // Cache mati bukan alasan untuk gagal render.
        }

        return $ukuran;
    }

    /**
     * URL absolut non-expiring menuju rute stream gambar, dengan cache-buster
     * `?v=` dari stempel perubahan baris.
     *
     * `null` bila rute belum terdaftar — pemanggil memilih fallback bawaannya,
     * sehingga deploy bertahap tidak pernah menghasilkan HTTP 500 dan tidak
     * pernah kembali ke signed URL.
     *
     * @param  array<string, mixed>  $parameter
     */
    public static function urlStream(string $namaRute, array $parameter, mixed $stempel = null): ?string
    {
        if (! Route::has($namaRute)) {
            return null;
        }

        if ($stempel !== null) {
            $parameter['v'] = self::versi($stempel);
        }

        return SeoSitus::url(route($namaRute, $parameter, false));
    }

    /**
     * Pilih URL stream sesuai kelayakan publik sebuah aset.
     *
     * Aset yang sudah layak tampil publik memakai rute stream publik: tanpa
     * session, boleh di-cache bersama, dan dapat diambil crawler share-preview.
     * Aset draft/arsip/album tersembunyi memakai rute backend yang dijaga
     * `auth` + `peran`, karena rute publik memang tidak memuat StartSession
     * sehingga tidak dapat mengenali siapa pun yang memanggilnya.
     *
     * Rute pratinjau yang belum terpasang (deploys bertahap) diabaikan dan
     * pemanggil jatuh ke rute publik => 404 untuk anonim, bukan HTTP 500.
     *
     * @param  array<string, mixed>  $parameter
     * @param  array<string, mixed>  $parameterPratinjau
     */
    public static function urlAset(
        string $rutePublik,
        array $parameter,
        ?string $rutePratinjau,
        array $parameterPratinjau = [],
        mixed $stempel = null
    ): ?string {
        if ($rutePratinjau !== null) {
            $pratinjau = self::urlStream($rutePratinjau, $parameterPratinjau, $stempel);

            if ($pratinjau !== null) {
                return $pratinjau;
            }
        }

        return self::urlStream($rutePublik, $parameter, $stempel);
    }

    /** Penanda versi ringkas dari kolom waktu (Carbon) maupun string mentah. */
    public static function versi(mixed $stempel): string
    {
        if ($stempel instanceof \DateTimeInterface) {
            return $stempel->format('YmdHis');
        }

        $angka = preg_replace('/\D/', '', (string) $stempel);

        return $angka === '' || $angka === null ? '0' : substr($angka, 0, 14);
    }
}
