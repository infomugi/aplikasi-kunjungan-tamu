<?php

namespace Tests\Feature;

use App\Models\Content\Berita;
use App\Models\Content\KategoriBerita;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Tests\TestCase;

class FeedRssTest extends TestCase
{
    private const NS_DC = 'http://purl.org/dc/elements/1.1/';

    private const NS_MEDIA = 'http://search.yahoo.com/mrss/';

    private Pengguna $penulis;

    private KategoriBerita $kategori;

    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Hindari panggilan jaringan ke MinIO saat accessor gambar dipakai feed.
        config(['filesystems.default' => 'local']);
        Storage::fake('local');

        $peran = Peran::query()->where('slug', 'editor-berita')->firstOrFail();

        $this->penulis = Pengguna::create([
            'peran_id' => $peran->id,
            'nama_lengkap' => 'Penulis Feed '.Str::random(4),
            'email' => 'penulis-feed-'.Str::random(8).'@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);

        $this->kategori = KategoriBerita::create([
            'nama_kategori' => 'Kategori Feed '.Str::random(6),
            'slug' => 'kategori-feed-'.Str::random(8),
        ]);
    }

    private function buatBerita(array $atribut = []): Berita
    {
        $this->nomor++;

        return Berita::create(array_merge([
            'kategori_id' => $this->kategori->id,
            'penulis_id' => $this->penulis->id,
            'judul' => 'Berita Feed '.$this->nomor.' '.Str::random(4),
            'slug' => 'berita-feed-'.$this->nomor.'-'.Str::lower(Str::random(8)),
            'ringkasan' => 'Ringkasan feed '.$this->nomor,
            'isi_konten' => '<p>Isi feed '.$this->nomor.'</p>',
            'gambar_utama' => 'https://cdn.example.test/feed-'.$this->nomor.'.jpg',
            'status_publikasi' => 'published',
            // Artikel uji selalu lebih baru agar pasti masuk 30 item teratas.
            'tanggal_publikasi' => now()->addMinutes(10 + $this->nomor),
            'jumlah_dilihat' => 0,
        ], $atribut));
    }

    /**
     * Isi berkas minimal per ekstensi. Tidak harus gambar sungguhan: feed hanya
     * butuh jumlah byte agar `length` bisa dibandingkan.
     */
    private function isiGambar(string $ekstensi): string
    {
        return match ($ekstensi) {
            'jpg', 'jpeg' => "\xFF\xD8\xFF".str_repeat('J', 120),
            'png' => "\x89PNG\r\n\x1a\n".str_repeat('P', 121),
            'webp' => 'RIFF'.pack('V', 124).'WEBP'.str_repeat('W', 112),
            'gif' => 'GIF89a'.str_repeat('G', 114),
            'svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="8" height="8"></svg>',
            default => 'x',
        };
    }

    private function ambilXml(string $isi): SimpleXMLElement
    {
        $sebelumnya = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $xml = simplexml_load_string($isi);
        $galat = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($sebelumnya);

        $this->assertNotFalse(
            $xml,
            'XML feed tidak well-formed: '.implode(' | ', array_map(fn ($e) => trim($e->message), $galat))
        );

        return $xml;
    }

    private function itemDenganJudul(SimpleXMLElement $xml, string $judul): ?SimpleXMLElement
    {
        foreach ($xml->channel->item as $item) {
            if ((string) $item->title === $judul) {
                return $item;
            }
        }

        return null;
    }

    private function kategoriItem(SimpleXMLElement $item): array
    {
        $daftar = [];
        foreach ($item->category as $kategori) {
            $daftar[] = (string) $kategori;
        }

        return $daftar;
    }

    public function test_feed_200_content_type_dan_cache_control(): void
    {
        $this->buatBerita();

        $response = $this->get('/feed');

        $response->assertOk();
        $this->assertStringContainsString(
            'application/rss+xml',
            (string) $response->headers->get('Content-Type')
        );

        $cache = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('max-age=300', $cache);
        $this->assertStringContainsString('public', $cache);
    }

    public function test_xml_valid_item_maksimal_30_dan_link_absolut(): void
    {
        $this->buatBerita();

        $response = $this->get('/feed')->assertOk();
        $xml = $this->ambilXml($response->getContent());

        $this->assertLessThanOrEqual(30, count($xml->channel->item));
        $this->assertGreaterThan(0, count($xml->channel->item));

        foreach ($xml->channel->item as $item) {
            $this->assertStringStartsWith('http', (string) $item->link);
            $this->assertStringStartsWith('http', (string) $item->guid);
        }

        $this->assertStringStartsWith('http', (string) $xml->channel->link);
    }

    public function test_feed_hanya_memuat_artikel_published(): void
    {
        $terbit = $this->buatBerita(['judul' => 'Feed Terbit '.Str::random(6)]);
        $draf = $this->buatBerita([
            'judul' => 'Feed Draf '.Str::random(6),
            'status_publikasi' => 'draft',
        ]);
        $arsip = $this->buatBerita([
            'judul' => 'Feed Arsip '.Str::random(6),
            'status_publikasi' => 'archived',
        ]);

        $xml = $this->ambilXml($this->get('/feed')->assertOk()->getContent());

        $this->assertNotNull($this->itemDenganJudul($xml, $terbit->judul));
        $this->assertNull($this->itemDenganJudul($xml, $draf->judul));
        $this->assertNull($this->itemDenganJudul($xml, $arsip->judul));
    }

    public function test_enclosure_dan_media_content_hanya_untuk_artikel_bergambar_dengan_mime_benar(): void
    {
        $peta = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
        ];

        $dibuat = [];
        $ukuran = [];
        foreach ($peta as $ekstensi => $mime) {
            $dibuat[$ekstensi] = $this->buatBerita([
                'judul' => 'Gambar '.strtoupper($ekstensi).' '.Str::random(4),
                'gambar_utama' => 'berita/uji-'.$this->nomor.'.'.$ekstensi,
            ]);

            // Berkasnya dibuat nyata: `length` wajib byte sungguhan, bukan 0.
            $isi = $this->isiGambar($ekstensi);
            Storage::disk('local')->put($dibuat[$ekstensi]->gambar_utama, $isi);
            $ukuran[$ekstensi] = strlen($isi);
        }

        $tanpaGambar = $this->buatBerita([
            'judul' => 'Tanpa Gambar '.Str::random(4),
            'gambar_utama' => '',
        ]);

        $xml = $this->ambilXml($this->get('/feed')->assertOk()->getContent());

        foreach ($peta as $ekstensi => $mime) {
            $item = $this->itemDenganJudul($xml, $dibuat[$ekstensi]->judul);
            $this->assertNotNull($item, 'Artikel bergambar '.$ekstensi.' tidak muncul di feed.');

            $this->assertSame(1, count($item->enclosure), 'Enclosure wajib ada untuk artikel bergambar.');
            $this->assertSame($mime, (string) $item->enclosure['type']);
            $this->assertSame((string) $ukuran[$ekstensi], (string) $item->enclosure['length'], 'length enclosure bukan byte sungguhan.');
            $this->assertStringStartsWith('http', (string) $item->enclosure['url']);

            $media = $item->children(self::NS_MEDIA);
            $this->assertSame(1, count($media->content), 'media:content wajib ada untuk artikel bergambar.');

            // Atribut medium/type tidak ber-namespace; baca eksplisit dari namespace kosong.
            $atribut = $media->content->attributes('', true);
            $this->assertSame('image', (string) $atribut['medium']);
            $this->assertSame($mime, (string) $atribut['type']);
        }

        $item = $this->itemDenganJudul($xml, $tanpaGambar->judul);
        $this->assertNotNull($item);
        $this->assertSame(0, count($item->enclosure), 'Artikel tanpa gambar tidak boleh punya enclosure.');
        $this->assertSame(0, count($item->children(self::NS_MEDIA)->content));
    }

    public function test_semua_tag_menjadi_category_termasuk_berspasi(): void
    {
        $item = $this->buatBerita([
            'judul' => 'Tag Kategori '.Str::random(4),
            'tag' => ['Ekonomi Kreatif', 'Jawa Barat', 'Wisata'],
        ]);

        $xml = $this->ambilXml($this->get('/feed')->assertOk()->getContent());
        $node = $this->itemDenganJudul($xml, $item->judul);

        $this->assertNotNull($node);

        $kategori = $this->kategoriItem($node);

        $this->assertContains($this->kategori->nama_kategori, $kategori);
        $this->assertContains('Ekonomi Kreatif', $kategori);
        $this->assertContains('Jawa Barat', $kategori);
        $this->assertContains('Wisata', $kategori);
    }

    public function test_dc_creator_selalu_ada_dan_fallback_saat_penulis_null(): void
    {
        $normal = $this->buatBerita(['judul' => 'Creator Normal '.Str::random(4)]);

        // penulis_id NOT NULL, jadi relasi null dibuat dengan soft-delete penulis.
        $penulisLain = Pengguna::create([
            'peran_id' => $this->penulis->peran_id,
            'nama_lengkap' => 'Penulis Dihapus '.Str::random(4),
            'email' => 'penulis-hapus-'.Str::random(6).'@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);
        $tanpaPenulis = $this->buatBerita([
            'judul' => 'Creator Fallback '.Str::random(4),
            'penulis_id' => $penulisLain->id,
        ]);
        $penulisLain->delete();

        $xml = $this->ambilXml($this->get('/feed')->assertOk()->getContent());

        $nodeNormal = $this->itemDenganJudul($xml, $normal->judul);
        $this->assertNotNull($nodeNormal);
        $creatorNormal = (string) $nodeNormal->children(self::NS_DC)->creator;
        $this->assertSame($this->penulis->nama_lengkap, $creatorNormal);

        $nodeFallback = $this->itemDenganJudul($xml, $tanpaPenulis->judul);
        $this->assertNotNull($nodeFallback);
        $creatorFallback = (string) $nodeFallback->children(self::NS_DC)->creator;
        $this->assertSame('Redaksi Jabar Istimewa', $creatorFallback);
    }

    public function test_escaping_judul_dan_tag_berisi_karakter_khusus(): void
    {
        $judul = 'Berita "Kutip" & <Penting> '.Str::random(4);
        $tag = 'R&D <riset>';

        $item = $this->buatBerita([
            'judul' => $judul,
            'tag' => [$tag],
        ]);

        $response = $this->get('/feed')->assertOk();
        $mentah = $response->getContent();

        $xml = $this->ambilXml($mentah);
        $node = $this->itemDenganJudul($xml, $judul);

        $this->assertNotNull($node, 'Judul dengan karakter khusus harus tetap terbaca setelah di-escape.');
        $this->assertSame($judul, (string) $node->title);
        $this->assertContains($tag, $this->kategoriItem($node));

        $this->assertStringContainsString('&amp;', $mentah);
        $this->assertStringContainsString('&lt;', $mentah);
    }
}