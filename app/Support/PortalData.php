<?php

namespace App\Support;

use App\Models\Content\Berita;
use App\Models\Content\PortalVideo;
use App\Models\Content\PortalWilayah;
use App\Models\Core\PengaturanSitus;
use Illuminate\Support\Facades\Cache;

class PortalData
{
    private const KUNCI_TAG = 'portal:tag-terpopuler';

    public static function layout(): array
    {
        return [
            'settings' => self::settings(),
            'nav' => config('portal.nav_categories', []),
            'trending' => self::trending(),
            'regions' => self::regions(),
            'weather' => config('portal.weather', []),
            'breaking' => self::breaking(),
            'articles' => self::articlesJson(),
            'spotlight' => self::videoJson('spotlight', 5),
            'shorts' => self::videoJson('short', 10),
            'berandaUrl' => route('beranda'),
            'beritaUrl' => route('berita'),
        ];
    }

    /**
     * Nama tag yang benar-benar dipakai artikel terbit, urut paling sering dipakai.
     *
     * @return array<int, string>
     */
    public static function tagDipakai(): array
    {
        return Cache::remember(
            self::KUNCI_TAG,
            now()->addMinutes(15),
            fn () => self::hitungTag()
        );
    }

    /**
     * Panggil setiap kali artikel terbit atau tag berubah supaya chip topik dan
     * sitemap langsung memakai daftar terbaru.
     */
    public static function lupaTag(): void
    {
        Cache::forget(self::KUNCI_TAG);
    }

    /**
     * Chip topik harus bisa diklik ke /berita/tag/{slug}, jadi sumbernya nama tag
     * asli di artikel terbit. Config hanya cadangan saat database masih kosong.
     *
     * @return array<int, string>
     */
    public static function trending(int $batas = 10): array
    {
        $terpakai = self::tagDipakai();

        if ($terpakai === []) {
            return array_slice(config('portal.trending', []), 0, $batas);
        }

        return array_slice($terpakai, 0, $batas);
    }

    /**
     * @return array<int, string>
     */
    private static function hitungTag(): array
    {
        $hitung = [];

        foreach (Berita::query()->terbit()->whereNotNull('tag')->pluck('tag') as $tag) {
            foreach ((array) $tag as $nama) {
                $nama = trim((string) $nama);

                if ($nama !== '') {
                    $hitung[$nama] = ($hitung[$nama] ?? 0) + 1;
                }
            }
        }

        // sortByDesc stabil di PHP 8, jadi urutan nama (sortKeys) tetap jadi tie-break.
        return collect($hitung)
            ->sortKeys()
            ->sortByDesc(fn (int $jumlah) => $jumlah)
            ->keys()
            ->all();
    }

    public static function settings(): array
    {
        return [
            'nama_situs' => PengaturanSitus::ambil('nama_situs', 'Jabar Istimewa'),
            'tagline' => PengaturanSitus::ambil('tagline_situs', 'Portal Berita Jawa Barat'),
            'email' => PengaturanSitus::ambil('email_kontak', 'redaksi@jabaristimewa.id'),
            'telepon' => PengaturanSitus::ambil('nomor_telepon', '(022) 423-8899'),
            'alamat' => PengaturanSitus::ambil('alamat_kantor', 'Graha Pasundan Media Lt. 5, Jl. Asia Afrika No. 88, Kota Bandung, Jawa Barat 40261'),
            'instagram' => PengaturanSitus::ambil('instagram'),
            'facebook' => PengaturanSitus::ambil('facebook'),
            'youtube' => PengaturanSitus::ambil('youtube'),
        ];
    }

    public static function breaking(int $limit = 6): array
    {
        return Berita::query()
            ->terbit()
            ->with('kategori')
            ->latest('tanggal_publikasi')
            ->take($limit)
            ->get()
            ->map(fn (Berita $berita) => [
                'judul' => $berita->judul,
                'url' => route('berita.detail', $berita->slug),
            ])
            ->all();
    }

    public static function regions(): array
    {
        $wilayah = PortalWilayah::aktif()->get();

        if ($wilayah->isNotEmpty()) {
            return $wilayah->map(fn (PortalWilayah $item) => [
                'nama' => $item->nama,
                'cakupan' => $item->cakupan,
            ])->all();
        }

        return config('portal.regions', []);
    }

    public static function articlesJson(int $limit = 40): array
    {
        return Berita::query()
            ->terbit()
            ->with('kategori')
            ->latest('tanggal_publikasi')
            ->take($limit)
            ->get()
            ->map(fn (Berita $berita) => self::articlePayload($berita))
            ->all();
    }

    public static function articlePayload(Berita $berita): array
    {
        return [
            'id' => $berita->id,
            'slug' => $berita->slug,
            'url' => route('berita.detail', $berita->slug),
            'title' => $berita->judul,
            'category' => $berita->kategori?->nama_kategori ?? 'JABAR NEWS',
            'region' => $berita->wilayah ?: 'Jawa Barat',
            'image' => $berita->gambar_url,
            'time' => $berita->waktu_label,
            'readTime' => $berita->estimasi_menit_baca . ' mnt baca',
            'views' => $berita->jumlah_dilihat_label,
            'excerpt' => $berita->ringkasan,
            'tags' => $berita->tag_list,
            'author' => $berita->penulis->nama_lengkap ?? 'Redaksi Jabar Istimewa',
        ];
    }

    public static function videoJson(string $tipe, int $batas = 0): array
    {
        $query = PortalVideo::query()
            ->aktif()
            ->tipe($tipe)
            ->orderBy('urutan');

        if ($batas > 0) {
            $query->take($batas);
        }

        return $query
            ->get()
            ->map(fn (PortalVideo $video) => [
                'id' => $video->id,
                'tag' => $video->tag,
                'title' => $video->judul,
                'desc' => $video->deskripsi,
                'thumb' => $video->thumbnail,
                'duration' => $video->durasi,
                'views' => $video->jumlah_tayangan,
                'likes' => (int) $video->jumlah_suka,
                'platform' => $video->platform,
                'videoId' => $video->video_id,
                'url' => $video->url,
            ])
            ->all();
    }
}
