<?php

namespace Tests\Feature\Marketing;

use App\Models\Content\{Berita, KategoriBerita, WhatsappPesan};
use App\Models\Marketing\Pengiriman;
use App\Services\BeritaGeneratorService;
use App\Services\Marketing\MarketingState;
use App\Services\WhatsappMarketingService;
use App\Models\Marketing\Penerima;
use Illuminate\Support\Str;
use Mockery;

/**
 * PRD §5.5–§5.6 + keputusan D8: satu penulis kolom `kesepakatan` dengan kontrak
 * JSON tetap, lalu alur publikasi (pratinjau → draf berita) yang idempoten.
 *
 * Generator berita ditiru (Mockery) sehingga tidak ada pemanggilan AI sungguhan;
 * gateway tetap Http::fake() sehingga tidak ada pesan WhatsApp sungguhan.
 */
class KesepakatanPublikasiTest extends MarketingTestCase
{
    /** Bahan 5W+1H lengkap untuk pratinjau. */
    private const BAHAN = [
        'judul' => 'Kantin Sehat Dibuka',
        'apa' => 'Peresmian kantin sehat sekolah.',
        'siapa' => 'Dinas Uji dan 12 sekolah.',
        'kapan' => 'Rabu, 2 Desember 2026',
        'di_mana' => 'Kabupaten Uji',
        'mengapa' => 'Meningkatkan mutu gizi pelajar.',
        'bagaimana' => 'Melalui program bersama dinas.',
        'narahubung' => 'Ibu Rina',
    ];

    private function tiruGenerator(?array $pratinjau = null, ?Berita $berita = null): void
    {
        $mock = Mockery::mock(BeritaGeneratorService::class);
        $mock->shouldReceive('pratinjauDariChat')->andReturn(['success' => true, 'pratinjau' => $pratinjau ?? ['judul' => 'Pratinjau Uji', 'isi' => 'Isi pratinjau.']]);
        $mock->shouldReceive('simpanDrafDariChat')->andReturn(['success' => true, 'berita' => $berita ?? $this->berita()]);
        $this->app->instance(BeritaGeneratorService::class, $mock);
    }

    private function berita(array $atribut = []): Berita
    {
        $kategori = KategoriBerita::create(['nama_kategori' => 'Kategori Uji '.Str::random(5), 'slug' => 'kategori-'.Str::lower(Str::random(8))]);

        return Berita::create(array_merge([
            'id' => (string) Str::uuid(),
            'kategori_id' => $kategori->id,
            'penulis_id' => $this->editor()->id,
            'judul' => 'Draf Berita Uji '.Str::random(5),
            'slug' => 'draf-berita-uji-'.Str::lower(Str::random(8)),
            'ringkasan' => 'Ringkasan draf uji.',
            'isi_konten' => '<p>Isi draf uji.</p>',
            'gambar_utama' => 'berita/uji.jpg',
            'status_publikasi' => 'published',
            'status_unggulan' => false,
        ], $atribut));
    }

    /** Penerima aktif + chat nyata (dibuat pengiriman pertama) + kesepakatan terisi. */
    private function siapPenerima(array $bahan = [], bool $sepakat = true): Penerima
    {
        $this->travelTo('2026-12-02 03:00:00');
        $this->siapkan(['jam_mulai' => '00:00', 'jam_selesai' => '23:59', 'interval' => 0]);
        $this->actingAs($this->editor());
        $this->gateway();

        $kampanye = $this->kampanye();
        $this->aktifkan($kampanye);
        $p = $this->penerimaAktif($this->kontakTerakhir());
        Pengiriman::where('penerima_id', $p->id)->update(['dijadwalkan_pada' => now()->subMinute()]);
        app(WhatsappMarketingService::class)->send(Pengiriman::where('penerima_id', $p->id)->where('jenis', 'penawaran')->value('id'));
        $p->refresh();
        $this->assertNotNull($p->chat_id, 'Penerima harus punya percakapan sebelum publikasi.');

        if ($bahan) $p->chat->update(['data_terkumpul' => $bahan]);
        if ($sepakat) app(WhatsappMarketingService::class)->konfirmasiKesepakatan($p->id, $kampanye->paket_id, 2000000);

        return Penerima::with(['chat', 'kampanye', 'kontak'])->find($p->id);
    }

    private function kontakTerakhir(): \App\Models\Marketing\Kontak
    {
        return \App\Models\Marketing\Kontak::latest('dibuat_pada')->first();
    }

    public function test_konfirmasi_kesepakatan_menulis_kontrak_d8_dan_jejak_audit(): void
    {
        $p = $this->siapPenerima(sepakat: false);
        $this->assertNull($p->fresh()->kesepakatan, 'Kesepakatan belum boleh ada sebelum aksi admin.');

        app(WhatsappMarketingService::class)->konfirmasiKesepakatan($p->id, null, 2000000);
        $p->refresh();

        $this->assertSame(
            ['alasan', 'dikonfirmasi_pada', 'harga_rupiah', 'menyimpang', 'nama_paket', 'paket_id', 'pelaku_id'],
            (function ($a) { sort($a); return $a; })(array_keys($p->kesepakatan)),
            'Kontrak JSON kesepakatan harus persis tujuh kunci D8.'
        );
        $this->assertSame(2000000, $p->kesepakatan['harga_rupiah'], 'Harga disimpan sebagai rupiah bulat.');
        $this->assertFalse($p->kesepakatan['menyimpang']);
        $this->assertNull($p->kesepakatan['alasan']);
        $this->assertSame('Paket Publikasi Utama', $p->kesepakatan['nama_paket']);
        $this->assertSame($p->kampanye->paket_id, $p->kesepakatan['paket_id'], 'Paket mengikuti kampanye bila tidak disebut.');
        $this->assertSame($this->editor()->id, $p->kesepakatan['pelaku_id'], 'Pelaku harus pengguna yang mengonfirmasi.');
        $this->assertSame('sepakat', $p->tahap);

        // Disimpan UTC, ditampilkan WIB (kontrak waktu PRD §3.6).
        $pada = \Illuminate\Support\Carbon::parse($p->kesepakatan['dikonfirmasi_pada']);
        $this->assertSame(0, $pada->getOffset(), 'Kesepakatan disimpan dalam UTC.');
        $this->assertSame(now('Asia/Jakarta')->format('H:i'), $pada->setTimezone('Asia/Jakarta')->format('H:i'));

        $audit = \App\Models\Marketing\Aktivitas::where('penerima_id', $p->id)->where('jenis', 'kesepakatan_dikonfirmasi')->sole();
        $this->assertSame(2000000, $audit->data['harga']);
        $this->assertSame($p->kampanye->paket_id, $audit->data['paket_id']);
    }

    public function test_konfirmasi_kesepakatan_menolak_angka_di_luar_aturan(): void
    {
        $p = $this->siapPenerima(sepakat: false);
        $service = app(WhatsappMarketingService::class);

        $this->expectsValidation('wajib disertai alasan', fn () => $service->konfirmasiKesepakatan($p->id, null, 1000000, true, '   '));
        $this->assertNull($p->fresh()->kesepakatan, 'Konfirmasi yang ditolak tidak boleh menulis apa pun.');

        $this->expectsValidation('di antara 0 dan 1 triliun', fn () => $service->konfirmasiKesepakatan($p->id, null, -1));
        $this->expectsValidation('di antara 0 dan 1 triliun', fn () => $service->konfirmasiKesepakatan($p->id, null, 2000000000000));
        $this->assertNull($p->fresh()->kesepakatan);

        // Menyimpang dengan alasan sah: alasan ikut tersimpan.
        $service->konfirmasiKesepakatan($p->id, $p->kampanye->paket_id, 900000, true, 'Potongan khusus dari redaksi.');
        $k = $p->fresh()->kesepakatan;
        $this->assertTrue($k['menyimpang']);
        $this->assertSame('Potongan khusus dari redaksi.', $k['alasan']);
        $this->assertSame(900000, $k['harga_rupiah']);
    }

    public function test_kesepakatan_hanya_ditulis_lewat_konfirmasi_kesepakatan(): void
    {
        // Pemindaian sumber: tidak ada tempat lain yang menulis kolom kesepakatan.
        $penulis = [];
        foreach (app(\Illuminate\Filesystem\Filesystem::class)->allFiles(app_path()) as $berkas) {
            if (! str_ends_with($berkas->getFilename(), '.php')) continue;
            $isi = $berkas->getContents();
            foreach (['\'kesepakatan\' =>', '["kesepakatan"] =>', '->kesepakatan =', "'kesepakatan' =>"] as $pola) {
                if (str_contains($isi, $pola) && ! str_contains($berkas->getFilename(), 'WhatsappMarketingService')) {
                    $penulis[] = $berkas->getFilename().':'.$pola;
                }
            }
        }
        $this->assertSame([], $penulis, 'Kolom kesepakatan hanya boleh ditulis WhatsappMarketingService.');

        // Bukti perilaku: minat dan bahan AI tidak pernah menyentuh kesepakatan.
        $p = $this->siapPenerima(sepakat: false);
        app(WhatsappMarketingService::class)->tandaiTertarik($p->id);
        WhatsappPesan::create(['chat_id' => $p->chat_id, 'arah' => 'masuk', 'tipe' => 'teks', 'isi' => 'Bahan sudah ada', 'ai_status' => 'menunggu']);
        $this->assertNull($p->fresh()->kesepakatan, 'Penanda minat bukan penulis kesepakatan.');
    }

    public function test_pratinjau_publikasi_menolak_saat_kesepakatan_atau_bahan_belum_lengkap(): void
    {
        $p = $this->siapPenerima(sepakat: false);
        $publikasi = app(\App\Services\WhatsappMarketingPublicationService::class);
        $this->expectsValidation('Konfirmasi kesepakatan', fn () => $publikasi->preview($p));

        $p2 = $this->siapPenerima(['apa' => 'Kegiatan', 'siapa' => 'Dinas'], sepakat: true);
        $this->expectsValidation('Bahan belum lengkap: kapan', fn () => $publikasi->preview($p2));

        // Bahan lengkap → pratinjau dikembalikan, tidak ada draf yang ditulis.
        $this->tiruGenerator();
        $p3 = $this->siapPenerima(self::BAHAN);
        $ini = Berita::count();
        $hasil = $publikasi->preview($p3);
        $this->assertSame('Pratinjau Uji', $hasil['judul']);
        $this->assertSame($ini, Berita::count(), 'Pratinjau tidak boleh membuat berita.');
        $this->assertNull($p3->fresh()->berita_id);
    }

    public function test_simpan_draf_publikasi_idempoten_dan_diserahkan_ke_redaksi(): void
    {
        $berita = $this->berita(['status_publikasi' => 'published']);
        $this->tiruGenerator(berita: $berita);
        $p = $this->siapPenerima(self::BAHAN);

        $id = app(\App\Services\WhatsappMarketingPublicationService::class)->save($p->id, ['judul' => 'Pratinjau Uji']);
        $this->assertSame($berita->id, $id);
        $p->refresh();

        $this->assertSame($berita->id, $p->berita_id);
        $this->assertSame('draf', $p->tahap);
        $this->assertFalse((bool) $p->followup_aktif, 'Follow-up mati saat draf dibuat.');
        $this->assertTrue($p->perlu_admin, 'Draf harus masuk antrean tinjauan admin.');
        $this->assertSame('draft', $berita->fresh()->status_publikasi, 'Hasil publikasi marketing selalu berstatus draf redaksi.');
        $this->assertNull($berita->fresh()->jadwal_publikasi_pada);
        $this->assertSame($berita->id, $p->chat->fresh()->berita_id);
        $this->assertSame(1, \App\Models\Marketing\Aktivitas::where('penerima_id', $p->id)->where('jenis', 'draf_dibuat')->count());

        // Panggilan kedua memakai generator yang sama sekali tidak jalan lagi.
        $kedua = app(\App\Services\WhatsappMarketingPublicationService::class)->save($p->id, ['judul' => 'Pratinjau Uji']);
        $this->assertSame($id, $kedua, 'Publikasi ganda harus memakai draf yang sama.');
        Mockery::close();
    }

    public function test_publikasi_gagal_tidak_meninggalkan_jejak_setengah(): void
    {
        $mock = Mockery::mock(BeritaGeneratorService::class);
        $mock->shouldReceive('simpanDrafDariChat')->once()->andReturn(['success' => false]);
        $this->app->instance(BeritaGeneratorService::class, $mock);

        $p = $this->siapPenerima(self::BAHAN);
        $this->expectsValidation('Gagal menyimpan draf berita', fn () => app(\App\Services\WhatsappMarketingPublicationService::class)->save($p->id, ['judul' => 'x']));
        $this->assertNull($p->fresh()->berita_id);
        $this->assertSame(0, \App\Models\Marketing\Aktivitas::where('penerima_id', $p->id)->where('jenis', 'draf_dibuat')->count());
        Mockery::close();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        $this->travelBack();
        parent::tearDown();
    }
}
