<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaForm;
use App\Models\Content\Berita;
use App\Models\Content\BeritaGaleri;
use App\Models\Content\KategoriBerita;
use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class GaleriArtikelBugTest extends TestCase
{
    private Pengguna $penulis;

    private KategoriBerita $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.default' => 'local']);

        $peran = Peran::query()->where('slug', 'editor-berita')->firstOrFail();

        $this->penulis = Pengguna::create([
            'peran_id' => $peran->id,
            'nama_lengkap' => 'Penulis Galeri '.Str::random(4),
            'email' => 'penulis-galeri-'.Str::random(8).'@example.test',
            'kata_sandi' => bcrypt('password'),
            'status_aktif' => true,
        ]);

        $this->kategori = KategoriBerita::create([
            'nama_kategori' => 'Kategori Galeri '.Str::random(6),
            'slug' => 'kategori-galeri-'.Str::random(8),
        ]);
    }

    private function buatArtikel(array $atribut = []): Berita
    {
        $slug = 'artikel-galeri-'.Str::lower(Str::random(10));

        return Berita::create(array_merge([
            'kategori_id' => $this->kategori->id,
            'penulis_id' => $this->penulis->id,
            'judul' => 'Artikel Uji Galeri '.Str::random(4),
            'slug' => $slug,
            'ringkasan' => 'Ringkasan artikel uji galeri.',
            'isi_konten' => '<p>Paragraf pertama artikel uji.</p><p>Paragraf kedua artikel uji.</p>',
            'gambar_utama' => 'https://cdn.example.test/galeri-utama.jpg',
            'status_publikasi' => 'published',
            'tanggal_publikasi' => now(),
            'jumlah_dilihat' => 0,
            'mode_galeri' => 'slide',
        ], $atribut));
    }

    private function tambahGaleri(Berita $berita, array $items): void
    {
        foreach ($items as $urutan => [$path, $keterangan]) {
            BeritaGaleri::create([
                'berita_id' => $berita->id,
                'path' => $path,
                'keterangan' => $keterangan,
                'urutan' => $urutan,
            ]);
        }
    }

    public function test_mode_satu_halaman_tidak_menyisipkan_figure_ke_callout_baca_juga(): void
    {
        $isiAsli = '<p>Paragraf pertama artikel uji.</p><p>Paragraf kedua artikel uji.</p><p>Paragraf ketiga artikel uji.</p>';

        $artikel = $this->buatArtikel([
            'isi_konten' => $isiAsli,
            'mode_galeri' => 'satu_halaman',
        ]);

        // Artikel terkait untuk memicu callout "Baca Juga".
        $terkait = $this->buatArtikel([
            'judul' => 'Artikel Terkait Callout',
            'tanggal_publikasi' => now()->addMinute(),
        ]);

        $this->tambahGaleri($artikel, [
            ['https://cdn.example.test/galeri-1.jpg', 'Caption satu'],
            ['https://cdn.example.test/galeri-2.jpg', 'Caption dua'],
            ['https://cdn.example.test/galeri-3.jpg', 'Caption <b>tiga</b>'],
        ]);

        $response = $this->get(route('berita.detail', $artikel->slug));
        $response->assertOk();

        $html = $response->getContent();

        $sebelumnya = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelumnya);

        $xpath = new \DOMXPath($dom);

        $figure = $xpath->query('//figure[@data-galeri-inline]');
        $this->assertSame(3, $figure->length, 'Mode 1 halaman harus menampilkan 3 figure inline.');

        $callout = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " border-l-4 ") and contains(concat(" ", normalize-space(@class), " "), " border-gold ")]');
        $this->assertSame(1, $callout->length, 'Callout Baca Juga harus ada tepat satu.');
        $calloutNode = $callout->item(0);

        $figureDalamCallout = $xpath->query('.//figure[@data-galeri-inline]', $calloutNode);
        $this->assertSame(0, $figureDalamCallout->length, 'Figure galeri tidak boleh masuk ke dalam callout Baca Juga.');

        $this->assertSame(2, $xpath->query('./p', $calloutNode)->length, 'Callout Baca Juga harus tetap utuh (2 paragraf).');
        $this->assertSame(1, $xpath->query('.//a[contains(@class,"baca-juga-link")]', $calloutNode)->length);
        $this->assertStringContainsString($terkait->judul, $calloutNode->textContent);
        $this->assertStringContainsString('Baca Juga', $calloutNode->textContent);

        $captions = [];
        foreach ($xpath->query('//figure[@data-galeri-inline]//figcaption') as $figcaption) {
            $captions[] = trim($figcaption->textContent);
        }
        $this->assertSame(['Caption satu', 'Caption dua', 'Caption <b>tiga</b>'], $captions);

        // Caption harus di-escape, bukan dirender sebagai HTML.
        $this->assertStringContainsString('Caption &lt;b&gt;tiga&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('Caption <b>tiga</b>', $html);

        // Naskah asli di DB tidak berubah oleh penyisipan figure.
        $this->assertSame($isiAsli, $artikel->fresh()->isi_konten);
    }

    public function test_reorder_galeri_menjaga_caption_pada_path_yang_sama_dan_menyimpan_ke_path_benar(): void
    {
        $artikel = $this->buatArtikel();

        $pathA = 'https://cdn.example.test/foto-a.jpg';
        $pathB = 'https://cdn.example.test/foto-b.jpg';
        $pathC = 'https://cdn.example.test/foto-c.jpg';

        $this->tambahGaleri($artikel, [
            [$pathA, 'Caption A'],
            [$pathB, 'Caption B'],
            [$pathC, 'Caption C'],
        ]);

        $komponen = Livewire::test(BeritaForm::class, ['id' => $artikel->id])
            ->assertSet('galeri.0.path', $pathA)
            ->assertSet('galeri.1.path', $pathB)
            ->assertSet('galeri.2.path', $pathC)
            ->assertSet('galeri.0.keterangan', 'Caption A')
            ->call('turunkanGaleri', 0)
            ->assertSet('galeriVersi', 1)
            ->assertSet('galeri.0.path', $pathB)
            ->assertSet('galeri.0.keterangan', 'Caption B')
            ->assertSet('galeri.1.path', $pathA)
            ->assertSet('galeri.1.keterangan', 'Caption A')
            ->assertSet('galeri.2.path', $pathC)
            ->assertSet('galeri.2.keterangan', 'Caption C')
            ->call('naikkanGaleri', 2)
            ->assertSet('galeriVersi', 2)
            ->assertSet('galeri.0.path', $pathB)
            ->assertSet('galeri.0.keterangan', 'Caption B')
            ->assertSet('galeri.1.path', $pathC)
            ->assertSet('galeri.1.keterangan', 'Caption C')
            ->assertSet('galeri.2.path', $pathA)
            ->assertSet('galeri.2.keterangan', 'Caption A')
            ->call('turunkanGaleri', 0)
            ->assertSet('galeriVersi', 3)
            ->assertSet('galeri.0.path', $pathC)
            ->assertSet('galeri.0.keterangan', 'Caption C')
            ->assertSet('galeri.1.path', $pathB)
            ->assertSet('galeri.1.keterangan', 'Caption B')
            ->assertSet('galeri.2.path', $pathA)
            ->assertSet('galeri.2.keterangan', 'Caption A');

        // Ubah caption kartu hasil pindah (foto B di urutan ke-2) lalu simpan.
        $komponen->set('galeri.1.keterangan', 'Caption baru untuk B');
        $komponen->call('simpan');

        $rows = BeritaGaleri::where('berita_id', $artikel->id)->orderBy('urutan')->get();
        $this->assertCount(3, $rows);

        $this->assertSame(
            [
                [$pathC, 'Caption C'],
                [$pathB, 'Caption baru untuk B'],
                [$pathA, 'Caption A'],
            ],
            $rows->map(fn (BeritaGaleri $row) => [$row->path, $row->keterangan])->all()
        );
    }
}