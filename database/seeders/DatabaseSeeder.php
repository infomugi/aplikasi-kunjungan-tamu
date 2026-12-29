<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Content\KategoriGaleri;
use App\Models\Content\KategoriUnduhan;
use App\Models\Content\Unduhan;
use App\Models\Content\KategoriBerita;
use App\Models\Content\Berita;
use App\Models\Content\GaleriAlbum;
use App\Models\Content\GaleriFoto;
use App\Models\Core\Peran;
use App\Models\Core\Pengguna;
use App\Models\Core\Menu;
use App\Models\Core\PengaturanSitus;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Role & Hak Akses
        $peranSuperAdmin = Peran::updateOrCreate(
            ['slug' => 'super-admin'],
            [
                'nama_peran' => 'Super Admin',
                'deskripsi' => 'Pengelola sistem utama & seluruh hak akses modul CMS',
                'hak_akses' => ['*'],
            ]
        );

        $peranEditor = Peran::updateOrCreate(
            ['slug' => 'editor-berita'],
            [
                'nama_peran' => 'Editor Konten',
                'deskripsi' => 'Pengelola publikasi warta, artikel liputan, & album dokumentasi galeri',
                'hak_akses' => ['berita', 'galeri', 'unduhan', 'iklan'],
            ]
        );

        // 2. Akun Super Administrator Default
        $admin = Pengguna::updateOrCreate(
            ['email' => 'admin@starterkit.test'],
            [
                'peran_id' => $peranSuperAdmin->id,
                'nama_lengkap' => 'Super Administrator',
                'kata_sandi' => bcrypt('password'),
                'nomor_telepon' => '081234567890',
                'status_aktif' => true,
            ]
        );

        // 3. Pengaturan Situs Awal
        $settings = [
            ['kunci_pengaturan' => 'nama_situs', 'nilai_pengaturan' => 'Standard Website Starterkit', 'kelompok' => 'umum'],
            ['kunci_pengaturan' => 'tagline_situs', 'nilai_pengaturan' => 'Modern, Fast, and Scalable Web Portal', 'kelompok' => 'umum'],
            ['kunci_pengaturan' => 'deskripsi_situs', 'nilai_pengaturan' => 'Platform starterkit enterprise berbasis Laravel 11 dan Livewire 4.', 'kelompok' => 'umum'],
            ['kunci_pengaturan' => 'email_kontak', 'nilai_pengaturan' => 'info@starterkit.test', 'kelompok' => 'kontak'],
            ['kunci_pengaturan' => 'nomor_telepon', 'nilai_pengaturan' => '(021) 1234 5678', 'kelompok' => 'kontak'],
            ['kunci_pengaturan' => 'nomor_whatsapp', 'nilai_pengaturan' => '081234567890', 'kelompok' => 'kontak'],
            ['kunci_pengaturan' => 'alamat_kantor', 'nilai_pengaturan' => 'Jl. Jenderal Sudirman No. 123, Jakarta Pusat', 'kelompok' => 'kontak'],
            ['kunci_pengaturan' => 'jam_operasional', 'nilai_pengaturan' => 'Senin - Jumat: 08.00 - 17.00 WIB', 'kelompok' => 'kontak'],
            ['kunci_pengaturan' => 'facebook', 'nilai_pengaturan' => 'https://facebook.com', 'kelompok' => 'sosmed'],
            ['kunci_pengaturan' => 'instagram', 'nilai_pengaturan' => 'https://instagram.com', 'kelompok' => 'sosmed'],
            ['kunci_pengaturan' => 'youtube', 'nilai_pengaturan' => 'https://youtube.com', 'kelompok' => 'sosmed'],
        ];

        foreach ($settings as $setting) {
            PengaturanSitus::updateOrCreate(
                ['kunci_pengaturan' => $setting['kunci_pengaturan']],
                $setting
            );
        }

        // 4. Kategori & Contoh Berita
        $katUmum = KategoriBerita::updateOrCreate(
            ['slug' => 'berita-utama'],
            ['nama_kategori' => 'Berita Utama']
        );
        $katKegiatan = KategoriBerita::updateOrCreate(
            ['slug' => 'kegiatan'],
            ['nama_kategori' => 'Agenda & Kegiatan']
        );

        $berita = Berita::withTrashed()->firstOrNew(['slug' => 'selamat-datang-di-portal-resmi']);
        $berita->fill([
            'kategori_id' => $katUmum->id,
            'penulis_id' => $admin->id,
            'judul' => 'Peluncuran Website Resmi dan Portal Informasi Publik',
            'ringkasan' => 'Portal resmi ini hadir sebagai media transparansi dan pusat penyebaran informasi terkini bagi masyarakat luas.',
            'isi_konten' => '<p>Selamat datang di portal informasi resmi. Platform ini dikembangkan untuk memudahkan masyarakat dalam mengakses warta terkini, arsip dokumentasi kegiatan, serta dokumen regulasi resmi.</p><p>Kami berkomitmen untuk terus menyajikan data yang akurat, transparan, dan terpercaya.</p>',
            'gambar_utama' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=800',
            'status_publikasi' => 'published',
            'status_unggulan' => true,
            'tanggal_publikasi' => now(),
            'jumlah_dilihat' => 120,
            'dihapus_pada' => null,
        ])->save();

        // 5. Kategori & Contoh Dokumen Unduhan
        $katDokumen = KategoriUnduhan::updateOrCreate(
            ['slug' => 'regulasi-sk'],
            ['nama_kategori' => 'Regulasi & SK']
        );

        $unduhan = Unduhan::withTrashed()->firstOrNew(['judul_dokumen' => 'Panduan Teknis Operasional 2026']);
        $unduhan->fill([
            'kategori_id' => $katDokumen->id,
            'pengunggah_id' => $admin->id,
            'berkas_path' => 'unduhan/panduan-teknis.pdf',
            'ukuran_berkas' => '1.5 MB',
            'ekstensi_berkas' => 'PDF',
            'jumlah_unduhan' => 45,
            'status_publik' => true,
            'dihapus_pada' => null,
        ])->save();

        // 6. Galeri & Album Dokumentasi
        $katGaleri = KategoriGaleri::updateOrCreate(
            ['slug' => 'kegiatan-resmi'],
            [
                'nama_kategori' => 'Kegiatan Resmi',
                'kode_warna_hex' => '#0049B8',
                'deskripsi' => 'Dokumentasi foto kegiatan dan agenda resmi organisasi.',
            ]
        );

        $album = GaleriAlbum::updateOrCreate(
            ['slug' => 'dokumentasi-rapat-kerja-tahunan'],
            [
                'kategori_id' => $katGaleri->id,
                'judul_album' => 'Dokumentasi Rapat Kerja Tahunan',
                'deskripsi' => 'Dokumentasi pertemuan evaluasi dan perumusan program kerja tahun 2026.',
                'status_tampil' => true,
                'tanggal_kegiatan' => now()->subDays(5),
            ]
        );

        // 7. Modul Iklan: placement key default, pengaturan kelompok 'iklan', contoh nonaktif
        $this->call(IklanSeeder::class);

        // Modul kunjungan: peran pegawai dan unit kerja puncak
        $this->call(KunjunganSeeder::class);

        // 8. Sinkronisasi Menu Default
        Menu::sinkronkanDefault();
    }
}
