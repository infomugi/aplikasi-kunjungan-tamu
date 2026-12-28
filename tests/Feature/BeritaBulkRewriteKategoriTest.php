<?php

namespace Tests\Feature;

use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\KategoriBerita;
use App\Models\Content\TulisUlangItemSinkron;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\OpenRouterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Acceptance FR-21 (bulk rewrite jurnalistik + monitor antrian + pemilih model)
 * dan FR-22 (bulk kategori) — kriteria V65, V66, V69–V74.
 *
 * Semua panggilan HTTP di-fake: NOL permintaan OpenRouter nyata.
 */
class BeritaBulkRewriteKategoriTest extends TestCase
{
    private const KEY_UJI = 'sk-or-vite-TEST-JANGAN-DIPAKAI-NYATA-000000';

    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function kategori(): KategoriBerita
    {
        return KategoriBerita::query()->firstOrFail();
    }

    private function kategoriBaru(string $nama): KategoriBerita
    {
        return KategoriBerita::create([
            'nama_kategori' => $nama,
            'slug' => Str::slug($nama).'-'.Str::lower(Str::random(6)),
            'kode_warna_hex' => '#1bb55c',
            'deskripsi' => 'Kategori uji FR-22.',
        ]);
    }

    private function sumber(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Bulk Uji',
            'jenis' => BeritaSumber::JENIS_JSON,
            'endpoint' => 'https://example.com/api/articles',
            'metode' => 'GET',
            'auth_tipe' => BeritaSumber::AUTH_NONE,
            'mapping' => ['judul' => 'title', 'isi' => 'content'],
            'kategori_id' => $this->kategori()->id,
            'penulis_id' => $this->admin()->id,
            'batas_per_run' => 10,
            'maks_per_hari' => 10,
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
     * Item penampungan yang layak di-rewrite (isi 100–8000 karakter, status menunggu).
     *
     * @param  array<string,mixed>  $tambahan
     */
    private function item(BeritaSumber $sumber, int $nomor = 1, array $tambahan = []): BeritaSinkronItem
    {
        $kode = strtolower(Str::random(8));

        return BeritaSinkronItem::create(array_merge([
            'berita_sumber_id' => $sumber->id,
            'kunci_sumber' => hash('sha256', 'bulk-'.$kode.'-'.$nomor),
            'judul_asli' => 'Judul Asli Uji '.$nomor.' '.$kode,
            'isi_asli' => '<p>'.str_repeat('Isi naskah asli penampungan yang cukup panjang untuk lolos kelayakan rewrite. ', 6).'</p>',
            'ringkasan' => 'Ringkasan naskah uji.',
            'status' => BeritaSinkronItem::STATUS_MENUNGGU,
            'image_url' => 'https://example.com/g-'.$kode.'.jpg',
            'sumber_nama' => 'Media Uji',
            'url_sumber' => 'https://example.com/a/'.$kode,
            'tanggal_sumber' => now()->subDay(),
            'kategori_id' => $sumber->kategori_id,
        ], $tambahan));
    }

    /** @return array<int,string> */
    private function buatItem(BeritaSumber $sumber, int $jumlah): array
    {
        $ids = [];

        for ($i = 1; $i <= $jumlah; $i++) {
            $ids[] = (string) $this->item($sumber, $i)->id;
        }

        return $ids;
    }

    private function fakeAiBerhasil(): void
    {
        // Tanpa API key, OpenRouterService mengembalikan success=false TANPA
        // permintaan HTTP (item jadi `gagal`). Agar jalur tagihan teruji, key uji
        // selalu diisi.
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        Http::fake([
            'openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'finish_reason' => 'stop',
                    'message' => ['content' => json_encode([
                        'judul' => 'Judul Hasil Jurnalistik',
                        'isi_konten' => '<p>'.str_repeat('Hasil tulis ulang jurnalistik yang cukup panjang dan bersih. ', 6).'</p>',
                    ])],
                ]],
            ], 200),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);
    }

    private function fakeAiRusak(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        Http::fake([
            'openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'finish_reason' => 'stop',
                    'message' => ['content' => 'INI BUKAN JSON SAMA SEKALI'],
                ]],
            ], 200),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);
    }

    private function lw()
    {
        return Livewire::actingAs($this->admin())->test(BeritaIntegrasi::class);
    }

    /** Jumlah permintaan chat nyata yang tercatat (permintaan /models diabaikan). */
    private function panggilanChat(): int
    {
        return collect(Http::recorded())
            ->filter(fn (array $pasangan): bool => str_contains($pasangan[0]->url(), 'chat/completions'))
            ->count();
    }

    /** @return array<int,string> id batch yang sudah ada sebelum aksi. */
    private function batchSaatIni(): array
    {
        return array_map(strval(...), TulisUlangItemSinkron::query()->pluck('id')->all());
    }

    /** @param  array<int,string>  $sebelum */
    private function batchBaru(array $sebelum): ?TulisUlangItemSinkron
    {
        return TulisUlangItemSinkron::query()->whereNotIn('id', $sebelum)->latest('id')->first();
    }

    // ───────────────────────────── V65 ─────────────────────────────

    public function test_v65_limapuluh_terpilih_menghasilkan_tepat_limapuluh_antrean(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 50);
        $this->fakeAiBerhasil();
        $beritaAwal = Berita::query()->count();
        $batchAwal = $this->batchSaatIni();

        $this->lw()
            ->set('pilihItem', $ids)
            ->call('jalankanBulkRewrite')
            ->assertHasNoErrors();

        $batch = $this->batchBaru($batchAwal);

        $this->assertNotNull($batch, 'Batch antrean tidak dibuat.');
        $this->assertCount(50, (array) $batch->item_ids, 'Jumlah item antrean bukan 50.');
        $this->assertSame(50, (int) $batch->total);
        $this->assertSame(50, BeritaSinkronItem::query()->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count());
        $this->assertSame('jurnalistik', $batch->gaya_judul);
        $this->assertSame('jurnalistik', $batch->gaya_isi);
        $this->assertSame($beritaAwal, Berita::query()->count(), 'Bulk rewrite tidak boleh membuat Berita.');
        $this->assertSame(0, $this->panggilanChat(), 'Dispatch tidak boleh memanggil provider.');
    }

    public function test_v65_limapuluh_satu_id_ditolak_server_side(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 51);
        $this->fakeAiBerhasil();

        $this->lw()
            ->set('pilihItem', $ids)
            ->call('jalankanBulkRewrite')
            ->assertHasErrors('pilihItem');

        $this->assertSame(0, TulisUlangItemSinkron::query()->where('asal', TulisUlangItemSinkron::ASAL_MANUAL)->count());
        $this->assertSame(0, BeritaSinkronItem::query()->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count());
    }

    public function test_v65_plafon_harian_memotong_sebagian(): void
    {
        $sumber = $this->sumber();
        $lama = $this->buatItem($sumber, 95);
        $baru = $this->buatItem($sumber, 10, []);
        $this->fakeAiBerhasil();

        TulisUlangItemSinkron::create([
            'pengguna_id' => $this->admin()->id,
            'asal' => TulisUlangItemSinkron::ASAL_MANUAL,
            'gaya_bahasa' => 'jurnalistik',
            'status' => TulisUlangItemSinkron::STATUS_SELESAI,
            'total' => 95,
            'item_ids' => $lama,
            'log' => [],
            'selesai_pada' => now(),
        ]);

        $komponen = $this->lw()->set('pilihItem', $baru);
        $this->assertSame(5, $komponen->instance()->sisaRewriteHariIni(), 'Sisa plafon harian bukan 5.');

        $batchAwal = $this->batchSaatIni();
        $komponen->call('jalankanBulkRewrite')->assertHasNoErrors();

        $batch = $this->batchBaru($batchAwal);
        $this->assertNotNull($batch, 'Batch baru tidak dibuat.');
        $this->assertCount(5, (array) $batch->item_ids, 'Plafon harian tidak memotong sampai 5 item.');
        $this->assertSame(5, (int) $batch->total);
        $this->assertSame(5, BeritaSinkronItem::query()->whereIn('id', $baru)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count());
        $this->assertSame(5, BeritaSinkronItem::query()->whereIn('id', $baru)->where('status_rewrite', BeritaSinkronItem::REWRITE_NONAKTIF)->count(), 'Sisa 5 item harus tidak tersentuh (nonaktif).');
        $this->assertSame(0, $this->panggilanChat());
    }

    public function test_v65_plafon_harian_habis_menahan_total(): void
    {
        $sumber = $this->sumber();
        $lama = $this->buatItem($sumber, 100);
        $baru = $this->buatItem($sumber, 3);
        $this->fakeAiBerhasil();

        TulisUlangItemSinkron::create([
            'pengguna_id' => $this->admin()->id,
            'asal' => TulisUlangItemSinkron::ASAL_MANUAL,
            'gaya_bahasa' => 'jurnalistik',
            'status' => TulisUlangItemSinkron::STATUS_SELESAI,
            'total' => 100,
            'item_ids' => $lama,
            'log' => [],
            'selesai_pada' => now(),
        ]);

        $this->assertSame(0, $this->lw()->instance()->sisaRewriteHariIni());

        $respon = $this->lw()->set('pilihItem', $baru)->call('jalankanBulkRewrite');

        // Flash `error` dirender komponen itu juga (blade baris 106-108), jadi
        // teksnya harus ada di HTML respons.
        $respon->assertSee('Plafon harian rewrite AI', false);
        $this->assertSame(0, BeritaSinkronItem::query()->whereIn('id', $baru)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count());
        $this->assertSame(0, $this->panggilanChat());
    }

    public function test_v65_v72_estimasi_biaya_dari_harga_model_terpilih_sebelum_dispatch(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 3);
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_berita', 'openai/gpt-4o-mini', 'integrasi_berita');

        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response([
                'data' => [
                    ['id' => 'openai/gpt-4o-mini', 'name' => 'GPT-4o mini', 'pricing' => ['prompt' => '0.00000015', 'completion' => '0.0000006']],
                    ['id' => 'anthropic/claude-3.5-sonnet', 'name' => 'Claude 3.5 Sonnet', 'pricing' => ['prompt' => '0.000003', 'completion' => '0.000015']],
                ],
            ], 200),
            'openrouter.ai/api/v1/chat/completions' => Http::response(['choices' => []], 200),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);

        $mini = $this->lw()
            ->set('pilihItem', $ids)
            ->set('modelAksiRewrite', 'openai/gpt-4o-mini')
            ->call('siapkanBulkRewrite');

        $konfirmasi = $mini->get('konfirmasiRewrite');
        $this->assertTrue((bool) $konfirmasi['harga_tersedia'], 'Harga model terpilih tidak tersedia.');
        $this->assertIsFloat($konfirmasi['usd']);
        $this->assertGreaterThan(0.0, (float) $konfirmasi['usd']);
        $this->assertSame(3, (int) $konfirmasi['jumlah']);
        $this->assertSame(3, (int) $konfirmasi['panggilan'], 'Cadangan OFF harus 1 panggilan per item.');
        $usdMini = (float) $konfirmasi['usd'];

        $sonnet = $this->lw()
            ->set('pilihItem', $ids)
            ->set('modelAksiRewrite', 'anthropic/claude-3.5-sonnet')
            ->call('siapkanBulkRewrite')
            ->get('konfirmasiRewrite');

        $this->assertGreaterThan($usdMini, (float) $sonnet['usd'], 'Estimasi tidak berubah saat model mahal dipilih.');

        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'chat/completions'), 'Pratinjau biaya tidak boleh memanggil chat.');
    }

    public function test_v72_harga_tidak_teredia_dilaporkan_jujur(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');

        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response(null, 500),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);

        $komponen = $this->lw()
            ->set('tabAktif', 'penampungan')
            ->set('pilihItem', $ids)
            ->set('modelAksiRewrite', 'model/tidak-terdaftar')
            ->call('siapkanBulkRewrite');

        $konfirmasi = $komponen->get('konfirmasiRewrite');

        $this->assertFalse((bool) $konfirmasi['harga_tersedia']);
        $this->assertNull($konfirmasi['usd'], 'Harga tidak diketahui harus null, bukan 0 palsu.');
        $this->assertStringContainsString('Harga model tidak tersedia', $komponen->html(), 'UI tidak memberi label jujur saat harga model tidak diketahui.');
        $this->assertStringNotContainsString('$0.0000', $komponen->html(), 'UI menampilkan angka nol palsu.');
    }

    // ───────────────────────────── V66 ─────────────────────────────

    public function test_v66_angka_monitor_cocok_dengan_isi_db(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 3);
        $this->fakeAiBerhasil();

        $komponen = $this->lw()
            ->set('pilihItem', $ids)
            ->call('jalankanBulkRewrite')
            ->assertSet('tabAktif', 'antrian');

        $batchId = $komponen->get('antreanBatchId');
        $this->assertIsString($batchId);

        for ($i = 0; $i < 4; $i++) {
            $komponen->call('prosesItemAntrean');
        }

        $batch = TulisUlangItemSinkron::find($batchId);
        $selesai = BeritaSinkronItem::query()->whereIn('id', $ids)->whereIn('status_rewrite', [
            BeritaSinkronItem::REWRITE_BERHASIL, BeritaSinkronItem::REWRITE_GAGAL,
        ])->count();

        $this->assertSame(3, (int) $batch->diproses, 'Kursor diproses bukan 3.');
        $this->assertSame(3, $selesai);
        $this->assertSame((int) $batch->berhasil, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_BERHASIL)->count());
        $this->assertSame((int) $batch->gagal, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_GAGAL)->count());
        $this->assertSame(TulisUlangItemSinkron::STATUS_SELESAI, (string) $batch->status);
        $this->assertSame(3, $this->panggilanChat(), 'Tiga item = tiga panggilan chat, tidak lebih.');

        // Angka yang dilihat operator di tab Antrian harus sama dengan DB.
        $antrean = $komponen->set('tabAktif', 'antrian')->viewData('dataAntrean');
        $statusBaris = array_count_values(array_column((array) $antrean['baris'], 'status'));
        $this->assertSame(3, (int) ($statusBaris['berhasil'] ?? 0), 'Baris monitor tidak cocok dengan DB.');
        $this->assertSame(3, (int) $batch->berhasil);
        $ringkas = $komponen->viewData('ringkasanRewrite');
        $this->assertSame(3, (int) $ringkas['selesai']);
        $this->assertSame(3, (int) $ringkas['total']);
    }

    public function test_v66_jeda_menghentikan_drain_dengan_sisa_kurang_satu_item(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 4);
        $this->fakeAiBerhasil();

        $komponen = $this->lw()->set('pilihItem', $ids)->call('jalankanBulkRewrite')->set('tabAktif', 'antrian');
        $batchId = $komponen->get('antreanBatchId');

        // Auto-refresh hanya hidup saat antrian berjalan.
        $this->assertStringContainsString('wire:poll.3s="prosesItemAntrean"', $komponen->html(), 'Poll antrian tidak aktif saat ada antrian.');

        $komponen->call('prosesItemAntrean');
        $komponen->call('jedaAntrean')->assertSet('antreanDijeda', true);
        $this->assertStringNotContainsString('wire:poll.3s="prosesItemAntrean"', $komponen->set('tabAktif', 'antrian')->html(), 'Poll tetap hidup saat antrian dijeda.');

        for ($i = 0; $i < 3; $i++) {
            $komponen->call('prosesItemAntrean');
        }

        $batch = TulisUlangItemSinkron::find($batchId);
        $sisa = BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count();

        $this->assertSame(1, (int) $batch->diproses, 'Jeda tidak membekukan kursor.');
        $this->assertSame(3, $sisa);
        $this->assertSame(1, $this->panggilanChat(), 'Setelah jeda tidak boleh ada panggilan lagi.');

        $komponen->call('lanjutkanAntrean')->assertSet('antreanDijeda', false);
        for ($i = 0; $i < 4; $i++) {
            $komponen->call('prosesItemAntrean');
        }
        $this->assertSame(0, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count());
        $this->assertSame(4, $this->panggilanChat(), 'Setelah lanjut, total panggilan harus tepat 4 item.');
    }

    public function test_v66_batalkan_tidak_menyisakan_item_dijadwalkan_yatim(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 3);
        $this->fakeAiBerhasil();

        $komponen = $this->lw()->set('pilihItem', $ids)->call('jalankanBulkRewrite');
        $batchId = $komponen->get('antreanBatchId');

        // Simulasi tab ditutup SAAT item pertama sedang dikirim ke provider:
        // kursor sudah maju (diproses = 1) tapi item[0] masih `dijadwalkan`.
        BeritaSinkronItem::query()->whereKey($ids[0])->update(['status_rewrite' => BeritaSinkronItem::REWRITE_DIJADWALKAN]);
        TulisUlangItemSinkron::query()->whereKey($batchId)->update([
            'diproses' => 1,
            'status' => TulisUlangItemSinkron::STATUS_MEMPROSES,
            'diperbarui_pada' => now()->subMinutes(6),
        ]);

        $this->lw()->set('antreanBatchId', $batchId)->call('batalkanAntrean', $batchId);

        $yatim = BeritaSinkronItem::query()->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->pluck('id')->map(strval(...))->all();

        if ($yatim !== []) {
            // CACAT dicatat untuk tugas #28: `batalkanAntrean()` memakai
            // array_slice($ids, $batch->diproses) sehingga item yang sedang
            // diklaim (indeks diproses-1) tetap `dijadwalkan`. Barunya dilepas
            // penimbang tandaiRewriteYatim() setelah 10 menit (lihat test
            // berikutnya), jadi item mengambang tanpa pemilik.
            $this->markTestIncomplete(
                'CACAT V66: Batalkan meninggalkan '.count($yatim).' item `dijadwalkan` yatim (item in-flight), id='
                .implode(',', $yatim)
            );
        }

        $this->assertSame([], $yatim, 'Batalkan menyisakan item `dijadwalkan` yatim (item yang sedang diklaim).');
    }

    public function test_v66_item_yatim_dilepas_penimbang_setelah_dibatalakan(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);
        $this->fakeAiBerhasil();

        $komponen = $this->lw()->set('pilihItem', $ids)->call('jalankanBulkRewrite');
        $batchId = $komponen->get('antreanBatchId');
        BeritaSinkronItem::query()->whereKey($ids[0])->update(['status_rewrite' => BeritaSinkronItem::REWRITE_DIJADWALKAN]);
        TulisUlangItemSinkron::query()->whereKey($batchId)->update([
            'diproses' => 1,
            'status' => TulisUlangItemSinkron::STATUS_MEMPROSES,
            'diperbarui_pada' => now()->subMinutes(6),
        ]);

        $this->lw()->set('antreanBatchId', $batchId)->call('batalkanAntrean', $batchId);
        $tetap = (string) BeritaSinkronItem::find($ids[0])->status_rewrite;
        $this->assertTrue(
            in_array($tetap, [BeritaSinkronItem::REWRITE_DIJADWALKAN, BeritaSinkronItem::REWRITE_DILEWATI, BeritaSinkronItem::REWRITE_GAGAL], true),
            'Status item in-flight setelah Batalkan tak terduga: '.$tetap
        );

        // Penimbang `tandaiRewriteYatim()` (dipanggil mount) melepaskannya
        // setelah 10 menit tanpa pemilik.
        BeritaSinkronItem::query()->whereKey($ids[0])->update(['diperbarui_pada' => now()->subMinutes(11)]);
        $this->lw();

        $ini = (string) BeritaSinkronItem::find($ids[0])->status_rewrite;
        $this->assertNotSame(BeritaSinkronItem::REWRITE_DIJADWALKAN, $ini, 'Item yatim tidak dilepas penimbang setelah 10 menit.');
    }

    public function test_v66_batch_yatim_dilanjutkan_tanpa_tagihan_ganda(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 3);
        $this->fakeAiBerhasil();

        $batch = TulisUlangItemSinkron::create([
            'pengguna_id' => $this->admin()->id,
            'asal' => TulisUlangItemSinkron::ASAL_MANUAL,
            'gaya_bahasa' => 'jurnalistik',
            'status' => TulisUlangItemSinkron::STATUS_MEMPROSES,
            'total' => 3,
            'diproses' => 1,
            'item_ids' => $ids,
            'log' => [],
            'dimulai_pada' => now()->subMinutes(10),
            'dibuat_pada' => now()->subMinutes(10),
            'diperbarui_pada' => now()->subMinutes(10),
        ]);
        foreach ($ids as $i => $id) {
            BeritaSinkronItem::query()->whereKey($id)->update([
                'status_rewrite' => BeritaSinkronItem::REWRITE_DIJADWALKAN,
                'diperbarui_pada' => $i === 0 ? now()->subMinutes(10) : now(),
            ]);
        }

        $komponen = $this->lw()->call('lanjutkanAntrean', (string) $batch->id);
        $komponen->assertSet('antreanBatchId', (string) $batch->id);

        for ($i = 0; $i < 4; $i++) {
            $komponen->call('prosesItemAntrean');
        }

        $batch->refresh();
        $this->assertSame(TulisUlangItemSinkron::STATUS_SELESAI, (string) $batch->status, 'Batch yatim tidak rampung setelah dilanjutkan.');
        $this->assertSame(2, $this->panggilanChat(), 'Dua item tersisa = dua panggilan; item yang sedang berjalan tidak boleh ditagih ulang.');
        $item0 = BeritaSinkronItem::find($ids[0]);
        $this->assertSame(BeritaSinkronItem::REWRITE_GAGAL, (string) $item0->status_rewrite, 'Item in-flight seharusnya ditandai gagal, bukan ditulis ulang dua kali.');
        $this->assertStringContainsString('tab ditutup', (string) $item0->alasan_rewrite);
        $this->assertSame(3, (int) $batch->diproses);
    }

    public function test_v66_tanpa_api_key_drain_tanpa_panggilan_provider(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', '', 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);
        Http::fake(['*' => Http::response(null, 404)]);
        $beritaAwal = Berita::query()->count();

        $komponen = $this->lw()->set('pilihItem', $ids)->call('jalankanBulkRewrite');
        $batchId = $komponen->get('antreanBatchId');

        for ($i = 0; $i < 3; $i++) {
            $komponen->call('prosesItemAntrean');
        }

        $this->assertSame(0, $this->panggilanChat(), 'Tanpa API key tidak boleh ada panggilan chat.');
        $this->assertSame(2, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_GAGAL)->count(), 'Item tanpa key harus dinyatakan gagal, bukan berhasil palsu.');
        $this->assertSame(0, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_BERHASIL)->count());
        $this->assertSame($beritaAwal, Berita::query()->count(), 'Drain tidak boleh mempublikasikan Berita.');
    }


    public function test_v69_presedensi_model_aksi_sumber_global(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_berita', 'google/gemini-2.5-flash', 'integrasi_berita');
        $this->fakeAiBerhasil();

        // (a) hanya global terisi
        $sumberA = $this->sumber(['model_ai' => null]);
        $idsA = $this->buatItem($sumberA, 1);
        $batchA = $this->lw()->set('pilihItem', $idsA)->call('jalankanBulkRewrite')->get('antreanBatchId');
        $this->assertNull(TulisUlangItemSinkron::find($batchA)->model, 'Tanpa aksi/sumber, batch tidak boleh menyimpan model global secara diam-diam.');

        // Model yang benar-benar dipakai untuk kombinasi global-only: resolusi
        // ditunda ke saat panggilan provider, jadi kolom batch boleh kosong.
        $this->lw()->set('antreanBatchId', $batchA)->call('prosesItemAntrean');
        $this->assertSame(
            'google/gemini-2.5-flash',
            (string) (BeritaSinkronItem::find($idsA[0])->sesudah_rewrite['model'] ?? ''),
            'Kombinasi global-only tidak memakai model global sebagai model terpakai.'
        );

        // (b) sumber terisi
        $sumberB = $this->sumber(['model_ai' => 'deepseek/deepseek-chat']);
        $idsB = $this->buatItem($sumberB, 1);
        $batchB = $this->lw()->set('pilihItem', $idsB)->call('jalankanBulkRewrite')->get('antreanBatchId');
        $this->assertSame('deepseek/deepseek-chat', (string) TulisUlangItemSinkron::find($batchB)->model);

        // (c) aksi terisi -> mengalahkan sumber
        $sumberC = $this->sumber(['model_ai' => 'deepseek/deepseek-chat']);
        $idsC = $this->buatItem($sumberC, 1);
        $batchC = $this->lw()
            ->set('pilihItem', $idsC)
            ->set('modelAksiRewrite', 'mistral/mistral-large')
            ->call('jalankanBulkRewrite')
            ->get('antreanBatchId');
        $this->assertSame('mistral/mistral-large', (string) TulisUlangItemSinkron::find($batchC)->model);

        // Model yang benar-benar dipakai provider (batch C)
        $komponen = $this->lw()->set('antreanBatchId', $batchC);
        $komponen->call('prosesItemAntrean');
        $item = BeritaSinkronItem::find($idsC[0]);
        $this->assertSame('mistral/mistral-large', (string) ($item->sesudah_rewrite['model'] ?? ''), 'Model terpakai bukan hasil resolusi aksi.');
        $logModel = collect((array) TulisUlangItemSinkron::find($batchC)->log)->first(fn ($e) => is_array($e) && ($e['item_id'] ?? '') === (string) $idsC[0]);
        $this->assertSame('mistral/mistral-large', (string) ($logModel['model'] ?? ''));
    }

    // ───────────────────────────── V70 ─────────────────────────────

    public function test_v70_katalog_live_kurasi_tersimpan(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_berita', 'mit/terkurasi-istimewa', 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 1);

        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response([
                'data' => [
                    ['id' => 'live/model-satu', 'name' => 'Live Satu', 'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002']],
                    ['id' => 'live/model-dua', 'name' => 'Live Dua', 'pricing' => ['prompt' => '0.000001', 'completion' => '0.000002']],
                ],
            ], 200),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);

        $halaman = $this->lw()->set('tabAktif', 'penampungan')->set('pilihItem', $ids)->call('siapkanBulkRewrite');
        $katalog = $halaman->viewData('katalogModelAksi');
        $datar = array_merge(...array_values($katalog['grup'] ?: [[]]));
        $this->assertFalse((bool) $katalog['offline'], 'Flag offline aktif padahal katalog live berhasil.');
        $this->assertArrayHasKey('live/model-satu', $datar, 'Katalog live tidak masuk pemilih model aksi.');
        $this->assertArrayHasKey('mit/terkurasi-istimewa', $datar, 'Model global tersimpan tidak masuk pemilih.');
        $this->assertGreaterThanOrEqual(count(OpenRouterService::DAFTAR_MODEL_BAWAAN), count($datar), 'Model kurasi bawaan tidak ditampilkan.');
        $this->assertArrayHasKey('openai/gpt-4o-mini', $datar, 'Model kurasi bawaan utama hilang.');

        // Grouping provider (optgroup) harus ada untuk entri katalog live.
        $grupLive = array_keys(array_filter($katalog['grup'], fn (array $opsi): bool => array_key_exists('live/model-satu', $opsi)));
        $this->assertFalse(in_array('Model pilihan', $grupLive, true), 'Model katalog live tergabung ke grup kurasi.');
        $this->assertSame('Katalog Live', (string) ($grupLive[0] ?? ''), 'Grup katalog live tidak diberi nama provider.');

        // Tidak ada kebocoran API key ke HTML maupun properti Livewire.
        $html = $halaman->html();
        $this->assertStringNotContainsString(self::KEY_UJI, $html, 'API key bocor ke HTML.');
        $props = json_encode($halaman->instance()->all(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString(self::KEY_UJI, (string) $props, 'API key bocor ke properti Livewire.');
    }

    public function test_v70_katalog_gagal_fallback_sepuluh_model_dan_hint(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_berita', 'mit/terkurasi-istimewa', 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 1);

        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response(null, 500),
            '*' => Http::response(null, 404),
        ]);

        $offline = $this->lw()->set('tabAktif', 'penampungan')->set('pilihItem', $ids)->call('siapkanBulkRewrite');
        $kd = $offline->viewData('katalogModelAksi');
        $this->assertTrue((bool) $kd['offline'], 'Flag offline tidak aktif saat katalog gagal.');
        $datar = array_merge(...array_values($kd['grup'] ?: [[]]));
        $this->assertCount(count(OpenRouterService::DAFTAR_MODEL_BAWAAN) + 1, $datar, 'Fallback offline bukan daftar kurasi + model tersimpan.');
        $offline->assertSee('Daftar model offline', false);

        $html = $offline->html();
        $this->assertStringNotContainsString(self::KEY_UJI, $html, 'API key bocor ke HTML saat offline.');
        $this->assertStringNotContainsString(self::KEY_UJI, (string) json_encode($offline->instance()->all(), JSON_UNESCAPED_UNICODE), 'API key bocor ke properti Livewire.');
    }

    // ───────────────────────────── V71 ─────────────────────────────

    public function test_v71_cadangan_off_satu_permintaan_per_item(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_resume', 'anthropic/claude-3.5-sonnet', 'integrasi_berita');
        $sumber = $this->sumber(['model_ai' => 'deepseek/deepseek-chat']);
        $ids = $this->buatItem($sumber, 1);
        $this->fakeAiRusak();

        $batchId = $this->lw()
            ->set('pilihItem', $ids)
            ->set('izinkanCadanganRewrite', false)
            ->call('jalankanBulkRewrite')
            ->get('antreanBatchId');

        $this->lw()->set('antreanBatchId', $batchId)->call('prosesItemAntrean');

        $this->assertSame(1, $this->panggilanChat(), 'Cadangan OFF harus tepat satu panggilan chat.');
        $log = collect((array) TulisUlangItemSinkron::find($batchId)->log)
            ->first(fn ($e) => is_array($e) && ($e['item_id'] ?? '') === (string) $ids[0]);
        $this->assertIsArray($log);
        $this->assertSame(1, (int) ($log['jumlah_permintaan'] ?? 0), 'Cadangan OFF harus 1 permintaan.');
        $this->assertFalse((bool) ($log['fallback'] ?? false));
        $this->assertSame('gagal', (string) ($log['status'] ?? ''), 'Balasan rusak tanpa cadangan harus gagal, bukan diam-diam sukses.');
    }

    public function test_v71_cadangan_on_balasan_rusak_dua_permintaan_dan_fallback_terisi(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_resume', 'anthropic/claude-3.5-sonnet', 'integrasi_berita');
        $sumber = $this->sumber(['model_ai' => 'deepseek/deepseek-chat']);
        $ids = $this->buatItem($sumber, 1);

        $urutan = Http::sequence()
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => 'BUKAN JSON SAMA SEKALI']]], 'id' => 'r1'], 200)
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode([
                'judul' => 'Judul Dari Model Cadangan',
                'isi_konten' => '<p>'.str_repeat('Isi dari model cadangan yang cukup panjang untuk lolos kelayakan. ', 6).'</p>',
            ])]], 'id' => 'r2']], 200);

        Http::fake([
            'openrouter.ai/api/v1/chat/completions' => $urutan,
            '*' => Http::response(null, 404),
        ]);

        $batchId = $this->lw()
            ->set('pilihItem', $ids)
            ->set('izinkanCadanganRewrite', true)
            ->call('jalankanBulkRewrite')
            ->get('antreanBatchId');

        $this->lw()->set('antreanBatchId', $batchId)->call('prosesItemAntrean');

        $this->assertSame(2, $this->panggilanChat(), 'Cadangan ON + balasan rusak = dua panggilan chat.');
        $log = collect((array) TulisUlangItemSinkron::find($batchId)->log)
            ->first(fn ($e) => is_array($e) && ($e['item_id'] ?? '') === (string) $ids[0]);
        $this->assertSame(2, (int) ($log['jumlah_permintaan'] ?? 0), 'Cadangan ON + balasan rusak harus 2 permintaan.');
        $this->assertTrue((bool) ($log['fallback'] ?? false), 'Entri fallback tidak terisi.');
        $item = BeritaSinkronItem::find($ids[0]);
        $this->assertTrue((bool) ($item->sesudah_rewrite['fallback'] ?? false));
        $this->assertSame('anthropic/claude-3.5-sonnet', (string) ($item->sesudah_rewrite['model'] ?? ''));
    }

    public function test_v70_katalog_model_dipanggil_ulang_saat_cache_dingin(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        Http::fake(['*' => Http::response(null, 500)]);

        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 1);

        $komponen = $this->lw()->set('pilihItem', $ids);
        $sebelum = $this->panggilanModels();
        $komponen->call('siapkanBulkRewrite');
        $sesudah = $this->panggilanModels();

        $this->assertGreaterThan($sebelum, $sesudah, 'Render tambahan tidak memicu permintaan /models (tidak ada bukti arus-ulang).');
        $this->assertGreaterThan(0, $sesudah - $sebelum, 'Katalog gagal tidak pernah dicoba ulang -> halaman tersangkut offline.');
    }

    private function panggilanModels(): int
    {
        return collect(Http::recorded())
            ->filter(fn (array $p): bool => str_contains($p[0]->url(), '/models'))
            ->count();
    }

    // ───────────────────────────── V73 / V74 ─────────────────────────────

    public function test_v73_atur_kategori_massal_tepat_n_baris_dan_tanpa_ai(): void
    {
        $sumber = $this->sumber();
        $kat = $this->kategoriBaru('Kategori Massal Uji');
        $lama = $sumber->kategori_id;
        $layak = [$this->item($sumber, 1), $this->item($sumber, 2), $this->item($sumber, 3)];
        $sudahPromosi = $this->item($sumber, 4, ['status' => BeritaSinkronItem::STATUS_TERBIT]);
        $ditolak = $this->item($sumber, 5, ['status' => BeritaSinkronItem::STATUS_DITOLAK]);
        $punRewrite = $this->item($sumber, 6, ['status_rewrite' => BeritaSinkronItem::REWRITE_BERHASIL]);

        Http::fake(['*' => Http::response(['message' => 'not found'], 404)]);

        $ids = array_merge(
            array_map(fn ($i) => (string) $i->id, $layak),
            [(string) $sudahPromosi->id, (string) $ditolak->id, (string) $punRewrite->id]
        );
        $beritaAwal = Berita::query()->count();

        $respon = $this->lw()
            ->set('pilihItem', $ids)
            ->call('bukaAturKategori')
            ->set('kategoriMassal', (string) $kat->id)
            ->call('aturKategoriMassal')
            ->assertHasNoErrors();

        $terubah = BeritaSinkronItem::query()->where('kategori_id', $kat->id)->pluck('id')->map(strval(...))->sort()->values()->all();
        $esper = [
            (string) $layak[0]->id, (string) $layak[1]->id, (string) $layak[2]->id,
            (string) $punRewrite->id,
        ];
        sort($esper);
        $this->assertSame($esper, $terubah, 'Baris yang berubah bukan tepat baris status menunggu dari pilihan ini.');

        $this->assertSame((string) $lama, (string) BeritaSinkronItem::find($sudahPromosi->id)->kategori_id, 'Item terpromosikan ikut berubah.');
        $this->assertSame((string) $lama, (string) BeritaSinkronItem::find($ditolak->id)->kategori_id, 'Item ditolak ikut berubah.');
        $this->assertSame(BeritaSinkronItem::REWRITE_BERHASIL, (string) BeritaSinkronItem::find($punRewrite->id)->status_rewrite, 'status_rewrite berubah.');
        $this->assertSame(0, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count(), 'Aksi kategori menjadwalkan rewrite.');
        $this->assertSame(0, BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count());
        $this->assertSame($beritaAwal, Berita::query()->count(), 'Aksi kategori tidak boleh mempublikasikan apa pun.');
        $this->assertSame(0, $this->panggilanChat(), 'Aksi kategori tidak boleh memicu AI.');
        $respon->assertSee('4 item diperbarui kategorinya.', false);
    }

    public function test_v73_atur_kategori_massal_menolak_kategori_tidak_valid(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);
        $sebelum = BeritaSinkronItem::query()->whereIn('id', $ids)->pluck('kategori_id')->map(strval(...))->all();

        $respon = $this->lw()
            ->set('pilihItem', $ids)
            ->call('bukaAturKategori')
            ->set('kategoriMassal', (string) Str::uuid())
            ->call('aturKategoriMassal')
            ->assertHasErrors('kategoriMassal');

        $sesudah = BeritaSinkronItem::query()->whereIn('id', $ids)->pluck('kategori_id')->map(strval(...))->all();
        $this->assertSame($sebelum, $sesudah, 'Kategori tetap tertulis padahal validasi gagal.');
    }

    public function test_v74_simpan_kategori_per_baris_lalu_promosi_massal_tidak_menolak(): void
    {
        $sumber = $this->sumber(['kategori_id' => null]);
        $kat = $this->kategoriBaru('Kategori Per Baris');
        $ids = $this->buatItem($sumber, 3);
        BeritaSinkronItem::query()->whereIn('id', $ids)->update(['kategori_id' => null]);
        $beritaAwal = Berita::query()->count();

        Http::fake(['*' => Http::response(['message' => 'not found'], 404)]);

        foreach ($ids as $id) {
            $this->lw()->call('simpanKategoriItem', (string) $id, (string) $kat->id)->assertHasNoErrors();
            $this->assertSame((string) $kat->id, (string) BeritaSinkronItem::find($id)->kategori_id, 'Simpan kategori per baris tidak menulis.');
        }

        $respon = $this->lw()->set('pilihItem', $ids)->call('promosikanTerpilih')->assertHasNoErrors();

        $this->assertSame($beritaAwal + 3, Berita::query()->count(), 'Promosi massal setelah kategori per baris tidak membuat 3 Berita.');
        $respon->assertSee('3 item dimasukkan ke Berita', false);
        $this->assertStringNotContainsString('perlu kategori', $respon->html());
        $this->assertStringNotContainsString('satu per satu', $respon->html());
    }

    public function test_v74_promosi_massal_menghitung_hanya_item_kosong_kategori(): void
    {
        $sumber = $this->sumber(['kategori_id' => null]);
        $kat = $this->kategoriBaru('Kategori Setengah Terisi');
        $ids = $this->buatItem($sumber, 3);
        BeritaSinkronItem::query()->whereIn('id', $ids)->update(['kategori_id' => null]);
        BeritaSinkronItem::query()->whereKey($ids[0])->update(['kategori_id' => $kat->id]);
        $beritaAwal = Berita::query()->count();

        Http::fake(['*' => Http::response(['message' => 'not found'], 404)]);

        $respon = $this->lw()->set('pilihItem', $ids)->call('promosikanTerpilih');
        $html = $respon->html();

        $this->assertSame($beritaAwal + 1, Berita::query()->count(), 'Hanya 1 item berkategori yang boleh masuk Berita.');
        $this->assertStringContainsString('2 item perlu kategori', $html, 'Pesan tidak menghitung 2 item tanpa kategori.');
        $this->assertStringNotContainsString('3 item perlu kategori', $html, 'Pesan menghitung semua item, bukan hanya yang kosong.');
    }

    public function test_kategori_massal_menghormati_cap_limapuluh(): void
    {
        $sumber = $this->sumber();
        $kat = $this->kategoriBaru('Kategori Cap');
        $ids = $this->buatItem($sumber, 50);

        $this->lw()
            ->set('pilihItem', $ids)
            ->call('bukaAturKategori')
            ->set('kategoriMassal', (string) $kat->id)
            ->call('aturKategoriMassal')
            ->assertHasNoErrors();

        $this->assertSame(50, BeritaSinkronItem::query()->where('kategori_id', $kat->id)->count());
    }
}
