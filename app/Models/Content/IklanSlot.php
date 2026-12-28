<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IklanSlot extends ModelDasar
{
    protected $table = 'media_iklan_slot';

    // Format penempatan yang dikenal sistem iklan.
    const FORMAT = ['leaderboard', 'rectangle', 'skyscraper', 'native', 'in-feed', 'responsive'];

    // Kelompok halaman tempat slot dipakai.
    const KELOMPOK = ['global', 'beranda', 'berita', 'galeri', 'unduhan', 'kontak', 'lapor'];

    /**
     * Placement key yang berada di atas the fold. Untuk slot ini lazy load justru
     * menunda unit pertama yang terlihat pengunjung (merugikan LCP), sehingga
     * default `muat_lazy` = false.
     */
    const DI_ATAS_LIPATAN = [
        'global.header',
        'beranda.hero',
        'berita.index.top',
        'berita.detail.top',
        'galeri.top',
        'unduhan.top',
        'kontak.top',
        'lapor.top',
    ];

    /**
     * Preset penempatan default portal — SATU-SATUNYA sumber kebenaran untuk
     * konfigurasi awal 19 placement key. Dibaca oleh:
     * - Database\Seeders\IklanSeeder (buat/perbarui baris slot saat seeding);
     * - App\Livewire\Backend\Iklan\SlotIklanKelola::isiDefaultSemua() (isi kolom kosong).
     *
     * Jangan menyalin ulang data ini ke tempat lain. `ad_client`, `ad_slot`,
     * `kode_jaringan`, dan `ad_format` sengaja tidak ada di preset: ID unit
     * jaringan iklan bersifat per-akun dan tidak bisa dikarang sistem.
     *
     * @return array<string, array{nama:string,kelompok:string,format:string,lebar:int|null,tinggi:int|null,lebar_mobile:int|null,tinggi_mobile:int|null,urutan:int}>
     */
    public static function presetPenempatan(): array
    {
        return [
            'global.header' => [
                'nama' => 'Header Global (Leaderboard)', 'kelompok' => 'global', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 10,
            ],
            'global.sidebar' => [
                'nama' => 'Sidebar Global (Rectangle)', 'kelompok' => 'global', 'format' => 'rectangle',
                'lebar' => 300, 'tinggi' => 250, 'lebar_mobile' => 300, 'tinggi_mobile' => 250, 'urutan' => 20,
            ],
            'global.footer' => [
                'nama' => 'Footer Global (Leaderboard)', 'kelompok' => 'global', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 30,
            ],
            'beranda.hero' => [
                'nama' => 'Beranda — Hero Billboard', 'kelompok' => 'beranda', 'format' => 'leaderboard',
                'lebar' => 970, 'tinggi' => 250, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 10,
            ],
            'beranda.in-feed' => [
                'nama' => 'Beranda — Selah Feed Berita', 'kelompok' => 'beranda', 'format' => 'in-feed',
                'lebar' => 336, 'tinggi' => 280, 'lebar_mobile' => 320, 'tinggi_mobile' => 250, 'urutan' => 20,
            ],
            'berita.index.top' => [
                'nama' => 'Daftar Berita — Atas', 'kelompok' => 'berita', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 10,
            ],
            'berita.index.in-feed' => [
                'nama' => 'Daftar Berita — Selah List', 'kelompok' => 'berita', 'format' => 'in-feed',
                'lebar' => 336, 'tinggi' => 280, 'lebar_mobile' => 320, 'tinggi_mobile' => 250, 'urutan' => 20,
            ],
            'berita.index.sidebar' => [
                'nama' => 'Daftar Berita — Sidebar', 'kelompok' => 'berita', 'format' => 'skyscraper',
                'lebar' => 300, 'tinggi' => 600, 'lebar_mobile' => 300, 'tinggi_mobile' => 600, 'urutan' => 30,
            ],
            'berita.detail.top' => [
                'nama' => 'Detail Berita — Bawah Judul', 'kelompok' => 'berita', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 10,
            ],
            'berita.detail.in-article' => [
                'nama' => 'Detail Berita — Dalam Artikel', 'kelompok' => 'berita', 'format' => 'rectangle',
                'lebar' => 300, 'tinggi' => 250, 'lebar_mobile' => 300, 'tinggi_mobile' => 250, 'urutan' => 20,
            ],
            'berita.detail.end' => [
                'nama' => 'Detail Berita — Akhir Artikel', 'kelompok' => 'berita', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 250, 'urutan' => 30,
            ],
            'berita.detail.sidebar' => [
                'nama' => 'Detail Berita — Sidebar', 'kelompok' => 'berita', 'format' => 'skyscraper',
                'lebar' => 300, 'tinggi' => 600, 'lebar_mobile' => 300, 'tinggi_mobile' => 600, 'urutan' => 40,
            ],
            'berita.detail.native' => [
                'nama' => 'Detail Berita — Native Ads', 'kelompok' => 'berita', 'format' => 'native',
                'lebar' => null, 'tinggi' => null, 'lebar_mobile' => null, 'tinggi_mobile' => null, 'urutan' => 50,
            ],
            'galeri.top' => [
                'nama' => 'Galeri — Atas Grid', 'kelompok' => 'galeri', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 10,
            ],
            'galeri.in-grid' => [
                'nama' => 'Galeri — Selah Grid Foto', 'kelompok' => 'galeri', 'format' => 'rectangle',
                'lebar' => 300, 'tinggi' => 250, 'lebar_mobile' => 320, 'tinggi_mobile' => 250, 'urutan' => 20,
            ],
            'unduhan.top' => [
                'nama' => 'Unduhan — Atas Daftar', 'kelompok' => 'unduhan', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 10,
            ],
            'unduhan.in-list' => [
                'nama' => 'Unduhan — Selah Daftar Berkas', 'kelompok' => 'unduhan', 'format' => 'in-feed',
                'lebar' => 336, 'tinggi' => 280, 'lebar_mobile' => 320, 'tinggi_mobile' => 250, 'urutan' => 20,
            ],
            'kontak.top' => [
                'nama' => 'Kontak — Atas Form', 'kelompok' => 'kontak', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 10,
            ],
            'lapor.top' => [
                'nama' => 'Lapor Jabar — Atas Form', 'kelompok' => 'lapor', 'format' => 'leaderboard',
                'lebar' => 728, 'tinggi' => 90, 'lebar_mobile' => 320, 'tinggi_mobile' => 100, 'urutan' => 10,
            ],
        ];
    }

    /**
     * Preset untuk satu placement key; null bila kunci custom (di luar preset portal).
     *
     * @return array<string, mixed>|null
     */
    public static function presetUntuk(string $kunci): ?array
    {
        return static::presetPenempatan()[trim($kunci)] ?? null;
    }

    /**
     * Default muat_lazy untuk satu penempatan: false di atas the fold, true sisanya.
     */
    public static function muatLazyDefault(string $kunci): bool
    {
        return !in_array(trim($kunci), static::DI_ATAS_LIPATAN, true);
    }

    protected $casts = [
        'status_aktif' => 'boolean',
        'muat_lazy' => 'boolean',
        'urutan' => 'integer',
        'lebar' => 'integer',
        'tinggi' => 'integer',
        'lebar_mobile' => 'integer',
        'tinggi_mobile' => 'integer',
    ];

    public function iklan(): HasMany
    {
        return $this->hasMany(Iklan::class, 'slot_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }

    public function scopeKelompok($query, string $kelompok)
    {
        return $query->where('kelompok', $kelompok);
    }

    /**
     * Cari slot berdasarkan placement key (mis. "berita.detail.top").
     */
    public static function findByKunci(string $kunci): ?self
    {
        return static::where('kunci', trim($kunci))->first();
    }

    /**
     * Label format yang siap ditampilkan di UI.
     */
    public function labelFormat(): string
    {
        return ucwords(str_replace('-', ' ', (string) $this->format));
    }

    /**
     * Ringkasan ukuran desktop "WxH" (kosong bila responsif).
     */
    public function ukuranTeks(): string
    {
        if (empty($this->lebar) && empty($this->tinggi)) {
            return 'Responsif';
        }

        return trim(($this->lebar ?? 'auto') . 'x' . ($this->tinggi ?? 'auto'));
    }
}
