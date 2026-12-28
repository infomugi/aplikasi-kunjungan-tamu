<?php

namespace Tests\Feature;

use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\KategoriBerita;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\Berita\KontenBeritaService;
use App\Services\Berita\PromosiSinkronBerita;
use App\Services\Berita\PublikasiBerita;
use App\Services\Berita\SinkronkanBeritaSumber;
use App\Services\BeritaGeneratorService;
use App\Services\WhatsappBroadcastService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * PRD §23 CACAT A/B — konsistensi status artikel hasil integrasi dengan item
 * penampungannya, penjaga jalur terjadwal, pembersihan boilerplate markdown,
 * dan bukti beban permintaan AI.
 */
class BeritaKonsistensiStatusTest extends TestCase
{
    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function sumber(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Konsistensi Uji',
            'jenis' => BeritaSumber::JENIS_JSON,
            'endpoint' => 'https://example.com/api/articles',
            'metode' => 'GET',
            'auth_tipe' => BeritaSumber::AUTH_NONE,
            'mapping' => [
                'judul' => 'title',
                'slug' => 'id',
                'isi' => 'content',
                'ringkasan' => 'excerpt',
                'tanggal' => 'published_at',
                'gambar' => 'thumbnail',
                'url' => 'url',
                'sumber_id' => 'id',
            ],
            'kategori_id' => KategoriBerita::query()->firstOrFail()->id,
            'penulis_id' => $this->admin()->id,
            'batas_per_run' => 10,
            'maks_halaman' => 1,
            'aktif' => true,
            'sinkron_otomatis' => false,
            'auto_publish' => BeritaSumber::PUBLISH_TIDAK,
            'gaya_bahasa' => 'jurnalistik',
        ], $tambahan));
    }

    /**
     * Item penampungan yang sudah dipromosikan menjadi artikel draft.
     *
     * @return array{0:BeritaSinkronItem,1:Berita}
     */
    private function itemTerpromosi(BeritaSumber $sumber, string $statusItem = BeritaSinkronItem::STATUS_DRAFT): array
    {
        $kode = strtolower(Str::random(8));

        $item = BeritaSinkronItem::create([
            'berita_sumber_id' => $sumber->id,
            'kunci_sumber' => hash('sha256', 'konsistensi-'.$kode),
            'judul_asli' => 'Judul Asli Artikel '.$kode,
            'isi_asli' => '<p>'.str_repeat('Isi artikel penampungan yang sudah dipromosikan. ', 4).'</p>',
            'ringkasan' => 'Ringkasan artikel.',
            'status' => $statusItem,
            'status_rewrite' => BeritaSinkronItem::REWRITE_DILEWATI,
            'url_sumber' => 'https://example.com/artikel/'.$kode,
            'tanggal_sumber' => now()->subDay(),
            'kategori_id' => $sumber->kategori_id,
            'sumber_nama' => $sumber->nama,
            'dipromosikan_pada' => now()->subMinutes(2),
        ]);

        $berita = Berita::create([
            'id' => (string) Str::uuid(),
            'kategori_id' => $sumber->kategori_id,
            'penulis_id' => $sumber->penulis_id,
            'judul' => 'Judul Asli Artikel '.$kode,
            'slug' => 'judul-asli-artikel-'.$kode,
            'ringkasan' => 'Ringkasan artikel.',
            'isi_konten' => '<p>'.str_repeat('Isi artikel penampungan yang sudah dipromosikan. ', 4).'</p>',
            'gambar_utama' => 'https://example.com/gambar-'.$kode.'.jpg',
            'status_publikasi' => 'draft',
            'tanggal_publikasi' => now()->subDay(),
            'berita_sumber_id' => $sumber->id,
        ]);

        $item->forceFill(['media_berita_id' => $berita->id])->save();

        return [$item->refresh(), $berita->refresh()];
    }

    private function tanpaBroadcast(): void
    {
        $this->mock(WhatsappBroadcastService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('kirimOtomatis')->zeroOrMoreTimes();
        });
    }

    public function test_publikasi_manual_menyelaraskan_item_penampungan(): void
    {
        $this->tanpaBroadcast();

        [$item, $berita] = $this->itemTerpromosi($this->sumber());

        $this->assertTrue(app(PublikasiBerita::class)->terbitkan($berita, BeritaSumber::SUMBER_PUBLIKASI_MANUAL));

        $berita->refresh();
        $item->refresh();

        $this->assertSame('published', $berita->status_publikasi);
        $this->assertSame(BeritaSumber::SUMBER_PUBLIKASI_MANUAL, $berita->sumber_publikasi);
        // Item tidak boleh lagi menunjukkan 'draft' untuk artikel yang tayang.
        $this->assertSame(BeritaSinkronItem::STATUS_TERBIT, $item->status);
        $this->assertNotNull($item->dipublikasikan_pada);
    }

    public function test_menarik_ke_draft_menghapus_penanda_publikasi_dan_kembali_ke_item(): void
    {
        $this->tanpaBroadcast();
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $sumber = $this->sumber([
            'auto_publish' => BeritaSumber::PUBLISH_TERJADWAL,
            'jadwal_offset_menit' => 0,
        ]);
        [$item, $berita] = $this->itemTerpromosi($sumber);

        $publikasi = app(PublikasiBerita::class);
        $publikasi->terbitkan($berita, BeritaSumber::SUMBER_PUBLIKASI_MANUAL);
        // Jadwal basi tetap ada bila diisi manual: uji pembersihannya.
        $berita->forceFill(['jadwal_publikasi_pada' => now()->subMinute()])->save();

        $this->assertTrue($publikasi->batalkanPublikasi($berita->refresh()));

        $berita->refresh();
        $item->refresh();

        $this->assertSame('draft', $berita->status_publikasi);
        $this->assertNull($berita->dipublikasikan_pada);
        $this->assertNull($berita->sumber_publikasi);
        $this->assertNull($berita->jadwal_publikasi_pada, 'Jadwal wajib dibersihkan agar cron tidak menyetel ulang status.');
        $this->assertSame(BeritaSinkronItem::STATUS_DRAFT, $item->status);
        $this->assertNull($item->dipublikasikan_pada);

        // Jalur terjadwal tidak boleh menerbitkan kembali tanpa keputusan editor.
        $this->assertSame(0, Artisan::call('berita:terbitkan'));
        $this->assertSame('draft', $berita->refresh()->status_publikasi);
    }

    public function test_batalkan_publikasi_hanya_berjalan_satukali(): void
    {
        $this->tanpaBroadcast();

        [, $berita] = $this->itemTerpromosi($this->sumber());
        $publikasi = app(PublikasiBerita::class);
        $publikasi->terbitkan($berita, BeritaSumber::SUMBER_PUBLIKASI_MANUAL);

        $this->assertTrue($publikasi->batalkanPublikasi($berita->refresh()));
        $this->assertFalse($publikasi->batalkanPublikasi($berita->refresh()), 'Artikel draft tidak boleh dianggap berubah lagi.');
    }

    public function test_mode_tidak_tidak_pernah_memromosikan_item_walau_sakelar_global_aktif(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_TIDAK]);

        Http::fake([
            'https://example.com/api/articles*' => Http::response([
                'data' => ['items' => [[
                    'id' => 'remote-tidak',
                    'title' => 'Judul Kandidat Mode Tidak',
                    'content' => '<p>'.str_repeat('Isi kandidat berita dari sumber mode tidak. ', 4).'</p>',
                    'excerpt' => 'Ringkasan kandidat.',
                    'published_at' => '2026-11-28 10:00:00',
                    'thumbnail' => 'https://example.com/gambar-tidak.jpg',
                    'url' => 'https://example.com/artikel/tidak',
                ]]],
            ], 200),
        ]);

        app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        $item = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->firstOrFail();

        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
        $this->assertNull($item->media_berita_id);
        $this->assertSame(0, Berita::query()->where('berita_sumber_id', $sumber->id)->count());
    }

    public function test_promosi_otomatis_menahan_item_saat_mode_tidak(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_TIDAK]);
        $kode = strtolower(Str::random(8));

        $item = BeritaSinkronItem::create([
            'berita_sumber_id' => $sumber->id,
            'kunci_sumber' => hash('sha256', 'tidak-'.$kode),
            'judul_asli' => 'Judul Menunggu '.$kode,
            'isi_asli' => '<p>'.str_repeat('Isi item yang menunggu keputusan editor. ', 4).'</p>',
            'status' => BeritaSinkronItem::STATUS_MENUNGGU,
            'status_rewrite' => BeritaSinkronItem::REWRITE_BERHASIL,
            'url_sumber' => 'https://example.com/artikel/'.$kode,
            'tanggal_sumber' => now()->subDay(),
            'sumber_nama' => $sumber->nama,
        ]);

        $this->assertNull(app(PromosiSinkronBerita::class)->promosikanOtomatis($item));

        $item->refresh();
        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
        $this->assertSame(BeritaSinkronItem::REWRITE_BERHASIL, $item->status_rewrite);
        $this->assertNull($item->media_berita_id);
    }

    public function test_boilerplate_markdown_dan_muat_berita_dibuang_tanpa_menghapus_konten(): void
    {
        $mentah = '<p>'.str_repeat('Paragraf isi berita yang wajib tetap utuh. ', 6).'</p>'
            .'<table><tbody><tr><td>Angka</td><td>1234</td></tr></tbody></table>'
            .'<p>Lihat <a href="https://example.com/rujukan">rujukan resmi</a> dan gambar '
            .'<img src="https://example.com/gambar.jpg" alt="Foto" /> di bawah ini.</p>'
            ."\n### Terbaru Lainnya\n"
            ."\n### Memuat berita.....\n";

        $hasil = app(KontenBeritaService::class)->bersihkanBoilerplate($mentah);
        $bersih = (string) $hasil['html'];
        $teks = strip_tags($bersih);

        $this->assertStringNotContainsString('###', $teks);
        $this->assertStringNotContainsString('Terbaru Lainnya', $teks);
        $this->assertStringNotContainsString('Memuat berita', $teks);
        // Konten sah tidak boleh ikut hilang.
        $this->assertStringContainsString('Paragraf isi berita yang wajib tetap utuh', $teks);
        $this->assertStringContainsString('<table', $bersih);
        $this->assertStringContainsString('rujukan resmi', strip_tags($bersih, '<a>'));
        $this->assertStringContainsString('<img', $bersih);
        $this->assertGreaterThan(0, $hasil['jumlah_dibuang']);
    }

    public function test_hasil_rewrite_mencatat_kemiripan_judul(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', 'kunci-uji-lokal', 'ai');
        PengaturanSitus::simpan('openrouter_model_berita', 'model-uji', 'ai');

        $judulAsli = 'Pemerintah Desa Sumberjaya Menyerahkan Bantuan Bibit Kepada Kelompok Tani';
        $isi = '<p>'.str_repeat('Naskah hasil tulis ulang AI yang cukup panjang untuk lolos validasi. ', 4).'</p>';

        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode(['judul' => $judulAsli, 'isi_konten' => $isi], JSON_UNESCAPED_UNICODE)],
                    'finish_reason' => 'stop',
                ]],
            ], 200),
        ]);

        $hasil = app(BeritaGeneratorService::class)->tulisUlang(
            $judulAsli,
            'Ringkasan awal berita.',
            '<p>'.str_repeat('Isi asli berita yang akan ditulis ulang oleh AI di uji ini. ', 4).'</p>',
            'model-uji'
        );

        $this->assertTrue($hasil['success'], (string) ($hasil['message'] ?? ''));
        $this->assertSame(100, $hasil['mirip_judul']);
        $this->assertSame(1, $hasil['jumlah_permintaan']);
        $this->assertStringContainsString('mirip 100%', $hasil['message']);
    }

    public function test_model_cadangan_menghasilkan_dua_permintaan_yang_dicatat(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', 'kunci-uji-lokal', 'ai');
        PengaturanSitus::simpan('openrouter_model_berita', 'model-uji', 'ai');
        PengaturanSitus::simpan('openrouter_model_resume', 'model-cadangan-uji', 'ai');

        $isi = '<p>'.str_repeat('Naskah hasil tulis ulang AI yang cukup panjang untuk lolos validasi. ', 4).'</p>';

        // Permintaan pertama (model utama) balasan tidak berformat JSON, lalu
        // permintaan kedua (model cadangan) berhasil.
        $nomor = 0;

        Http::fake(function () use (&$nomor, $isi) {
            $nomor++;

            if ($nomor === 1) {
                // Model utama: balasan tidak berformat JSON.
                return Http::response([
                    'choices' => [['message' => ['content' => 'bukan json'], 'finish_reason' => 'stop']],
                ], 200);
            }

            // Model cadangan: balasan JSON valid.
            return Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode([
                        'judul' => 'Judul Baru Hasil Tulis Ulang',
                        'isi_konten' => $isi,
                    ], JSON_UNESCAPED_UNICODE)],
                    'finish_reason' => 'stop',
                ]],
            ], 200);
        });

        $hasil = app(BeritaGeneratorService::class)->tulisUlang(
            'Judul Awal Berita',
            'Ringkasan awal berita.',
            '<p>'.str_repeat('Isi asli berita yang akan ditulis ulang oleh AI di uji ini. ', 4).'</p>',
            'model-uji'
        );

        $this->assertTrue($hasil['success'], (string) ($hasil['message'] ?? ''));
        $this->assertTrue($hasil['fallback']);
        $this->assertSame(2, $hasil['jumlah_permintaan']);
        Http::assertSentCount(2);
        $this->assertStringContainsString('2 permintaan HTTP', $hasil['message']);
    }
}
