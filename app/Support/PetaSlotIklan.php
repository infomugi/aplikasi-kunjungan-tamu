<?php

namespace App\Support;

use App\Models\Content\IklanSlot;

/**
 * Peta statis posisi placement key iklan di halaman publik.
 *
 * Posisi TIDAK disimpan di database (tabel media_iklan_slot tidak punya kolom
 * posisi/zona/halaman). Peta ini terpisah dari IklanSlot::presetPenempatan()
 * agar baris preset tidak ikut terkirim ke updateOrCreate seeder.
 *
 * Urutan zona mengikuti urutan render nyata di blade masing-masing halaman.
 * Anomali sengaja ditampilkan apa adanya (lihat `catatan` per halaman):
 * - global.sidebar hanya dirender di detail berita;
 * - lapor.top posisinya SESUDAH form laporan;
 * - slot *.in-feed / in-grid / in-list kondisional (maks 2, perlu iklan berisi visual);
 * - global.header & global.footer tidak dirender di /lapor (layout bare).
 */
class PetaSlotIklan
{
    /**
     * @return array<string, array{label:string, deskripsi:string, route:string|null, label_tautan:string, dua_kolom:bool, catatan:array<int,string>, zona:array<int, array<string, mixed>>}>
     */
    public static function halaman(?string $saja = null): array
    {
        $semua = static::semua();

        if ($saja === null) {
            return $semua;
        }

        return array_intersect_key($semua, [$saja => true]);
    }

    /**
     * Daftar placement key yang punya posisi di peta statis.
     *
     * @return array<int, string>
     */
    public static function kunciTerpetakan(): array
    {
        $kunci = [];

        foreach (static::semua() as $halaman) {
            foreach ($halaman['zona'] as $zona) {
                if (!empty($zona['kunci'])) {
                    $kunci[] = $zona['kunci'];
                }
            }
        }

        return $kunci;
    }

    /**
     * Status slot nyata dari database, dindeks per placement key, untuk komponen
     * resources/views/components/ui/peta-slot.blade.php.
     *
     * Nama & kelompok dibaca dari baris asli sehingga slot kustom (di luar preset)
     * ikut terbawa dan bisa ditampung bucket "Tidak terpetakan".
     *
     * @return array<string, array{nama:string,kelompok:string,status:bool}>
     */
    public static function statusSlot(): array
    {
        $hasil = [];

        foreach (IklanSlot::query()->get(['kunci', 'nama', 'kelompok', 'status_aktif']) as $slot) {
            $hasil[(string) $slot->kunci] = [
                'nama' => (string) $slot->nama,
                'kelompok' => (string) $slot->kelompok,
                'status' => (bool) $slot->status_aktif,
            ];
        }

        return $hasil;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected static function semua(): array
    {
        return [
            'global' => [
                'label' => 'Global (lintas halaman)',
                'deskripsi' => 'Slot yang dipasang di layout, bukan di satu halaman tertentu.',
                'route' => null,
                'label_tautan' => '',
                'dua_kolom' => false,
                'catatan' => [
                    'global.header dan global.footer tidak dirender di halaman /lapor karena memakai layout bare.',
                    'global.sidebar hanya tampil di halaman detail berita — lihat diagram "Berita Detail".',
                    'Nama global tidak berarti tampil di semua halaman; cek diagram per halaman di bawah.',
                ],
                'zona' => [
                    ['judul' => 'Header situs (sticky)', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan header', 'tipe' => 'slot', 'kunci' => 'global.header',
                        'catatan' => 'Di bawah header sticky, sebelum konten halaman.',
                    ],
                    ['judul' => 'Konten halaman', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan sidebar global', 'tipe' => 'slot', 'kunci' => 'global.sidebar',
                        'catatan' => 'Hanya detail berita: kolom kanan paling atas, sebelum "Topik Populer".',
                        'penanda' => 'Khusus detail berita',
                    ],
                    ['judul' => 'Footer situs', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan footer', 'tipe' => 'slot', 'kunci' => 'global.footer',
                        'catatan' => 'Di dalam footer, sebelum baris copyright.',
                    ],
                ],
            ],

            'beranda' => [
                'label' => 'Beranda',
                'deskripsi' => 'Halaman depan portal (mode News Page). Kedua blok video full-width dan bertumpuk.',
                'route' => 'beranda',
                'label_tautan' => 'Buka Beranda',
                'dua_kolom' => true,
                'catatan' => [
                    'Urutan yang sama berlaku di mobile: kedua blok video tampil full-width bertumpuk.',
                    'Blok ISTIMEWA+ dan Jabar Shorts bisa disembunyikan dari Pengaturan Situs → Blok Beranda.',
                    'beranda.in-feed kondisional: maksimal 2 unit, hanya tampil bila ada iklan berisi visual.',
                ],
                'zona' => [
                    ['judul' => 'Header situs', 'tipe' => 'konten', 'kolom' => 'utama'],
                    ['judul' => 'Trending', 'tipe' => 'konten', 'kolom' => 'utama'],
                    ['judul' => 'Hero / Headline', 'tipe' => 'konten', 'kolom' => 'utama'],
                    ['judul' => 'Panel Terpopuler', 'tipe' => 'konten', 'kolom' => 'sisi'],
                    [
                        'judul' => 'Iklan hero beranda', 'tipe' => 'slot', 'kunci' => 'beranda.hero', 'kolom' => 'utama',
                        'catatan' => 'Setelah hero/headline + panel Terpopuler, SEBELUM blok ISTIMEWA+.',
                    ],
                    [
                        'judul' => 'Blok Sorotan ISTIMEWA+', 'tipe' => 'blok', 'blok' => 'spotlight', 'kolom' => 'utama',
                        'catatan' => 'Hero video ISTIMEWA+ & Playlist Sorotan.',
                    ],
                    [
                        'judul' => 'Blok Jabar Shorts', 'tipe' => 'blok', 'blok' => 'shorts', 'kolom' => 'utama',
                        'catatan' => 'Carousel video pendek 9:16.',
                    ],
                    ['judul' => 'Feed berita', 'tipe' => 'konten', 'kolom' => 'utama'],
                    [
                        'judul' => 'Iklan selah feed', 'tipe' => 'slot', 'kunci' => 'beranda.in-feed', 'kolom' => 'utama',
                        'catatan' => 'Di dalam feed tiap 6 kartu berita, maksimal 2; kondisional.',
                        'penanda' => 'Kondisional',
                    ],
                ],
            ],

            'berita-index' => [
                'label' => 'Daftar Berita',
                'deskripsi' => 'Halaman indeks /berita (termasuk filter kategori & tag).',
                'route' => 'berita',
                'label_tautan' => 'Buka Daftar Berita',
                'dua_kolom' => true,
                'catatan' => [
                    'berita.index.in-feed kondisional: maksimal 2 unit di dalam daftar.',
                ],
                'zona' => [
                    ['judul' => 'Judul halaman', 'tipe' => 'konten', 'kolom' => 'utama'],
                    [
                        'judul' => 'Iklan atas daftar', 'tipe' => 'slot', 'kunci' => 'berita.index.top', 'kolom' => 'utama',
                        'catatan' => 'Di bawah judul halaman, sebelum daftar berita.',
                    ],
                    ['judul' => 'Daftar berita', 'tipe' => 'konten', 'kolom' => 'utama'],
                    [
                        'judul' => 'Iklan selah list', 'tipe' => 'slot', 'kunci' => 'berita.index.in-feed', 'kolom' => 'utama',
                        'catatan' => 'Di dalam daftar tiap 6 item, maksimal 2; kondisional.',
                        'penanda' => 'Kondisional',
                    ],
                    ['judul' => 'Topik Trending', 'tipe' => 'konten', 'kolom' => 'sisi'],
                    [
                        'judul' => 'Iklan sidebar daftar', 'tipe' => 'slot', 'kunci' => 'berita.index.sidebar', 'kolom' => 'sisi',
                        'catatan' => 'Kolom kanan setelah "Topik Trending".',
                    ],
                ],
            ],

            'berita-detail' => [
                'label' => 'Berita Detail',
                'deskripsi' => 'Halaman artikel /berita/{slug}. Contoh slug tidak disediakan; tautan mengarah ke daftar berita.',
                'route' => 'berita',
                'label_tautan' => 'Buka daftar berita',
                'dua_kolom' => true,
                'catatan' => [
                    'Tautan halaman mengarah ke /berita karena contoh artikel butuh slug; slot di bawah ini tampil di halaman detail artikel.',
                    'berita.detail.in-article mengikuti panjang artikel dan nilai iklan_paragraf_min.',
                    'berita.detail.native tampil di grid "Berita Terkait", setelah kartu ke-2.',
                ],
                'zona' => [
                    ['judul' => 'Judul & meta', 'tipe' => 'konten', 'kolom' => 'utama'],
                    [
                        'judul' => 'Iklan bawah judul', 'tipe' => 'slot', 'kunci' => 'berita.detail.top', 'kolom' => 'utama',
                        'catatan' => 'Di bawah judul/meta, sebelum isi artikel.',
                    ],
                    ['judul' => 'Isi artikel', 'tipe' => 'konten', 'kolom' => 'utama'],
                    [
                        'judul' => 'Iklan dalam artikel', 'tipe' => 'slot', 'kunci' => 'berita.detail.in-article', 'kolom' => 'utama',
                        'catatan' => 'Di dalam body setelah paragraf ke-N (bervariasi sesuai panjang artikel).',
                        'penanda' => 'Posisi dinamis',
                    ],
                    [
                        'judul' => 'Iklan akhir artikel', 'tipe' => 'slot', 'kunci' => 'berita.detail.end', 'kolom' => 'utama',
                        'catatan' => 'Setelah body, sebelum sumber/reaksi/komentar.',
                    ],
                    ['judul' => 'Sumber, reaksi, komentar', 'tipe' => 'konten', 'kolom' => 'utama'],
                    ['judul' => 'Berita terkait', 'tipe' => 'konten', 'kolom' => 'utama'],
                    [
                        'judul' => 'Iklan native terkait', 'tipe' => 'slot', 'kunci' => 'berita.detail.native', 'kolom' => 'utama',
                        'catatan' => 'Grid "Berita Terkait", setelah kartu ke-2.',
                    ],
                    [
                        'judul' => 'Iklan sidebar global', 'tipe' => 'slot', 'kunci' => 'global.sidebar', 'kolom' => 'sisi',
                        'catatan' => 'Kolom kanan paling atas, sebelum "Topik Populer".',
                    ],
                    ['judul' => 'Topik Populer', 'tipe' => 'konten', 'kolom' => 'sisi'],
                    [
                        'judul' => 'Iklan sidebar detail', 'tipe' => 'slot', 'kunci' => 'berita.detail.sidebar', 'kolom' => 'sisi',
                        'catatan' => 'Kolom kanan setelah "Topik Populer".',
                    ],
                ],
            ],

            'galeri' => [
                'label' => 'Galeri',
                'deskripsi' => 'Halaman indeks /galeri.',
                'route' => 'galeri',
                'label_tautan' => 'Buka Galeri',
                'dua_kolom' => false,
                'catatan' => [
                    'galeri.in-grid kondisional: di dalam grid tiap 8 foto, maksimal 2.',
                ],
                'zona' => [
                    ['judul' => 'Judul / album', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan atas grid', 'tipe' => 'slot', 'kunci' => 'galeri.top',
                        'catatan' => 'Atas grid foto, setelah judul/album.',
                    ],
                    ['judul' => 'Grid foto', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan selah grid', 'tipe' => 'slot', 'kunci' => 'galeri.in-grid',
                        'catatan' => 'Di dalam grid tiap 8 foto, maksimal 2; kondisional.',
                        'penanda' => 'Kondisional',
                    ],
                ],
            ],

            'unduhan' => [
                'label' => 'Unduhan',
                'deskripsi' => 'Halaman indeks /unduhan.',
                'route' => 'unduhan',
                'label_tautan' => 'Buka Unduhan',
                'dua_kolom' => false,
                'catatan' => [
                    'unduhan.in-list kondisional: di dalam daftar tiap 6 item, maksimal 2.',
                ],
                'zona' => [
                    ['judul' => 'Judul halaman', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan atas daftar', 'tipe' => 'slot', 'kunci' => 'unduhan.top',
                        'catatan' => 'Atas daftar berkas.',
                    ],
                    ['judul' => 'Daftar berkas', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan selah daftar', 'tipe' => 'slot', 'kunci' => 'unduhan.in-list',
                        'catatan' => 'Di dalam daftar tiap 6 item, maksimal 2; kondisional.',
                        'penanda' => 'Kondisional',
                    ],
                ],
            ],

            'kontak' => [
                'label' => 'Kontak',
                'deskripsi' => 'Halaman /kontak.',
                'route' => 'kontak',
                'label_tautan' => 'Buka Kontak',
                'dua_kolom' => false,
                'catatan' => [],
                'zona' => [
                    ['judul' => 'Hero kontak', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan bawah hero', 'tipe' => 'slot', 'kunci' => 'kontak.top',
                        'catatan' => 'Di bawah hero, sebelum "Saluran Informasi Terpadu".',
                    ],
                    ['judul' => 'Saluran Informasi Terpadu', 'tipe' => 'konten'],
                ],
            ],

            'lapor' => [
                'label' => 'Lapor Jabar',
                'deskripsi' => 'Halaman /lapor (layout bare tanpa header/footer global).',
                'route' => 'lapor',
                'label_tautan' => 'Buka Lapor',
                'dua_kolom' => false,
                'catatan' => [
                    'lapor.top tampil SETELAH form laporan. Nama preset "Atas Form" menyesatkan.',
                    'global.header dan global.footer tidak dirender di halaman ini.',
                ],
                'zona' => [
                    ['judul' => 'Form laporan', 'tipe' => 'konten'],
                    [
                        'judul' => 'Iklan setelah form', 'tipe' => 'slot', 'kunci' => 'lapor.top',
                        'catatan' => 'Sesudah form laporan (posisi nyata, bukan di atas form).',
                        'penanda' => 'Di bawah form',
                    ],
                ],
            ],
        ];
    }
}