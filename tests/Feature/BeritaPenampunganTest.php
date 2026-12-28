<?php

namespace Tests\Feature;

use App\Exceptions\PromosiBeritaException;
use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Livewire\Backend\Berita\BeritaKelola;
use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronBatch;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\BeritaSumberKeyword;
use App\Models\Content\KategoriBerita;
use App\Models\Content\RiwayatTulisUlangBerita;
use App\Models\Content\TulisUlangAiBatch;
use App\Models\Content\TulisUlangItemSinkron;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Jobs\ProsesTulisUlangAi;
use App\Services\Berita\PromosiSinkronBerita;
use App\Services\Berita\SinkronkanBeritaSumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 4 — gate penuh: hasil sinkron hanya masuk penampungan
 * (`berita_sinkron_item`), promosi ke `media_berita` wajib lewat aksi editor
 * atau mode otomatis sumber. Semua HTTP di-fake; tidak ada panggilan AI asli.
 */
class BeritaPenampunganTest extends TestCase
{
    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function kategori(): KategoriBerita
    {
        return KategoriBerita::query()->firstOrFail();
    }

    /**
     * @param  array<string,mixed>  $tambahan
     */
    private function sumber(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Penampungan Uji',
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
            'kategori_id' => $this->kategori()->id,
            'penulis_id' => $this->admin()->id,
            'batas_per_run' => 10,
            'maks_halaman' => 1,
            'aktif' => true,
            'sinkron_otomatis' => false,
            'interval_menit' => 60,
            'url_artikel_dedup' => true,
            'auto_publish' => BeritaSumber::PUBLISH_TIDAK,
            'auto_rewrite' => false,
            'gaya_bahasa' => 'jurnalistik',
        ], $tambahan));
    }

    /**
     * @param  array<string,mixed>  $tambahan
     * @return array<string,mixed>
     */
    private function itemJson(int $nomor, array $tambahan = []): array
    {
        return array_merge([
            'id' => 'remote-' . $nomor,
            'title' => 'Judul Berita Eksternal ' . $nomor,
            'content' => '<p>Paragraf isi berita eksternal nomor ' . $nomor . '.</p>',
            'excerpt' => 'Ringkasan berita eksternal ' . $nomor,
            'published_at' => '2026-11-28 10:00:00',
            'thumbnail' => 'https://example.com/gambar-' . $nomor . '.jpg',
            'url' => 'https://example.com/artikel/' . $nomor,
        ], $tambahan);
    }

    /**
     * @param  array<int,array<string,mixed>>  $items
     */
    private function fakeEndpoint(string $endpoint, array $items): void
    {
        Http::fake([
            $endpoint . '*' => Http::response(['data' => ['items' => $items]], 200),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);
    }

    /**
     * Item penampungan siap uji promosi (rewrite dianggap berhasil).
     *
     * @param  array<string,mixed>  $tambahan
     */
    private function itemTampungan(BeritaSumber $sumber, array $tambahan = []): BeritaSinkronItem
    {
        $kode = strtolower(Str::random(10));

        return BeritaSinkronItem::create(array_merge([
            'berita_sumber_id' => $sumber->id,
            'kunci_sumber' => hash('sha256', 'uji-' . $kode),
            'judul_asli' => 'Judul Asli Item ' . $kode,
            'isi_asli' => '<p>' . str_repeat('Isi asli item penampungan yang tidak boleh hilang. ', 4) . '</p>',
            'ringkasan' => 'Ringkasan asli item penampungan.',
            'status_rewrite' => BeritaSinkronItem::REWRITE_BERHASIL,
            'judul_hasil' => 'Judul Hasil AI ' . $kode,
            'isi_hasil' => '<p>' . str_repeat('Isi hasil tulis ulang AI untuk item penampungan. ', 4) . '</p>',
            'sebelum_rewrite' => [
                'judul' => 'Judul Asli Item ' . $kode,
                'isi_konten' => '<p>' . str_repeat('Isi asli item penampungan yang tidak boleh hilang. ', 4) . '</p>',
            ],
            'sesudah_rewrite' => [
                'judul' => 'Judul Hasil AI ' . $kode,
                'isi_konten' => '<p>' . str_repeat('Isi hasil tulis ulang AI untuk item penampungan. ', 4) . '</p>',
            ],
            'status' => BeritaSinkronItem::STATUS_MENUNGGU,
            'image_url' => 'https://example.com/gambar-' . $kode . '.jpg',
            'caption_gambar' => 'Foto: Dok. Humas',
            'sumber_nama' => 'Media Uji',
            'nama_penerbit' => 'Redaksi Uji',
            'url_sumber' => 'https://example.com/artikel/' . $kode,
            'tanggal_sumber' => now()->subDay(),
            'kategori_id' => $sumber->kategori_id,
            'tag' => ['uji'],
            'sentimen' => 'positive',
            'skor_sentimen' => 0.8,
        ], $tambahan));
    }

    /**
     * Bikin Berita manual (tanpa sumber API) untuk uji filter.
     *
     * @param  array<string,mixed>  $tambahan
     */
    private function beritaManual(array $tambahan = []): Berita
    {
        $kode = strtolower(Str::random(8));
        $penulis = $this->sumber();

        return Berita::create(array_merge([
            'kategori_id' => $this->kategori()->id,
            'penulis_id' => $penulis->penulis_id,
            'judul' => 'Artikel Manual ' . $kode,
            'slug' => 'artikel-manual-' . $kode,
            'ringkasan' => 'Ringkasan artikel manual.',
            'isi_konten' => '<p>Isi artikel manual untuk kebutuhan uji filter.</p>',
            'gambar_utama' => '',
            'status_publikasi' => 'draft',
        ], $tambahan));
    }

    public function test_sinkron_hanya_menampung_item_tanpa_membuat_berita(): void
    {
        $this->fakeEndpoint('https://example.com/api/articles', [$this->itemJson(1), $this->itemJson(2)]);

        $sumber = $this->sumber();
        $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        $this->assertSame(BeritaSinkronBatch::STATUS_SELESAI, $batch->status);
        $this->assertSame(2, $batch->diimpor);
        $this->assertSame([], (array) $batch->berita_ids);

        // Gate penuh: tidak ada satu pun baris media_berita dari sumber ini.
        $this->assertSame(0, Berita::query()->where('berita_sumber_id', $sumber->id)->count());
        $this->assertSame(2, BeritaSinkronItem::query()->count());

        foreach (BeritaSinkronItem::all() as $item) {
            $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
            $this->assertSame(BeritaSinkronItem::REWRITE_NONAKTIF, $item->status_rewrite);
            $this->assertSame('Auto rewrite sumber ini dimatikan.', $item->alasan_rewrite);
            $this->assertSame(64, strlen((string) $item->kunci_sumber));
            $this->assertNull($item->media_berita_id);
        }

        // Log batch menandai item sebagai 'tampung', bukan 'impor'.
        $this->assertTrue(collect($batch->log)->contains(fn ($e) => ($e['status'] ?? '') === 'tampung'));
        $this->assertFalse(collect($batch->log)->contains(fn ($e) => ($e['status'] ?? '') === 'impor'));
    }

    public function test_sinkron_ulang_melewati_duplikat_termasuk_item_yang_ditolak(): void
    {
        $this->fakeEndpoint('https://example.com/api/articles', [$this->itemJson(1), $this->itemJson(2)]);

        $layanan = app(SinkronkanBeritaSumber::class);
        $sumber = $this->sumber();
        $layanan->sinkron($sumber);

        $ditolak = BeritaSinkronItem::query()->firstOrFail();
        app(PromosiSinkronBerita::class)->tolak($ditolak);

        $kedua = $layanan->sinkron($sumber->refresh());

        $this->assertSame(0, $kedua->diimpor);
        $this->assertSame(2, $kedua->dilewati_duplikat);
        $this->assertSame(2, BeritaSinkronItem::query()->count());
        $this->assertSame(BeritaSinkronItem::STATUS_DITOLAK, $ditolak->refresh()->status);
    }

    public function test_rewrite_di_penampungan_menyimpan_hasil_tanpa_menimpa_naskah_asli(): void
    {
        config(['queue.default' => 'sync']);
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_rewrite', '1', 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_api_key', 'kunci-uji-lokal', 'ai');
        PengaturanSitus::simpan('openrouter_model_berita', 'model-uji', 'ai');

        $isiAsli = '<p>' . str_repeat('Paragraf isi berita eksternal yang cukup panjang untuk lolos ambang rewrite AI. ', 3) . '</p>';

        Http::fake([
            'https://example.com/api/articles*' => Http::response([
                'data' => ['items' => [$this->itemJson(1, ['content' => $isiAsli])]],
            ], 200),
            '*openrouter*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'judul' => 'Judul Baru Hasil Tulis Ulang',
                            'isi_konten' => '<p>' . str_repeat('Naskah hasil tulis ulang AI yang cukup panjang. ', 6) . '</p>',
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                    'finish_reason' => 'stop',
                ]],
                'usage' => ['total_tokens' => 100],
            ], 200),
        ]);

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($this->sumber([
            'auto_rewrite' => true,
            'auto_publish' => BeritaSumber::PUBLISH_TIDAK,
            // Fixture uji bukan artikel nyata; matikan pembersih boilerplate
            // agar isi sintetis tidak dibuang oleh heuristik navigasi.
            'bersihkan_boilerplate' => false,
        ]));

        $item = BeritaSinkronItem::query()->firstOrFail()->refresh();

        $this->assertSame(BeritaSinkronItem::REWRITE_BERHASIL, $item->status_rewrite, 'alasan: ' . (string) $item->alasan_rewrite);
        $this->assertSame('Judul Baru Hasil Tulis Ulang', $item->judul_hasil);
        $this->assertStringContainsString('Naskah hasil tulis ulang AI', (string) $item->isi_hasil);
        $this->assertSame('Judul Baru Hasil Tulis Ulang', $item->judul_tampil);

        // Naskah asli tidak pernah ditimpa.
        $this->assertSame('Judul Berita Eksternal 1', $item->judul_asli);
        $this->assertSame($isiAsli, $item->isi_asli);
        $this->assertSame('Judul Berita Eksternal 1', $item->sebelum_rewrite['judul']);
        $this->assertSame('Judul Baru Hasil Tulis Ulang', $item->sesudah_rewrite['judul']);

        // Auto rewrite 'tidak' tetap menunggu aksi editor.
        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
        $this->assertSame(0, Berita::query()->where('berita_sumber_id', $item->berita_sumber_id)->count());

        $batchRewrite = TulisUlangItemSinkron::query()->firstOrFail();
        $this->assertSame(TulisUlangItemSinkron::STATUS_SELESAI, $batchRewrite->status);
        $this->assertSame(1, (int) $batchRewrite->berhasil);
        $this->assertSame(0, (int) $batchRewrite->gagal);

        // Satu-satunya panggilan ke OpenRouter.
        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'openrouter');
        });
        Http::assertSentCount(2);
        $this->assertSame(BeritaSinkronBatch::STATUS_SELESAI, $batch->status);
    }

    public function test_promosi_menghasilkan_draft_menautkan_item_dan_menulis_riwayat(): void
    {
        $sumber = $this->sumber();
        $item = $this->itemTampungan($sumber);

        $berita = app(PromosiSinkronBerita::class)->terima($item, false, null, $this->admin());

        $this->assertSame('draft', $berita->status_publikasi);
        $this->assertSame((string) $sumber->id, (string) $berita->berita_sumber_id);
        $this->assertSame((string) $item->judul_hasil, (string) $berita->judul);
        $this->assertSame((string) $item->isi_hasil, (string) $berita->isi_konten);
        $this->assertSame('Foto: Dok. Humas', $berita->keterangan_gambar);
        $this->assertSame('Media Uji', $berita->sumber_media);
        $this->assertSame(['uji'], $berita->tag);

        $item->refresh();
        $this->assertSame(BeritaSinkronItem::STATUS_DRAFT, $item->status);
        $this->assertSame((string) $berita->id, (string) $item->media_berita_id);
        $this->assertNotNull($item->dipromosikan_pada);

        $riwayat = RiwayatTulisUlangBerita::query()->where('berita_id', $berita->id)->firstOrFail();
        $this->assertSame('Sinkron API', $riwayat->sumber);
        $this->assertSame('berhasil', $riwayat->status);
        $this->assertSame($item->sebelum_rewrite['judul'], $riwayat->sebelum['judul']);
        $this->assertSame($item->judul_hasil, $riwayat->sesudah['judul']);
    }

    public function test_promosi_dengan_publikasi_langsung_menerbitkan_dan_mencatat_sumber_api(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $item = $this->itemTampungan($this->sumber());

        $berita = app(PromosiSinkronBerita::class)->terima($item, true, null, $this->admin());

        $this->assertSame('published', $berita->status_publikasi);
        $this->assertSame(BeritaSumber::SUMBER_PUBLIKASI_API, $berita->sumber_publikasi);
        $this->assertNotNull($berita->dipublikasikan_pada);

        $item->refresh();
        $this->assertSame(BeritaSinkronItem::STATUS_TERBIT, $item->status);
        $this->assertNotNull($item->dipublikasikan_pada);
    }

    public function test_promosi_dua_kali_hanya_menghasilkan_satu_berita(): void
    {
        $item = $this->itemTampungan($this->sumber());
        $promosi = app(PromosiSinkronBerita::class);

        $pertama = $promosi->terima($item, false, null, $this->admin());
        $kedua = $promosi->terima($item->refresh(), false, null, $this->admin());

        $this->assertSame((string) $pertama->id, (string) $kedua->id);
        $this->assertSame(1, Berita::query()->where('berita_sumber_id', $item->berita_sumber_id)->count());
    }

    public function test_tolak_tidak_pernah_membuat_berita(): void
    {
        $this->fakeEndpoint('https://example.com/api/articles', [$this->itemJson(1)]);
        app(SinkronkanBeritaSumber::class)->sinkron($this->sumber());

        $item = BeritaSinkronItem::query()->firstOrFail();
        app(PromosiSinkronBerita::class)->tolak($item);

        $this->assertSame(BeritaSinkronItem::STATUS_DITOLAK, $item->refresh()->status);
        $this->assertSame(0, Berita::query()->where('berita_sumber_id', $item->berita_sumber_id)->count());
    }

    public function test_mode_otomatis_sumber_menentukan_apakah_item_dipindahkan(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $peta = [
            'tidak' => BeritaSumber::PUBLISH_TIDAK,
            'draft' => BeritaSumber::PUBLISH_DRAFT,
            'langsung' => BeritaSumber::PUBLISH_LANGSUNG,
            'terjadwal' => BeritaSumber::PUBLISH_TERJADWAL,
        ];

        $fake = [];
        foreach ($peta as $slug => $mode) {
            $fake['https://example.com/api/' . $slug . '*'] = Http::response([
                'data' => ['items' => [$this->itemJson(1, ['id' => 'remote-' . $slug])]],
            ], 200);
        }
        Http::fake($fake);

        $sumber = [];
        foreach ($peta as $slug => $mode) {
            $sumber[$slug] = $this->sumber([
                'nama' => 'Sumber ' . $slug,
                'endpoint' => 'https://example.com/api/' . $slug,
                'auto_publish' => $mode,
                'jadwal_offset_menit' => 45,
            ]);
        }

        $layanan = app(SinkronkanBeritaSumber::class);
        foreach ($sumber as $slug => $s) {
            $layanan->sinkron($s);
        }

        $itemTidak = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber['tidak']->id)->firstOrFail();
        $itemDraft = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber['draft']->id)->firstOrFail();
        $itemLangsung = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber['langsung']->id)->firstOrFail();
        $itemTerjadwal = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber['terjadwal']->id)->firstOrFail();

        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $itemTidak->status);
        $this->assertNull($itemTidak->media_berita_id);

        $this->assertSame(BeritaSinkronItem::STATUS_DRAFT, $itemDraft->status);
        $this->assertNotNull($itemDraft->media_berita_id);

        $this->assertSame(BeritaSinkronItem::STATUS_TERBIT, $itemLangsung->status);
        $beritaLangsung = Berita::query()->findOrFail($itemLangsung->media_berita_id);
        $this->assertSame('published', $beritaLangsung->status_publikasi);
        $this->assertSame(BeritaSumber::SUMBER_PUBLIKASI_API, $beritaLangsung->sumber_publikasi);

        $this->assertSame(BeritaSinkronItem::STATUS_DRAFT, $itemTerjadwal->status);
        $beritaTerjadwal = Berita::query()->findOrFail($itemTerjadwal->media_berita_id);
        $this->assertSame('draft', $beritaTerjadwal->status_publikasi);
        $this->assertNotNull($beritaTerjadwal->jadwal_publikasi_pada);
        $this->assertTrue(
            $beritaTerjadwal->jadwal_publikasi_pada->between(now()->addMinutes(44), now()->addMinutes(46)),
            'Mode terjadwal harus memakai offset 45 menit dari waktu promosi.'
        );

        $this->assertSame(3, Berita::query()
            ->whereIn('berita_sumber_id', collect($sumber)->pluck('id')->all())
            ->count());
    }

    public function test_plafon_rewrite_otomatis_memotong_penjadwalan_dan_mencatat_log(): void
    {
        // PRD §20: cron tidak boleh menjadwalkan lebih dari plafon per run.
        config(['queue.default' => 'database']);
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_rewrite', '1', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_rewrite_maks', '2', 'integrasi_berita');

        $items = [];
        for ($i = 1; $i <= 5; $i++) {
            $items[] = $this->itemJson($i, [
                'content' => '<p>' . str_repeat('Paragraf berita eksternal nomor ' . $i . ' yang cukup panjang. ', 4) . '</p>',
            ]);
        }
        $this->fakeEndpoint('https://example.com/api/articles', $items);

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($this->sumber(['auto_rewrite' => true]));

        $this->assertSame(2, (int) $batch->rewrite_dijadwalkan);
        $this->assertStringContainsString('3 dilewati karena plafon 2 rewrite per run', (string) $batch->pesan);

        $rewrite = TulisUlangItemSinkron::query()->where('asal', TulisUlangItemSinkron::ASAL_SINKRON_TAMPUNG)->firstOrFail();
        $this->assertSame(2, (int) $rewrite->total);
        $this->assertCount(2, (array) $rewrite->item_ids);

        $this->assertSame(2, BeritaSinkronItem::query()->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count());
        $this->assertSame(3, BeritaSinkronItem::query()->where('status_rewrite', BeritaSinkronItem::REWRITE_DILEWATI)->count());
        $this->assertSame(3, BeritaSinkronItem::query()
            ->where('status_rewrite', BeritaSinkronItem::REWRITE_DILEWATI)
            ->where('alasan_rewrite', 'like', '%plafon 2 rewrite AI otomatis%')
            ->count());

        $log = collect((array) $batch->log);
        $this->assertTrue($log->contains(fn ($entri): bool => ($entri['judul'] ?? '') === 'Plafon rewrite AI'
            && str_contains((string) ($entri['alasan'] ?? ''), 'integrasi_berita_auto_rewrite_maks')));
    }

    public function test_sakelar_global_mati_menahan_promosi_otomatis_sumber_langsung(): void
    {
        // PRD §19: `aktif=0` adalah otoritas tunggal. Mode per sumber tidak
        // boleh memindahkan item tanpa tinjauan editor.
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '0', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_publish', 'langsung', 'integrasi_berita');

        $this->fakeEndpoint('https://example.com/api/articles', [$this->itemJson(1)]);

        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_LANGSUNG]);
        app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        $item = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->firstOrFail();
        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
        $this->assertNull($item->media_berita_id);
        $this->assertSame(0, Berita::query()->where('berita_sumber_id', $sumber->id)->count());

        $this->assertNull(app(PromosiSinkronBerita::class)->promosikanOtomatis($item, $this->admin()));
    }

    public function test_mode_lama_tanpa_penanda_versi_dinormalisasi_ke_tidak(): void
    {
        $this->actingAs($this->admin());

        // Nilai pra-Fase-4 (langsung) tanpa `integrasi_berita_auto_publish_versi`
        // bukan pilihan eksplisit operator; panel harus menampilkan `tidak`.
        PengaturanSitus::simpan('integrasi_berita_auto_publish', 'langsung', 'integrasi_berita');

        Livewire::test(BeritaIntegrasi::class)
            ->assertSet('autoPublishDefault', BeritaSumber::PUBLISH_TIDAK)
            ->assertSet('autoPublishGlobal', false);

        // Setelah panel menyimpan, penanda versi 2 menandai nilai sebagai
        // pilihan eksplisit sehingga mode boleh tampil apa adanya.
        PengaturanSitus::simpan('integrasi_berita_auto_publish_versi', '2', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_publish', 'langsung', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        Livewire::test(BeritaIntegrasi::class)
            ->assertSet('autoPublishDefault', BeritaSumber::PUBLISH_LANGSUNG)
            ->assertSet('autoPublishGlobal', true);
    }

    public function test_promosi_tanpa_kategori_memberi_pesan_jelas_dan_pemilih_inline(): void
    {
        PengaturanSitus::simpan(PromosiSinkronBerita::KUNCI_KATEGORI_CADANGAN, '', 'integrasi_berita');

        $sumber = $this->sumber(['kategori_id' => null, 'mapping_kategori' => null]);
        $item = $this->itemTampungan($sumber, ['kategori_id' => null]);

        $this->expectException(PromosiBeritaException::class);
        $this->expectExceptionMessage('Kategori berita belum dipilih');

        app(PromosiSinkronBerita::class)->terima($item, false, null, $this->admin());
    }

    public function test_ui_meminta_kategori_inline_lalu_mempromosikan_item(): void
    {
        PengaturanSitus::simpan(PromosiSinkronBerita::KUNCI_KATEGORI_CADANGAN, '', 'integrasi_berita');

        $sumber = $this->sumber(['kategori_id' => null, 'mapping_kategori' => null]);
        $item = $this->itemTampungan($sumber, ['kategori_id' => null]);

        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'penampungan')
            ->call('mintaPromosi', (string) $item->id)
            ->assertSet('promosiItemId', (string) $item->id)
            ->assertHasErrors('promosi')
            ->set('kategoriPromosi', $this->kategori()->id)
            ->call('konfirmasiPromosi')
            ->assertHasNoErrors();

        $berita = Berita::query()->where('berita_sumber_id', $sumber->id)->firstOrFail();
        $this->assertSame('draft', $berita->status_publikasi);
        $this->assertSame($this->kategori()->id, $berita->kategori_id);
        $this->assertNotNull($item->refresh()->media_berita_id);
    }

    public function test_kategori_fallback_dipakai_saat_promosi_item_tanpa_kategori(): void
    {
        $kategori = $this->kategori();
        PengaturanSitus::simpan(PromosiSinkronBerita::KUNCI_KATEGORI_CADANGAN, $kategori->id, 'integrasi_berita');

        $this->assertSame(
            $kategori->id,
            (string) PengaturanSitus::ambil(PromosiSinkronBerita::KUNCI_KATEGORI_CADANGAN, '')
        );

        $sumber = $this->sumber(['kategori_id' => null, 'mapping_kategori' => null]);
        $item = $this->itemTampungan($sumber, ['kategori_id' => null]);

        $berita = app(PromosiSinkronBerita::class)->terima($item, false, null, $this->admin());

        $this->assertSame($kategori->id, $berita->kategori_id);
        $this->assertNotNull($item->refresh()->media_berita_id);
    }

    public function test_sumber_tanpa_kategori_menampung_semua_item_dengan_satu_peringatan_agregat(): void
    {
        $urlPanjang = 'https://example.com/' . str_repeat('b', 300) . '.jpg';
        $this->fakeEndpoint('https://example.com/api/articles', [
            $this->itemJson(1, ['thumbnail' => $urlPanjang]),
            $this->itemJson(2),
        ]);

        $sumber = $this->sumber(['kategori_id' => null, 'mapping_kategori' => null]);
        $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber);

        // Addendum 16.5: kategori bukan gerbang invalid saat penampungan.
        $this->assertSame(2, $batch->diimpor);
        $this->assertSame(0, $batch->dilewati_invalid);
        $this->assertSame(0, Berita::query()->where('berita_sumber_id', $sumber->id)->count());

        $item = BeritaSinkronItem::query()->where('judul_asli', 'Judul Berita Eksternal 1')->firstOrFail();
        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, $item->status);
        $this->assertNull($item->kategori_id);
        $this->assertSame($urlPanjang, (string) $item->image_url, 'URL gambar panjang harus tetap utuh di penampungan.');

        // Tepat satu peringatan agregat, bukan satu baris per item.
        $peringatan = collect($batch->log)->filter(
            fn ($e) => ($e['judul'] ?? '') === 'Kategori target belum dikonfigurasi'
        );
        $this->assertCount(1, $peringatan);
        $this->assertStringContainsString('2 item ditampung tanpa kategori', (string) $peringatan->first()['alasan']);
        $this->assertSame(
            0,
            collect($batch->log)->where('status', 'invalid')->count(),
            'Item tanpa kategori tidak boleh ditandai invalid.'
        );
    }

    public function test_panel_jadwal_menampilkan_kategori_fallback_di_dua_tema(): void
    {
        $this->actingAs($this->admin());
        PengaturanSitus::simpan(PromosiSinkronBerita::KUNCI_KATEGORI_CADANGAN, $this->kategori()->id, 'integrasi_berita');

        foreach (['basic', 'hostinger'] as $tema) {
            PengaturanSitus::simpan('tema_layout_admin', $tema, 'branding');
            app()->forgetInstance('cms.tema_layout');

            Livewire::test(BeritaIntegrasi::class)
                ->call('setTab', 'jadwal')
                ->assertSee('Kategori Fallback')
                ->assertSet('kategoriFallback', $this->kategori()->id)
                ->set('kategoriFallback', $this->kategori()->id)
                ->call('simpanPengaturan')
                ->assertHasNoErrors();
        }

        $this->assertSame(
            $this->kategori()->id,
            (string) PengaturanSitus::ambil(PromosiSinkronBerita::KUNCI_KATEGORI_CADANGAN, '')
        );
    }

    public function test_image_url_panjang_tetap_di_penampungan_lalu_dikosongkan_saat_promosi(): void
    {
        $urlPanjang = 'https://example.com/' . str_repeat('a', 300) . '.jpg';
        $this->fakeEndpoint('https://example.com/api/articles', [
            $this->itemJson(1, ['thumbnail' => $urlPanjang]),
        ]);

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($this->sumber());
        $item = BeritaSinkronItem::query()->firstOrFail();

        $this->assertSame($urlPanjang, $item->image_url);

        $berita = app(PromosiSinkronBerita::class)->terima($item, false, null, $this->admin());

        $this->assertSame('', (string) $berita->gambar_utama);
        $catatan = collect($batch->refresh()->log)->first(
            fn ($e) => str_contains((string) ($e['alasan'] ?? ''), 'melebihi batas 255')
        );
        $this->assertNotNull($catatan, 'Log batch harus mencatat URL gambar yang tidak dipindahkan.');
    }

    public function test_tab_keyword_menampilkan_kandidat_dan_jumlah_di_penampungan(): void
    {
        $sumber = $this->sumber([
            'nama' => 'Simanis Panel Uji',
            'mode' => BeritaSumber::MODE_KEYWORD_NEWS,
            'jenis' => BeritaSumber::JENIS_JSON,
        ]);

        BeritaSumberKeyword::create([
            'berita_sumber_id' => $sumber->id,
            'keyword_id' => 'kw-1',
            'label' => 'infrastruktur',
            'category' => 'instansi',
            'dipilih' => true,
            'last_grabbed_at' => now(),
            'sinkron_pada' => now(),
        ]);

        BeritaSinkronBatch::create([
            'sumber_id' => $sumber->id,
            'status' => BeritaSinkronBatch::STATUS_SELESAI,
            'dipicu_oleh' => 'manual',
            'log' => [[
                'judul' => 'Langkah 1 — Keyword',
                'status' => 'keyword',
                'keywords' => [[
                    'id' => 'kw-1',
                    'label' => 'infrastruktur',
                    'category' => 'instansi',
                    'last_grabbed_at' => '2026-11-28T12:00:00+07:00',
                    'jumlah_kandidat' => 3,
                ]],
            ]],
            'selesai_pada' => now(),
        ]);

        $this->itemTampungan($sumber, ['keyword_id' => 'kw-1', 'keyword_label' => 'infrastruktur']);

        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'keyword')
            ->assertSet('tabAktif', 'keyword')
            ->assertSee('Sinkron Keyword')
            ->assertSee('infrastruktur')
            ->assertSee('kw-1')
            ->assertSee('Cek jumlah berita')
            ->assertSee('Sinkron berita keyword aktif (1)');

        $this->assertSame(1, BeritaSinkronItem::query()
            ->where('berita_sumber_id', $sumber->id)
            ->where('keyword_id', 'kw-1')
            ->count());
    }

    public function test_tab_keyword_tampil_di_dua_tema(): void
    {
        $sumber = $this->sumber([
            'nama' => 'Simanis Tema Uji',
            'mode' => BeritaSumber::MODE_KEYWORD_NEWS,
            'jenis' => BeritaSumber::JENIS_JSON,
        ]);

        BeritaSumberKeyword::create([
            'berita_sumber_id' => $sumber->id,
            'keyword_id' => 'kw-tema',
            'label' => 'infrastruktur tema',
            'category' => 'instansi',
            'dipilih' => false,
            'sinkron_pada' => now(),
        ]);

        $this->actingAs($this->admin());

        foreach (['basic', 'hostinger'] as $tema) {
            PengaturanSitus::simpan('tema_layout_admin', $tema, 'branding');
            app()->forgetInstance('cms.tema_layout');

            Livewire::test(BeritaIntegrasi::class)
                ->call('setTab', 'keyword')
                ->assertSee('Sinkron Keyword')
                ->assertSee('batas ambil per run tetap 25 keyword')
                ->assertSee('0 diaktifkan dari 1')
                ->assertSee('Cek jumlah berita')
                ->assertSee('infrastruktur tema');
        }
    }

    public function test_filter_berita_kelola_membedakan_manual_dan_api(): void
    {
        $this->actingAs($this->admin());

        $manual = $this->beritaManual();
        $item = $this->itemTampungan($this->sumber());
        $api = app(PromosiSinkronBerita::class)->terima($item, false, null, $this->admin());

        Livewire::test(BeritaKelola::class)
            ->set('sumberDipilih', 'Manual')
            ->assertSee($manual->judul)
            ->assertDontSee($api->judul);

        Livewire::test(BeritaKelola::class)
            ->set('sumberDipilih', 'API')
            ->assertSee($api->judul)
            ->assertDontSee($manual->judul);

        Livewire::test(BeritaKelola::class)
            ->set('sumberDipilih', (string) $item->berita_sumber_id)
            ->assertSee($api->judul)
            ->assertDontSee($manual->judul);
    }

    public function test_rewrite_lama_menandai_artikel_di_sampah_sebagai_gagal(): void
    {
        $berita = $this->beritaManual();
        $berita->delete();

        $batch = TulisUlangAiBatch::create([
            'status' => TulisUlangAiBatch::STATUS_MENUNGGU,
            'asal' => 'manual',
            'pengguna_id' => $this->admin()->id,
            'berita_ids' => [(string) $berita->id],
            'total' => 1,
            'diproses' => 0,
            'berhasil' => 0,
            'gagal' => 0,
            'gaya_bahasa' => 'jurnalistik',
            'gaya_judul' => 'jurnalistik',
            'gaya_isi' => 'jurnalistik',
        ]);

        (new ProsesTulisUlangAi((string) $batch->id))->handle();

        $batch->refresh();
        $this->assertSame(TulisUlangAiBatch::STATUS_SELESAI, $batch->status);
        $this->assertSame(1, (int) $batch->gagal);
        $this->assertSame(1, (int) $batch->diproses);

        $entri = collect($batch->log)->first();
        $this->assertNotNull($entri);
        $this->assertSame('gagal', $entri['status'] ?? null);
        $this->assertStringContainsString('sampah', (string) ($entri['pesan'] ?? ''));

        // Naskah di sampah tidak berubah dan tidak dimunculkan kembali.
        $this->assertTrue($berita->refresh()->trashed());
        $this->assertSame(0, Berita::query()->whereKey($berita->id)->count());
    }

    public function test_antrean_rewrite_memakai_tabel_item_sinkron_bukan_batch_lama(): void
    {
        config(['queue.default' => 'database']);
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');

        $this->fakeEndpoint('https://example.com/api/articles', [
            $this->itemJson(1, [
                'content' => '<p>' . str_repeat('Paragraf berita eksternal yang cukup panjang untuk rewrite. ', 4) . '</p>',
            ]),
        ]);

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($this->sumber(['auto_rewrite' => true]));

        $this->assertSame(1, (int) $batch->rewrite_dijadwalkan);
        $this->assertSame(BeritaSinkronItem::REWRITE_DIJADWALKAN, BeritaSinkronItem::query()->firstOrFail()->status_rewrite);
        $this->assertSame(1, TulisUlangItemSinkron::query()->count());
        $this->assertSame(0, (int) DB::table('tulis_ulang_ai_batch')->count());
        $this->assertSame(1, DB::table('jobs')->count());
    }
}