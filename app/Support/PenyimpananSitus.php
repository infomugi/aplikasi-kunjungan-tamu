<?php

namespace App\Support;

use App\Models\Core\PengaturanSitus;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Overlay kredensial S3-compatible (MinIO/Wasabi/Cloudflare R2/Supabase Storage)
 * dari sys_pengaturan_situs ke config('filesystems') sehingga disk dan bucket
 * dapat dipindah dari panel admin tanpa mengubah .env atau rebuild container.
 */
class PenyimpananSitus
{
    public const KELOMPOK = 'penyimpanan';

    /** Kunci yang dibaca dari DB; nilai kosong berarti "ikuti .env". */
    public const BIDANG = [
        'storage_disk_aktif',
        'storage_endpoint',
        'storage_bucket',
        'storage_key',
        'storage_secret',
        'storage_region',
        'storage_url',
        'storage_path_style',
        'storage_visibility',
    ];

    /** Kunci DB => atribut config disk S3. */
    private const PETA_ATTRIBUT = [
        'storage_endpoint' => 'endpoint',
        'storage_bucket' => 'bucket',
        'storage_key' => 'key',
        'storage_secret' => 'secret',
        'storage_region' => 'region',
        'storage_url' => 'url',
    ];

    private static bool $sudahDiterapkan = false;

    /** @var array<string, array> Config disk S3 sebelum overlay (nilai .env). */
    private static array $pristine = [];

    /** @return array<string, string> */
    public static function dariDatabase(): array
    {
        try {
            if (! Schema::hasTable('sys_pengaturan_situs')) {
                return [];
            }

            return PengaturanSitus::query()
                ->whereIn('kunci_pengaturan', self::BIDANG)
                ->pluck('nilai_pengaturan', 'kunci_pengaturan')
                ->map(fn ($nilai): string => trim((string) $nilai))
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** Daftar disk yang tersedia pada dropdown profil. */
    public static function daftarDisk(): array
    {
        return array_keys((array) config('filesystems.disks', []));
    }

    public static function adalahS3(?string $disk): bool
    {
        $disk = (string) $disk;

        return $disk !== '' && (string) config("filesystems.disks.{$disk}.driver", '') === 's3';
    }

    /** Terapkan overlay dari DB (sekali per request). */
    public static function terapkan(): void
    {
        if (self::$sudahDiterapkan) {
            return;
        }

        self::$sudahDiterapkan = true;
        self::buangDisk(self::tempel(self::dariDatabase()));
    }

    /**
     * Baca ulang DB, pasang ulang config, dan buang instance disk yang ter-cache
     * supaya klien AWS berikutnya dibuat dari kredensial baru.
     */
    public static function segarkan(): void
    {
        $sebelum = array_merge(array_keys(self::$pristine), self::diskTerkait());
        self::$sudahDiterapkan = false;
        self::terapkan();
        self::buangDisk(array_merge($sebelum, self::diskTerkait()));
    }

    public static function secretEfektif(string $disk): string
    {
        return (string) config("filesystems.disks.{$disk}.secret", '');
    }

    /**
     * Access Key ID aktif setelah overlay DB (untuk uji koneksi saat kolom form
     * sengaja dibiarkan kosong — nilai kredensial tidak pernah dimuat ke properti).
     */
    public static function keyEfektif(string $disk): string
    {
        return (string) config("filesystems.disks.{$disk}.key", '');
    }

    /**
     * Pasang nilai dari form tanpa menyimpannya (untuk uji koneksi).
     * Nilai kosong pada form dianggap "ikuti .env" karena config dikembalikan
     * ke pristine terlebih dahulu sebelum overlay form diterapkan.
     *
     * @return array snapshot config('filesystems') untuk pulihkan()
     */
    public static function terapkanSementara(array $nilai): array
    {
        $snapshot = (array) config('filesystems', []);

        $disk = $nilai['storage_disk_aktif'] ?? '';
        $terpengaruh = array_keys(self::$pristine);

        if ($disk !== '' && isset(self::$pristine[$disk])) {
            config(["filesystems.disks.{$disk}" => self::$pristine[$disk]]);
        }

        $terpengaruh = array_merge($terpengaruh, self::tempel($nilai));

        if ($disk !== '') {
            $terpengaruh[] = $disk;
        }

        self::buangDisk($terpengaruh);

        return $snapshot;
    }

    /** Kembalikan config filesystem ke snapshot sebelum uji koneksi. */
    public static function pulihkan(array $snapshot): void
    {
        $terpengaruh = array_merge(array_keys(self::$pristine), self::diskTerkait());
        config(['filesystems' => $snapshot]);
        self::$sudahDiterapkan = false;
        self::terapkan();
        self::buangDisk(array_merge($terpengaruh, self::diskTerkait()));
    }

    /**
     * Nilai efektif setelah overlay, untuk pratinjau/status.
     *
     * @return array<string, mixed>
     */
    public static function ringkas(?string $disk = null): array
    {
        $disk = (string) ($disk ?: config('filesystems.default', 'minio'));

        return [
            'disk' => $disk,
            'driver' => (string) config("filesystems.disks.{$disk}.driver", ''),
            'endpoint' => (string) config("filesystems.disks.{$disk}.endpoint", ''),
            'bucket' => (string) config("filesystems.disks.{$disk}.bucket", ''),
            'region' => (string) config("filesystems.disks.{$disk}.region", ''),
            'url' => (string) config("filesystems.disks.{$disk}.url", ''),
            'key' => (string) config("filesystems.disks.{$disk}.key", ''),
            'punya_secret' => filled((string) config("filesystems.disks.{$disk}.secret", '')),
            'path_style' => (bool) config("filesystems.disks.{$disk}.use_path_style_endpoint", false),
            'visibility' => (string) config("filesystems.disks.{$disk}.visibility", 'private'),
        ];
    }

    /**
     * Tulis nilai non-kosong ke config. Kunci kosong dibiarkan memakai .env.
     *
     * @param  array<string, string>  $nilai
     * @return list<string> disk yang config-nya berubah
     */
    private static function tempel(array $nilai): array
    {
        $disk = $nilai['storage_disk_aktif'] ?? '';
        $semuaDisk = self::daftarDisk();

        if ($disk !== '' && in_array($disk, $semuaDisk, true)) {
            config(['filesystems.default' => $disk]);
        } else {
            $disk = (string) config('filesystems.default', '');
        }

        if ($disk === '' || (string) config("filesystems.disks.{$disk}.driver", '') !== 's3') {
            return [];
        }

        if (! isset(self::$pristine[$disk])) {
            self::$pristine[$disk] = (array) config("filesystems.disks.{$disk}", []);
        }

        $overlay = [];

        foreach (self::PETA_ATTRIBUT as $kunci => $atribut) {
            if (($nilai[$kunci] ?? '') !== '') {
                $overlay["filesystems.disks.{$disk}.{$atribut}"] = $nilai[$kunci];
            }
        }

        if (in_array($nilai['storage_path_style'] ?? '', ['0', '1'], true)) {
            $overlay["filesystems.disks.{$disk}.use_path_style_endpoint"] = $nilai['storage_path_style'] === '1';
        }

        if (in_array($nilai['storage_visibility'] ?? '', ['private', 'public'], true)) {
            $overlay["filesystems.disks.{$disk}.visibility"] = $nilai['storage_visibility'];
        }

        if ($overlay !== []) {
            config($overlay);

            return [$disk];
        }

        return [];
    }

    /** @return list<string> disk S3 yang ada di config saat ini */
    private static function diskTerkait(): array
    {
        $default = (string) config('filesystems.default', '');

        return array_values(array_unique(array_filter([$default])));
    }

    /** @param list<string> $nama */
    private static function buangDisk(array $nama): void
    {
        foreach (array_unique($nama) as $disk) {
            if ($disk !== '' && in_array($disk, self::daftarDisk(), true)) {
                Storage::forgetDisk($disk);
            }
        }
    }
}
