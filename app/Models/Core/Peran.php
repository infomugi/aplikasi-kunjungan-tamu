<?php

namespace App\Models\Core;

use App\Models\Content\Unduhan;
use App\Models\Content\Berita;
use App\Models\Content\GaleriFoto;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peran extends ModelDasar
{
    protected $table = 'sys_peran';

    protected $casts = [
        'hak_akses' => 'array',
    ];

    /**
     * Definisi Master Modul / Hak Akses Menu CMS Standard
     */
    public const DAFTAR_MODUL = [
        'media' => [
            'nama' => 'Publikasi Media & Berkas',
            'deskripsi' => 'Pengelolaan warta berita, galeri dokumentasi foto, berkas unduhan publik, dan tayangan iklan.',
            'items' => [
                'berita' => ['nama' => 'Berita & Artikel', 'deskripsi' => 'Buat, edit, terbitkan berita & artikel publikasi', 'routes' => ['admin.berita', 'admin.berita.tambah', 'admin.berita.edit', 'admin.berita.integrasi']],
                'galeri' => ['nama' => 'Galeri Foto & Album', 'deskripsi' => 'Kelola album kegiatan dan arsip foto dokumentasi', 'routes' => ['admin.galeri']],
                'unduhan' => ['nama' => 'Dokumen Unduhan', 'deskripsi' => 'Upload & kelola dokumen berkas, formulir, dan regulasi', 'routes' => ['admin.unduhan']],
                'iklan' => ['nama' => 'Manajemen Iklan', 'deskripsi' => 'Kelola banner internal, slot penempatan, dan statistik tayang iklan', 'routes' => ['admin.iklan', 'admin.iklan.slot']],
            ],
        ],
        'sistem' => [
            'nama' => 'Sistem & Pengaturan',
            'deskripsi' => 'Manajemen akun pengguna, hak akses peran, navigasi menu, dan konfigurasi situs.',
            'items' => [
                'pengguna' => ['nama' => 'Kelola Pengguna', 'deskripsi' => 'Manajemen akun admin, verifikasi pendaftaran, dan reset sandi', 'routes' => ['admin.pengguna']],
                'peran' => ['nama' => 'Peran & Hak Akses', 'deskripsi' => 'Konfigurasi wewenang peran pengguna (RBAC)', 'routes' => ['admin.peran']],
                'menu' => ['nama' => 'Menu Navigasi', 'deskripsi' => 'Pengaturan struktur menu header, footer, dan sidebar', 'routes' => ['admin.menu']],
                'pengaturan' => ['nama' => 'Pengaturan Portal', 'deskripsi' => 'Konfigurasi identitas situs, kontak resmi, SEO, dan media sosial', 'routes' => ['admin.pengaturan']],
            ],
        ],
    ];

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'peran_id');
    }

    /**
     * Cek apakah role memiliki izin untuk modul/fitur tertentu
     */
    public function punyaAkses(string $modulKey): bool
    {
        if ($this->slug === 'super-admin' || $this->slug === 'superadmin' || $this->slug === 'admin') {
            return true;
        }

        $akses = $this->hak_akses;

        if (empty($akses) || !is_array($akses)) {
            return false;
        }

        return in_array($modulKey, $akses);
    }
}
