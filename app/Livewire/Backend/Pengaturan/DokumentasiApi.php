<?php

namespace App\Livewire\Backend\Pengaturan;

use App\Models\Content\Berita;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('API Explorer - CMS Starterkit')]
class DokumentasiApi extends Component
{
    public function render()
    {
        $apiBase = rtrim(url('/api/v1'), '/');
        $feedUrl = route('feed');

        $contohSlug = Berita::query()
            ->terbit()
            ->latest('tanggal_publikasi')
            ->value('slug') ?: 'contoh-slug-berita';

        return view('livewire.backend.pengaturan.dokumentasi-api', [
            'config' => [
                'baseUrl' => $apiBase,
                'feedUrl' => $feedUrl,
                'contohSlug' => $contohSlug,
                'endpoints' => $this->endpoints($apiBase, $feedUrl),
            ],
            'apiBase' => $apiBase,
            'feedUrl' => $feedUrl,
            'contohError422' => $this->templateError422(),
            'contohError404' => $this->templateError404(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function endpoints(string $apiBase, string $feedUrl): array
    {
        return [
            [
                'id' => 'daftar',
                'group' => 'Berita',
                'name' => 'Daftar berita',
                'method' => 'GET',
                'path' => '/berita',
                'url' => $apiBase . '/berita',
                'accept' => 'application/json',
                'description' => 'Ambil daftar berita terbit dengan filter kategori, wilayah, tag, pencarian, dan pengurutan. Respons memakai pagination Laravel.',
                'params' => [
                    [
                        'key' => 'page',
                        'type' => 'number',
                        'default' => '1',
                        'placeholder' => '1',
                        'description' => 'Halaman data. Default 1.',
                    ],
                    [
                        'key' => 'per_page',
                        'type' => 'number',
                        'default' => '10',
                        'placeholder' => '10',
                        'description' => 'Item per halaman. Default 10, maksimal 50.',
                    ],
                    [
                        'key' => 'kategori',
                        'type' => 'text',
                        'default' => '',
                        'placeholder' => 'pemerintahan',
                        'description' => 'Slug kategori yang dicocokkan persis.',
                    ],
                    [
                        'key' => 'wilayah',
                        'type' => 'text',
                        'default' => '',
                        'placeholder' => 'Kota Bandung',
                        'description' => 'Nama wilayah yang dicocokkan persis.',
                    ],
                    [
                        'key' => 'tag',
                        'type' => 'text',
                        'default' => '',
                        'placeholder' => 'digital',
                        'description' => 'Satu tag pada array tag berita.',
                    ],
                    [
                        'key' => 'cari',
                        'type' => 'text',
                        'default' => '',
                        'placeholder' => 'layanan digital',
                        'description' => 'Cari di judul, ringkasan, wilayah, tag, dan kategori.',
                    ],
                    [
                        'key' => 'urut',
                        'type' => 'select',
                        'default' => 'terbaru',
                        'options' => ['terbaru', 'populer'],
                        'description' => 'Urutan hasil: terbaru atau populer.',
                    ],
                ],
                'slug' => null,
                'statuses' => [
                    ['code' => 200, 'label' => 'OK'],
                    ['code' => 422, 'label' => 'Parameter tidak valid'],
                    ['code' => 429, 'label' => 'Terlalu banyak permintaan'],
                ],
                'fields' => [
                    'sukses',
                    'pesan',
                    'data.current_page',
                    'data.per_page',
                    'data.total',
                    'data.data[]',
                    'data.data[].id',
                    'data.data[].judul',
                    'data.data[].slug',
                    'data.data[].ringkasan',
                    'data.data[].gambar_url',
                    'data.data[].kategori',
                    'data.data[].penulis',
                    'data.data[].wilayah',
                    'data.data[].tag[]',
                    'data.data[].tanggal_publikasi',
                    'data.data[].url',
                    'data.data[].jumlah_dilihat',
                ],
                'notes' => [
                    'Hanya berita berstatus terbit yang dikembalikan.',
                    'Filter kategori, wilayah, dan tag dicocokkan persis.',
                    'per_page di atas 50 menghasilkan 422.',
                    'Kontrak gambar_url: aset pada penyimpanan privat dilayani sebagai URL stream same-origin https://{basis}/gambar/berita/{slug}?v={stempel} (tanpa tanda tangan S3, tidak ada masa kedaluwarsa), URL eksternal (http/https) dikembalikan utuh apa adanya, dan artikel tanpa gambar mengembalikan Berita::GAMBAR_BAWAAN.',
                ],
            ],
            [
                'id' => 'detail',
                'group' => 'Berita',
                'name' => 'Detail berita',
                'method' => 'GET',
                'path' => '/berita/{slug}',
                'url' => $apiBase . '/berita/{slug}',
                'accept' => 'application/json',
                'description' => 'Ambil satu berita terbit berdasarkan slug, termasuk isi konten lengkap dan metadata sumber.',
                'params' => [],
                'slug' => [
                    'placeholder' => 'contoh-slug-berita',
                    'description' => 'Slug artikel. Nilai awal diambil dari artikel terbaru yang sudah terbit.',
                ],
                'statuses' => [
                    ['code' => 200, 'label' => 'OK'],
                    ['code' => 404, 'label' => 'Berita tidak ditemukan'],
                ],
                'fields' => [
                    'sukses',
                    'pesan',
                    'data.id',
                    'data.judul',
                    'data.slug',
                    'data.ringkasan',
                    'data.gambar_url',
                    'data.kategori',
                    'data.penulis',
                    'data.wilayah',
                    'data.tag[]',
                    'data.tanggal_publikasi',
                    'data.url',
                    'data.jumlah_dilihat',
                    'data.isi_konten',
                    'data.isi_konten_html',
                    'data.kutipan',
                    'data.estimasi_menit_baca',
                    'data.sumber_media',
                    'data.url_sumber',
                    'data.diperbarui_pada',
                ],
                'notes' => [
                    'Slug diambil dari field slug pada respons daftar berita.',
                    'Slug yang tidak ditemukan atau belum terbit menghasilkan 404.',
                    'isi_konten_html membungkus konten untuk ditampilkan di web.',
                    'Kontrak gambar_url: aset pada penyimpanan privat dilayani sebagai URL stream same-origin https://{basis}/gambar/berita/{slug}?v={stempel} (tanpa tanda tangan S3, tidak ada masa kedaluwarsa), URL eksternal (http/https) dikembalikan utuh apa adanya, dan artikel tanpa gambar mengembalikan Berita::GAMBAR_BAWAAN.',
                ],
            ],
            [
                'id' => 'feed',
                'group' => 'Sindikasi',
                'name' => 'Feed RSS',
                'method' => 'GET',
                'path' => '/feed',
                'url' => $feedUrl,
                'accept' => 'application/rss+xml',
                'description' => 'Feed RSS 2.0 berisi maksimal 30 artikel terbaru yang sudah terbit. Cocok untuk agregator berita dan pembaca feed.',
                'params' => [],
                'slug' => null,
                'statuses' => [
                    ['code' => 200, 'label' => 'OK'],
                ],
                'fields' => [
                    'channel.title',
                    'channel.link',
                    'channel.description',
                    'channel.lastBuildDate',
                    'channel.item[]',
                    'item.title',
                    'item.link',
                    'item.guid',
                    'item.pubDate',
                    'item.enclosure',
                    'item.category[]',
                    'item.dc:creator',
                    'item.description',
                ],
                'notes' => [
                    'Maksimal 30 artikel terbaru, diurutkan dari tanggal publikasi.',
                    'Respons memakai header cache 5 menit (max-age=300).',
                    'Gambar tersedia sebagai enclosure dan media:content jika ada.',
                ],
            ],
        ];
    }

    private function templateError422(): string
    {
        return <<<'JSON'
{
    "sukses": false,
    "pesan": "Parameter tidak valid",
    "errors": {
        "per_page": [
            "Parameter per_page maksimal 50."
        ]
    }
}
JSON;
    }

    private function templateError404(): string
    {
        return <<<'JSON'
{
    "sukses": false,
    "pesan": "Berita tidak ditemukan"
}
JSON;
    }
}