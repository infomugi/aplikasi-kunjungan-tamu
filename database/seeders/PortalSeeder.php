<?php

namespace Database\Seeders;

use App\Models\Content\Berita;
use App\Models\Content\KategoriBerita;
use App\Models\Content\PortalVideo;
use App\Models\Content\PortalWilayah;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use App\Models\Core\PengaturanSitus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PortalSeeder extends Seeder
{
    private function data(string $nama): array
    {
        $path = database_path('seeders/data/' . $nama . '.json');

        return json_decode(file_get_contents($path), true) ?? [];
    }

    public function run(): void
    {
        $peran = Peran::updateOrCreate(
            ['slug' => 'editor-berita'],
            [
                'nama_peran' => 'Editor Konten',
                'deskripsi' => 'Pengelola publikasi warta, artikel liputan, & album dokumentasi galeri',
                'hak_akses' => ['berita', 'galeri', 'unduhan'],
            ]
        );

        $articles = $this->data('articles');
        $spotlight = $this->data('spotlight');
        $shorts = $this->data('shorts');
        $regions = $this->data('regions');

        // 1. Kategori unik dari artikel
        $kategoriMap = [];
        foreach (collect($articles)->pluck('category')->unique() as $namaKategori) {
            $kategori = KategoriBerita::updateOrCreate(
                ['slug' => Str::slug($namaKategori)],
                ['nama_kategori' => $namaKategori]
            );
            $kategoriMap[$namaKategori] = $kategori;
        }

        // 2. Penulis unik
        $penulisMap = [];
        foreach (collect($articles)->pluck('author')->unique() as $namaPenulis) {
            $email = Str::slug($namaPenulis) . '@jabaristimewa.id';
            $penulis = Pengguna::updateOrCreate(
                ['email' => $email],
                [
                    'peran_id' => $peran->id,
                    'nama_lengkap' => $namaPenulis,
                    'kata_sandi' => 'password',
                    'status_aktif' => true,
                ]
            );
            $penulisMap[$namaPenulis] = $penulis;
        }

        // 3. Artikel portal
        foreach ($articles as $index => $artikel) {
            $kategori = $kategoriMap[$artikel['category']] ?? reset($kategoriMap);
            $penulis = $penulisMap[$artikel['author']] ?? reset($penulisMap);

            $berita = Berita::withTrashed()->firstOrNew(['slug' => Str::slug($artikel['title'])]);
            $berita->fill([
                'kategori_id' => $kategori->id,
                'penulis_id' => $penulis->id,
                'judul' => $artikel['title'],
                'ringkasan' => $artikel['excerpt'],
                'isi_konten' => collect($artikel['body'])->map(fn ($p) => '<p>' . $p . '</p>')->implode(''),
                'kutipan' => $artikel['pullQuote'] ?? null,
                'tag' => $artikel['tags'] ?? [],
                'gambar_utama' => $artikel['image'],
                'keterangan_gambar' => $artikel['caption'] ?? null,
                'wilayah' => $artikel['region'] ?? null,
                'jumlah_dilihat' => $this->parseViews($artikel['views'] ?? '0'),
                'status_unggulan' => (bool) ($artikel['editorPick'] ?? false),
                'status_headline' => (bool) ($artikel['heroFeatured'] ?? false),
                'status_pilihan_editor' => (bool) ($artikel['editorPick'] ?? false),
                'status_publikasi' => 'published',
                'tanggal_publikasi' => $this->parseTime($artikel['time'] ?? '', $index),
                'dihapus_pada' => null,
            ]);
            $berita->save();
        }

        // 4. Video spotlight & shorts
        foreach ($spotlight as $index => $video) {
            PortalVideo::updateOrCreate(
                ['tipe' => 'spotlight', 'judul' => $video['title']],
                [
                    'tag' => $video['tag'] ?? null,
                    'deskripsi' => $video['desc'] ?? null,
                    'thumbnail' => $video['thumb'],
                    'durasi' => $video['duration'] ?? '00:00',
                    'jumlah_tayangan' => $video['views'] ?? '0 tayangan',
                    'urutan' => $index,
                    'status_aktif' => true,
                ]
            );
        }

        foreach ($shorts as $index => $video) {
            PortalVideo::updateOrCreate(
                ['tipe' => 'short', 'judul' => $video['title']],
                [
                    'tag' => 'Jabar Shorts',
                    'deskripsi' => $video['desc'] ?? null,
                    'thumbnail' => $video['thumb'],
                    'durasi' => $video['duration'] ?? '00:00',
                    'jumlah_tayangan' => $video['views'] ?? '0 tayangan',
                    'jumlah_suka' => (int) ($video['likes'] ?? 0),
                    'urutan' => $index,
                    'status_aktif' => true,
                ]
            );
        }

        // 5. Wilayah Jabar
        foreach ($regions as $index => $region) {
            PortalWilayah::updateOrCreate(
                ['nama' => $region['name']],
                [
                    'cakupan' => $region['cities'] ?? null,
                    'urutan' => $index,
                    'status_aktif' => true,
                ]
            );
        }

        // 6. Identitas portal
        foreach ([
            ['nama_situs', 'Jabar Istimewa', 'umum'],
            ['tagline_situs', 'Portal Berita Terkini, Akurat & Berkarakter Jawa Barat', 'umum'],
            ['deskripsi_situs', 'Portal berita terdepan, akurat, dan berkarakter untuk masyarakat Jawa Barat. Dari Bandung Raya hingga Cirebon dan Pangandaran.', 'umum'],
            ['email_kontak', 'redaksi@jabaristimewa.id', 'kontak'],
            ['nomor_telepon', '(022) 423-8899', 'kontak'],
            ['alamat_kantor', 'Graha Pasundan Media Lt. 5, Jl. Asia Afrika No. 88, Kota Bandung, Jawa Barat 40261', 'kontak'],
            ['instagram', 'https://instagram.com/jabaristimewa.id', 'sosmed'],
            ['youtube', 'https://youtube.com/@jabaristimewatv', 'sosmed'],
        ] as [$kunci, $nilai, $kelompok]) {
            PengaturanSitus::updateOrCreate(
                ['kunci_pengaturan' => $kunci],
                ['nilai_pengaturan' => $nilai, 'kelompok' => $kelompok]
            );
        }

        $this->call(WilayahAdministratifSeeder::class);
    }

    private function parseViews(string $views): int
    {
        $views = str_replace(['.', ','], ['', '.'], strtolower($views));

        if (str_contains($views, 'rb')) {
            return (int) round((float) str_replace('rb', '', $views) * 1000);
        }

        if (str_contains($views, 'jt')) {
            return (int) round((float) str_replace('jt', '', $views) * 1000000);
        }

        return (int) $views;
    }

    private function parseTime(string $label, int $index): Carbon
    {
        if (preg_match('/(\d+)\s*menit/i', $label, $m)) {
            return now()->subMinutes((int) $m[1]);
        }

        if (preg_match('/(\d+)\s*jam/i', $label, $m)) {
            return now()->subHours((int) $m[1]);
        }

        if (preg_match('/(\d+)\s*hari/i', $label, $m)) {
            return now()->subDays((int) $m[1]);
        }

        return now()->subMinutes(($index + 1) * 17);
    }
}
