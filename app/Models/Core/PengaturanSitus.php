<?php

namespace App\Models\Core;

/**
 * Kunci/nilai pengaturan situs (sys_pengaturan_situs).
 *
 * Model ini SENGAJA tidak lagi menyediakan `ambilUrl()`: fungsi itu satu-satunya
 * penghasil signed URL (`StorageService::getTemporaryUrl()`) untuk aset yang
 * masuk HTML, dan tanda tangan S3 ikut mencetak `X-Amz-Credential` ke
 * `og:image`, `<enclosure>` RSS, `window.PORTAL_DATA`, dan respons API publik.
 * Nilai path mentah diambil dengan `ambil($kunci)`; URL-nya disusun lewat rute
 * stream (`SeoSitus::*Url()` untuk branding, `AsetMedia::urlAset()` untuk gambar
 * konten). Jadi kelas bug ini tidak bisa hidup lagi satu panggilan sebelum
 * terlihat di produksi.
 */
class PengaturanSitus extends ModelDasar
{
    protected $table = 'sys_pengaturan_situs';

    protected $guarded = ['id'];

    /**
     * Ambil nilai pengaturan berdasarkan kunci.
     */
    public static function ambil(string $kunci, $default = null): ?string
    {
        $pengaturan = static::where('kunci_pengaturan', $kunci)->first();
        return $pengaturan?->nilai_pengaturan ?? $default;
    }

    /**
     * Simpan atau perbarui nilai pengaturan.
     *
     * Memo request-scope ikut dijaga (M3): tanpa ini, baca-after-tulis pada request
     * yang sama masih mengembalikan nilai pra-simpan — flash "cache diperbarui"
     * salah dan form terisi nilai lama.
     */
    public static function simpan(string $kunci, ?string $nilai, string $kelompok = 'umum'): static
    {
        $pengaturan = static::updateOrCreate(
            ['kunci_pengaturan' => $kunci],
            ['nilai_pengaturan' => $nilai, 'kelompok' => $kelompok]
        );

        \App\Support\SeoSitus::segar($kunci, $nilai);

        if ($kunci === 'site_url') {
            \App\Support\TautanPublik::lupaBasis();
        }

        return $pengaturan;
    }

    /**
     * Tema layout admin aktif (request-scoped, tanpa query berulang).
     */
    public static function temaLayout(): string
    {
        if (app()->bound('cms.tema_layout')) {
            return app('cms.tema_layout');
        }

        $tema = static::ambil('tema_layout_admin', 'basic') === 'hostinger' ? 'hostinger' : 'basic';
        app()->instance('cms.tema_layout', $tema);

        return $tema;
    }

    /**
     * Ambil semua pengaturan dalam satu kelompok.
     */
    public static function kelompok(string $kelompok): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('kelompok', $kelompok)->get();
    }
}
