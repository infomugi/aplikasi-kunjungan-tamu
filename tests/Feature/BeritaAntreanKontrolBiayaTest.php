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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ronde perbaikan FR-21/FR-22 task #30 (PRD §36): kontrol antrian & akuntansi biaya.
 *
 * K-4  `dijeda` menjadi status di basis data, bukan state tab.
 * K-3  hasil panggilan yang terlambat datang tidak menimpa perintah operator.
 * K-5  estimasi biaya memakai model efektif per item + pelipatan model cadangan.
 * M-6  penghitung batch dinaikkan atomik di sisi basis data.
 * M-8  teks UI tidak lagi menyuruh worker antrean untuk rewrite.
 * M-10 penimbang item yatim ikut bekerja saat tab dirender; label jujur.
 * M-11 plafon biaya tidak lagi muncul di `GET /api/v1/pengaturan`.
 *
 * NOL panggilan OpenRouter nyata: semua permintaan di-fake.
 */
class BeritaAntreanKontrolBiayaTest extends TestCase
{
    private const KEY_UJI = 'sk-or-vite-TEST-JANGAN-DIPAKAI-NYATA-000000';

    /** Naskah penampungan cukup panjang untuk lolos kelayakan rewrite. */
    private function isi(): string
    {
        return '<p>'. str_repeat('Isi naskah asli penampungan yang cukup panjang untuk lolos kelayakan rewrite. ', 6) .'</p>';
    }

    private function admin(): Pengguna
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function sumber(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Kontrol Uji',
            'jenis' => BeritaSumber::JENIS_JSON,
            'endpoint' => 'https://example.com/api/articles',
            'metode' => 'GET',
            'auth_tipe' => BeritaSumber::AUTH_NONE,
            'mapping' => ['judul' => 'title', 'isi' => 'content'],
            'kategori_id' => KategoriBerita::query()->firstOrFail()->id,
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

    /** @return array<int,string> */
    private function buatItem(BeritaSumber $sumber, int $jumlah): array
    {
        $ids = [];

        for ($i = 1; $i <= $jumlah; $i++) {
            $kode = strtolower(Str::random(8));

            $ids[] = (string) BeritaSinkronItem::create([
                'berita_sumber_id' => $sumber->id,
                'kunci_sumber' => hash('sha256', 'kontrol-'.$kode),
                'judul_asli' => 'Judul Kontrol '.$i.' '.$kode,
                'isi_asli' => $this->isi(),
                'ringkasan' => 'Ringkasan naskah uji.',
                'status' => BeritaSinkronItem::STATUS_MENUNGGU,
                'sumber_nama' => 'Media Uji',
                'url_sumber' => 'https://example.com/a/'.$kode,
                'tanggal_sumber' => now()->subDay(),
                'kategori_id' => $sumber->kategori_id,
            ])->id;
        }

        return $ids;
    }

    /** Batch manual ber-1 item dengan item sudah berlabel `dijadwalkan`. */
    private function batchSatuItem(BeritaSumber $sumber, string $itemId): TulisUlangItemSinkron
    {
        BeritaSinkronItem::query()->whereKey($itemId)->update([
            'status_rewrite' => BeritaSinkronItem::REWRITE_DIJADWALKAN,
            'alasan_rewrite' => null,
            'diperbarui_pada' => now(),
        ]);

        return TulisUlangItemSinkron::create([
            'pengguna_id' => $this->admin()->id,
            'sumber_id' => $sumber->id,
            'asal' => TulisUlangItemSinkron::ASAL_MANUAL,
            'gaya_bahasa' => 'jurnalistik',
            'gaya_judul' => 'jurnalistik',
            'gaya_isi' => 'jurnalistik',
            'status' => TulisUlangItemSinkron::STATUS_MEMPROSES,
            'total' => 1,
            'diproses' => 0,
            'item_ids' => [$itemId],
            'log' => [[
                'meta' => 'konfigurasi',
                'cadangan' => false,
                'model' => '',
                'estimasi_usd' => null,
                'karakter' => mb_strlen(strip_tags($this->isi())),
                'jumlah' => 1,
            ]],
            'dimulai_pada' => now(),
        ]);
    }

    private function lw()
    {
        return Livewire::actingAs($this->admin())->test(BeritaIntegrasi::class);
    }

    private function balasBerhasil(): array
    {
        return [
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => ['content' => json_encode([
                    'judul' => 'Judul Hasil Jurnalistik',
                    'isi_konten' => '<p>'. str_repeat('Hasil tulis ulang jurnalistik yang cukup panjang dan bersih. ', 6) .'</p>',
                ])],
            ]],
        ];
    }

    private function panggilAiBerhasil(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        Http::fake([
            'openrouter.ai/api/v1/chat/completions' => Http::response($this->balasBerhasil(), 200),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);
    }

    /** Jebakan: perintah operator masuk saat permintaan provider masih berjalan. */
    private function panggilAiSambil(callable $ketikaBerjalan): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        Http::fake([
            'openrouter.ai/api/v1/chat/completions' => function () use ($ketikaBerjalan) {
                $ketikaBerjalan();

                return Http::response($this->balasBerhasil(), 200);
            },
            '*' => Http::response(['message' => 'not found'], 404),
        ]);
    }

    private function panggilanChat(): int
    {
        return collect(Http::recorded())
            ->filter(fn (array $pasangan): bool => str_contains($pasangan[0]->url(), 'chat/completions'))
            ->count();
    }

    /** @return array<string,mixed>|null entri log untuk satu item */
    private function entriLog(TulisUlangItemSinkron $batch, string $itemId): ?array
    {
        foreach ((array) $batch->log as $entri) {
            if (is_array($entri) && (string) ($entri['item_id'] ?? '') === $itemId) {
                return $entri;
            }
        }

        return null;
    }

    // ─────────────────────────── K-4 ───────────────────────────

    public function test_k4_jeda_menjadi_status_basis_data_dan_drain_berhenti_setelah_halaman_dibuka_ulang(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 3);
        $this->panggilAiBerhasil();

        $komponen = $this->lw()
            ->set('tabAktif', 'penampungan')
            ->set('pilihItem', $ids)
            ->call('jalankanBulkRewrite')
            ->set('tabAktif', 'antrian');

        $batchId = (string) $komponen->get('antreanBatchId');
        $this->assertNotSame('', $batchId, 'Batch antrean tidak terbentuk.');

        $komponen->call('prosesItemAntrean');
        $this->assertSame(1, $this->panggilanChat(), 'Permintaan pertama seharusnya memproses satu item.');

        $komponen->call('jedaAntrean')->assertSet('antreanDijeda', true);

        $batch = TulisUlangItemSinkron::find($batchId);
        $this->assertSame(TulisUlangItemSinkron::STATUS_DIJEDA, (string) $batch->status, 'Jeda tidak ditulis ke basis data.');
        $this->assertSame(1, (int) $batch->diproses, 'Jeda menggeser kursor diproses.');
        $this->assertFalse($batch->sudahSelesai(), 'Batch dijeda tidak boleh dianggap selesai.');

        // Simulasi reload / tab lain: komponen baru, properti jeda defaulted false.
        Http::fake(['*' => Http::response(null, 404)]);

        $baru = $this->lw()->set('tabAktif', 'antrian');

        for ($i = 0; $i < 4; $i++) {
            $baru->call('prosesItemAntrean');
        }

        Http::assertNothingSent();
        $this->assertSame(0, $this->panggilanChat(), 'Batch `dijeda` masih memanggil provider setelah halaman dibuka ulang.');
        $this->assertStringNotContainsString('wire:poll.3s="prosesItemAntrean"', $baru->html(), 'Poll masih hidup saat batch dijeda.');

        $dataAntrean = $baru->viewData('dataAntrean');
        $this->assertTrue((bool) $dataAntrean['aktif'], 'Batch dijeda hilang dari pemantau antrian.');
        $this->assertTrue((bool) $dataAntrean['dijeda'], 'Sumber kebenaran jeda bukan status basis data.');

        $html = $baru->html();
        $this->assertStringContainsString('Dijeda', $html, 'Lencana Dijeda tidak dirender.');
        $this->assertStringContainsString('lanjutkanAntrean', $html, 'Tombol Lanjutkan tidak muncul setelah reload.');

        // Item sisa tetap milik batch: tidak dilepas, tidak ditandai.
        $this->assertSame(
            2,
            BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count(),
            'Jeda melepas item yang belum diproses.'
        );
        $this->assertSame(1, (int) TulisUlangItemSinkron::find($batchId)->diproses);
    }

    public function test_k4_lanjutkan_melanjutkan_kursor_tanpa_menulis_ulang_item_selesai(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 3);
        $this->panggilAiBerhasil();

        $komponen = $this->lw()->set('pilihItem', $ids)->call('jalankanBulkRewrite');
        $batchId = (string) $komponen->get('antreanBatchId');

        $komponen->call('prosesItemAntrean')->call('jedaAntrean');
        $this->assertSame(
            1,
            BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_BERHASIL)->count()
        );

        // Komponen baru = operator membuka ulang tab lalu menekan Lanjutkan.
        $baru = $this->lw()->set('tabAktif', 'antrian');
        $baru->call('lanjutkanAntrean', $batchId)->assertSet('antreanDijeda', false);

        $batch = TulisUlangItemSinkron::find($batchId);
        $this->assertSame(TulisUlangItemSinkron::STATUS_MEMPROSES, (string) $batch->status, 'Lanjutkan tidak mengembalikan status di basis data.');
        $this->assertSame(1, (int) $batch->diproses, 'Lanjutkan mereset kursor — item akan ditagih dua kali.');

        for ($i = 0; $i < 4; $i++) {
            $baru->call('prosesItemAntrean');
        }

        $this->assertSame(3, $this->panggilanChat(), 'Total panggilan harus tepat tiga untuk tiga item.');
        $this->assertSame(3, (int) TulisUlangItemSinkron::find($batchId)->diproses);
        $this->assertSame(TulisUlangItemSinkron::STATUS_SELESAI, (string) TulisUlangItemSinkron::find($batchId)->status);
        $this->assertSame(
            0,
            BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count()
        );
    }

    public function test_k4_batch_dijeda_tetap_ditemukan_monitor_dan_poll_tetap_mati(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);
        $this->panggilAiBerhasil();

        $batchId = (string) $this->lw()->set('pilihItem', $ids)->call('jalankanBulkRewrite')->get('antreanBatchId');
        TulisUlangItemSinkron::query()->whereKey($batchId)->update(['status' => TulisUlangItemSinkron::STATUS_DIJEDA]);

        // Tanpa properti antreanBatchId: query fallback harus menemukan batch dijeda.
        $halaman = $this->lw()->set('tabAktif', 'antrian');
        $dataAntrean = $halaman->viewData('dataAntrean');

        $this->assertTrue((bool) $dataAntrean['aktif'], 'Batch dijeda tidak ditemukan antreanBatchAktif().');
        $this->assertTrue((bool) $dataAntrean['dijeda']);
        $this->assertTrue((bool) $halaman->viewData('adaRewriteAktif'), 'Batch dijeda keluar dari adaRewriteAktif.');
        $this->assertStringNotContainsString('wire:poll.3s="prosesItemAntrean"', $halaman->html());
        $this->assertStringContainsString('Antrean dijeda — klik Lanjutkan untuk melanjutkan.', $halaman->html());
        $this->assertStringContainsString('Rewrite AI dijeda.', $halaman->set('tabAktif', 'penampungan')->html());
    }

    // ─────────────────────────── K-3 ───────────────────────────

    public function test_k3_batalkan_saat_panggilan_berjalan_membuang_hasil_tanpa_promosi(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');
        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_DRAFT]);
        $id = $this->buatItem($sumber, 1)[0];
        $batch = $this->batchSatuItem($sumber, $id);

        $beritaAwal = Berita::query()->count();

        $this->panggilAiSambil(function () use ($batch, $id): void {
            // Persis kerja batalkanAntrean(): batch dibatalkan + item in-flight dilepas.
            TulisUlangItemSinkron::query()->whereKey($batch->id)->update([
                'status' => TulisUlangItemSinkron::STATUS_DIBATALKAN,
                'pesan' => 'Dibatalkan operator. 0 item belum ditulis ulang.',
            ]);
            BeritaSinkronItem::query()->whereKey($id)->update([
                'status_rewrite' => BeritaSinkronItem::REWRITE_DILEWATI,
                'alasan_rewrite' => 'Dibatalkan operator saat item ini sedang berjalan; hasil rewrite tidak tersimpan.',
                'diperbarui_pada' => now(),
            ]);
        });

        $this->lw()->set('antreanBatchId', (string) $batch->id)->call('prosesItemAntrean');

        $item = BeritaSinkronItem::find($id);
        $this->assertSame(BeritaSinkronItem::REWRITE_DILEWATI, (string) $item->status_rewrite, 'Hasil batch dibatalkan menimpa perintah operator.');
        $this->assertNull($item->isi_hasil, 'Hasil rewrite tersimpan walau antrean dibatalkan.');
        $this->assertSame($beritaAwal, Berita::query()->count(), 'Item dari antrean dibatalkan ikut dipromosikan.');

        $batch->refresh();
        $entri = $this->entriLog($batch, (string) $id);
        $this->assertIsArray($entri, 'Hasil yang dibuang tidak dicatat di log batch.');
        $this->assertSame('dilewati', (string) ($entri['status'] ?? ''));
        $this->assertStringContainsString('hasil dibuang', strtolower((string) ($entri['pesan'] ?? '')));
        $this->assertSame(0, (int) $batch->berhasil, 'Penghitung berhasil naik untuk hasil yang dibuang.');
        $this->assertSame(TulisUlangItemSinkron::STATUS_DIBATALKAN, (string) $batch->status, 'Penulisan hasil menghidupkan batch dibatalkan.');
    }

    public function test_k3_kontrol_posisi_promosi_berjalan_saat_tidak_dibatalkan(): void
    {
        // Penjaga agar test K-3 di atas tidak hampa: sumber yang sama, tanpa
        // interupsi → hasil tersimpan DAN item terpromosi menjadi Berita draft.
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');
        $sumber = $this->sumber(['nama' => 'Sumber Kontrol Promosi', 'auto_publish' => BeritaSumber::PUBLISH_DRAFT]);
        $id = $this->buatItem($sumber, 1)[0];
        $batch = $this->batchSatuItem($sumber, $id);
        $beritaAwal = Berita::query()->count();

        $this->panggilAiBerhasil();
        $this->lw()->set('antreanBatchId', (string) $batch->id)->call('prosesItemAntrean');

        $this->assertSame(BeritaSinkronItem::REWRITE_BERHASIL, (string) BeritaSinkronItem::find($id)->status_rewrite);
        $this->assertSame($beritaAwal + 1, Berita::query()->count(), 'Kontrol promosi otomatis tidak berjalan — test K-3 jadi tidak berarti.');
    }

    public function test_k3_dijeda_saat_panggilan_berjalan_menyimpan_hasil_tanpa_promosi(): void
    {
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');
        $sumber = $this->sumber(['nama' => 'Sumber Jeda Dalam Jalan', 'auto_publish' => BeritaSumber::PUBLISH_DRAFT]);
        $id = $this->buatItem($sumber, 1)[0];
        $batch = $this->batchSatuItem($sumber, $id);
        $beritaAwal = Berita::query()->count();

        $this->panggilAiSambil(function () use ($batch): void {
            TulisUlangItemSinkron::query()->whereKey($batch->id)->update(['status' => TulisUlangItemSinkron::STATUS_DIJEDA]);
        });

        $this->lw()->set('antreanBatchId', (string) $batch->id)->call('prosesItemAntrean');

        $item = BeritaSinkronItem::find($id);
        $this->assertSame(BeritaSinkronItem::REWRITE_BERHASIL, (string) $item->status_rewrite, 'Hasil yang sudah berbayar dibuang saat dijeda.');
        $this->assertSame($beritaAwal, Berita::query()->count(), 'Promosi otomatis tidak ditunda saat antrian dijeda.');

        $batch->refresh();
        $entri = $this->entriLog($batch, (string) $id);
        $this->assertStringContainsString('ditunda karena antrian dijeda', strtolower((string) ($entri['pesan'] ?? '')));
        $this->assertSame(1, (int) $batch->berhasil);
        $this->assertSame(TulisUlangItemSinkron::STATUS_DIJEDA, (string) $batch->status);
    }

    // ─────────────────────────── K-5 ───────────────────────────

    public function test_k5_estimasi_memakai_model_efektif_per_item_dan_dijumlahkan_lintas_model(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_berita', 'openai/gpt-4o-mini', 'integrasi_berita');

        $murah = $this->sumber(['nama' => 'Sumber Murah', 'model_ai' => null]);
        $mahal = $this->sumber(['nama' => 'Sumber Mahal', 'model_ai' => 'anthropic/claude-3.5-sonnet']);
        $idMurah = $this->buatItem($murah, 1)[0];
        $idMahal = $this->buatItem($mahal, 1)[0];

        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response(['data' => [
                ['id' => 'openai/gpt-4o-mini', 'name' => 'GPT-4o mini', 'pricing' => ['prompt' => '0.00000015', 'completion' => '0.0000006']],
                ['id' => 'anthropic/claude-3.5-sonnet', 'name' => 'Claude 3.5 Sonnet', 'pricing' => ['prompt' => '0.000003', 'completion' => '0.000015']],
            ]], 200),
            '*' => Http::response(['message' => 'not found'], 404),
        ]);

        $pratinjau = function (array $pilih): array {
            $komponen = $this->lw()->set('tabAktif', 'penampungan');

            foreach ($pilih as $kunci => $nilai) {
                $komponen = $komponen->set($kunci, $nilai);
            }

            return (array) $komponen->call('siapkanBulkRewrite')->get('konfirmasiRewrite');
        };

        $sendiriMurah = $pratinjau(['pilihItem' => [$idMurah]]);
        $sendiriMahal = $pratinjau(['pilihItem' => [$idMahal]]);
        $campur = $pratinjau(['pilihItem' => [$idMurah, $idMahal]]);

        $this->assertTrue((bool) $campur['harga_tersedia'], 'Campuran sumber dilaporkan tanpa harga (model efektif kosong).');
        $this->assertIsFloat($campur['usd']);
        $this->assertGreaterThan(0.0, (float) $campur['usd']);
        $modelCampur = array_values(array_map('strval', (array) $campur['model_terpakai']));
        sort($modelCampur);
        $this->assertSame(
            ['anthropic/claude-3.5-sonnet', 'openai/gpt-4o-mini'],
            $modelCampur,
            'Estimasi tidak memakai model efektif per item.'
        );
        $this->assertEqualsWithDelta(
            (float) $sendiriMurah['usd'] + (float) $sendiriMahal['usd'],
            (float) $campur['usd'],
            1e-9,
            'Estimasi batch campuran bukan penjumlahan harga per model.'
        );

        // Cadangan aktif: angka dikali dua dan diberi label perkiraan maksimum.
        $maksimal = $pratinjau(['izinkanCadanganRewrite' => true, 'pilihItem' => [$idMurah, $idMahal]]);
        $this->assertTrue((bool) $maksimal['maksimum'], 'Penanda perkiraan maksimum tidak aktif.');
        $this->assertEqualsWithDelta((float) $campur['usd'] * 2, (float) $maksimal['usd'], 1e-9, 'Model cadangan tidak dilipatduakan.');
        $this->assertSame(4, (int) $maksimal['panggilan'], 'Dua item dengan cadangan harus empat panggilan.');

        $htmlMaksimal = $this->lw()
            ->set('tabAktif', 'penampungan')
            ->set('izinkanCadanganRewrite', true)
            ->set('pilihItem', [$idMurah, $idMahal])
            ->call('siapkanBulkRewrite')
            ->html();
        $this->assertStringContainsString('perkiraan maksimum (model cadangan aktif)', $htmlMaksimal);
        $this->assertStringContainsString('estimasi dijumlahkan dari 2 model', $htmlMaksimal);

        $htmlBiasa = $this->lw()->set('tabAktif', 'penampungan')->set('pilihItem', [$idMurah, $idMahal])
            ->call('siapkanBulkRewrite')->html();
        $this->assertStringContainsString('perkiraan sekali pakai per item', $htmlBiasa);
        $this->assertStringNotContainsString('perkiraan maksimum', $htmlBiasa);
    }

    public function test_k5_estimasi_hanya_membaca_cache_katalog_dan_tersimpan_di_batch(): void
    {
        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        PengaturanSitus::simpan('openrouter_model_berita', 'openai/gpt-4o-mini', 'integrasi_berita');
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);

        // Catatan: stub `Http::fake` digabungkan, bukan ditimpa — karena itu
        // satu fake ini saja yang dipakai agar pola `/models` tidak tertutup
        // stub '*' dari pemanggilan sebelumnya.
        Http::fake([
            'openrouter.ai/api/v1/models' => Http::response(['data' => [
                ['id' => 'openai/gpt-4o-mini', 'name' => 'GPT-4o mini', 'pricing' => ['prompt' => '0.00000015', 'completion' => '0.0000006']],
            ]], 200),
        ]);

        // Aksi eksplisit pengguna: satu-satunya unduhan katalog.
        $this->lw()->call('muatUlangKatalogModel');
        $sesudahKatalog = collect(Http::recorded())->map(fn (array $p): string => $p[0]->url())->all();
        $this->assertCount(1, $sesudahKatalog, 'Tombol muat ulang katalog seharusnya mengirim tepat satu permintaan /models.');
        Http::fake(['*' => Http::response(null, 404)]);

        $konfirmasi = (array) $this->lw()
            ->set('tabAktif', 'penampungan')
            ->set('pilihItem', $ids)
            ->call('siapkanBulkRewrite')
            ->get('konfirmasiRewrite');

        $terkirim = collect(Http::recorded())->map(fn (array $p): string => $p[0]->url())->all();
        $this->assertSame([], $terkirim, 'Jalur estimasi masih melakukan permintaan jaringan (katalog: '
            .implode(', ', $sesudahKatalog).').');
        $this->assertTrue((bool) $konfirmasi['harga_tersedia'], 'Harga cache katalog tidak terpakai.');
        $this->assertGreaterThan(0.0, (float) $konfirmasi['usd']);

        // Batch dijalankan: angka yang sama harus masuk ke meta konfigurasi.
        $jalankan = $this->lw()->set('tabAktif', 'penampungan')->set('pilihItem', $ids)->call('jalankanBulkRewrite');
        $batchId = (string) $jalankan->get('antreanBatchId');
        $this->assertNotSame('', $batchId, 'Batch antrean tidak terbentuk.');

        $meta = collect((array) TulisUlangItemSinkron::find($batchId)->log)->first(fn ($e): bool => is_array($e) && ($e['meta'] ?? '') === 'konfigurasi');
        $this->assertIsArray($meta);
        $this->assertEqualsWithDelta((float) $konfirmasi['usd'], (float) ($meta['estimasi_usd'] ?? 0), 1e-9, 'Estimasi batch tidak sama dengan pratinjau.');
        $this->assertSame(2, (int) ($meta['jumlah'] ?? 0));
        $this->assertGreaterThan(0, (int) ($meta['karakter'] ?? 0), 'karakter konfigurasi kosong');
        $this->assertSame(['openai/gpt-4o-mini'], array_values(array_map('strval', (array) ($meta['model_terpakai'] ?? []))));
    }

    // ─────────────────────────── M-6 ───────────────────────────

    public function test_m6_penghitung_batch_naik_atomik_dan_cocok_dengan_item(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);

        PengaturanSitus::simpan('openrouter_api_key', self::KEY_UJI, 'integrasi_berita');
        $nomor = 0;
        Http::fake([
            'openrouter.ai/api/v1/chat/completions' => function () use (&$nomor) {
                $nomor++;

                if ($nomor === 1) {
                    return Http::response($this->balasBerhasil(), 200);
                }

                return Http::response(['error' => ['message' => 'Kuota akun habis.']], 429);
            },
            '*' => Http::response(['message' => 'not found'], 404),
        ]);

        $pernyataan = [];
        DB::listen(function ($event) use (&$pernyataan): void {
            $pernyataan[] = (string) $event->sql;
        });

        $komponen = $this->lw()->set('pilihItem', $ids)->call('jalankanBulkRewrite');
        $batchId = (string) $komponen->get('antreanBatchId');
        // Dua item diproses; permintaan berikutnya menutup batch (kursor penuh).
        $komponen->call('prosesItemAntrean')->call('prosesItemAntrean')->call('prosesItemAntrean');

        // Bukti mekanisme (M-6): kolom dinaikkan dengan `kolom = kolom + 1` di
        // sisi basis data, bukan `kolom = <nilai yang dibaca lebih dulu>`.
        $atomik = collect($pernyataan)->first(
            fn (string $sql): bool => (bool) preg_match('/"?\b(berhasil|gagal)\b"?\s*=\s*"?[\w.]*\b\1"?\s*\+\s*(?:1|\?)/i', $sql)
        );

        $this->assertNotNull(
            $atomik,
            'Penghitung tidak dinaikkan lewat increment di sisi basis data. SQL terkait: '
            .implode(' | ', array_values(array_filter(
                $pernyataan,
                fn (string $sql): bool => str_starts_with(strtolower($sql), 'update "tulis_ulang')
            )))
        );

        $batch = TulisUlangItemSinkron::find($batchId);
        $this->assertSame(1, (int) $batch->berhasil, 'Penghitung berhasil tidak cocok dengan item di basis data.');
        $this->assertSame(1, (int) $batch->gagal, 'Penghitung gagal tidak cocok dengan item di basis data.');
        $this->assertSame(
            1,
            BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_BERHASIL)->count()
        );
        $this->assertSame(
            1,
            BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_GAGAL)->count()
        );
        $this->assertSame(TulisUlangItemSinkron::STATUS_SELESAI, (string) $batch->status);
    }

    // ─────────────────────────── M-8 / M-10 ───────────────────────────

    public function test_m10_penimbang_item_yatim_bekerja_saat_tab_dirender(): void
    {
        $sumber = $this->sumber();
        $id = $this->buatItem($sumber, 1)[0];
        $judul = (string) BeritaSinkronItem::find($id)->judul_asli;

        Http::fake(['*' => Http::response(null, 404)]);

        $halaman = $this->lw();

        // Yatim terjadi SETELAH halaman terbuka (batch dihapus di luar jalur ini).
        BeritaSinkronItem::query()->whereKey($id)->update([
            'status_rewrite' => BeritaSinkronItem::REWRITE_DIJADWALKAN,
            'alasan_rewrite' => null,
            'diperbarui_pada' => now()->subMinutes(20),
        ]);

        $halaman->set('tabAktif', 'penampungan');

        $item = BeritaSinkronItem::find($id);
        $this->assertNotSame(BeritaSinkronItem::REWRITE_DIJADWALKAN, (string) $item->status_rewrite, 'Penimbang yatim hanya jalan di mount.');
        $this->assertSame(
            BeritaSinkronItem::REWRITE_DILEWATI,
            (string) $item->status_rewrite,
            'Item tanpa hasil provider harus berlabel dilewati, bukan gagal (bukan kegagalan penagihan).'
        );

        $html = $halaman->set('cariItem', $judul)->html();
        $this->assertStringContainsString('AI dilewati', $html, 'UI tidak membedakan label dilewati dari gagal.');
    }

    public function test_m10_batch_dijeda_tidak_menyerahkan_itemnya_ke_penimbang_yatim(): void
    {
        $sumber = $this->sumber();
        $ids = $this->buatItem($sumber, 2);
        $this->panggilAiBerhasil();

        $komponen = $this->lw()->set('pilihItem', $ids)->call('jalankanBulkRewrite');
        $batchId = (string) $komponen->get('antreanBatchId');
        $komponen->call('prosesItemAntrean')->call('jedaAntrean');

        BeritaSinkronItem::query()->whereIn('id', $ids)->update(['diperbarui_pada' => now()->subMinutes(30)]);

        $halaman = $this->lw()->set('tabAktif', 'antrian');
        $halaman->html();

        $this->assertSame(
            1,
            BeritaSinkronItem::query()->whereIn('id', $ids)->where('status_rewrite', BeritaSinkronItem::REWRITE_DIJADWALKAN)->count(),
            'Penimbang yatim melepas item milik batch yang dijeda.'
        );
        $this->assertSame(TulisUlangItemSinkron::STATUS_DIJEDA, (string) TulisUlangItemSinkron::find($batchId)->status);
    }

    public function test_m8_monitor_tidak_lagi_mengarahkan_operator_menjalankan_worker(): void
    {
        Http::fake(['*' => Http::response(null, 404)]);

        $jadwal = $this->lw()->set('tabAktif', 'jadwal')->html();

        $this->assertStringNotContainsString('php artisan queue:work', $jadwal, 'Tab Jadwal masih menyuruh menjalankan worker antrean.');
        $this->assertStringNotContainsString('Worker wajib hidup untuk rewrite AI', $jadwal);
        $this->assertStringContainsString('Digerakkan browser', $jadwal);
        $this->assertStringContainsString('Antrian Rewrite', $jadwal);

        $antrian = $this->lw()->set('tabAktif', 'antrian')->html();
        $this->assertStringContainsString('tidak memerlukan worker antrean', $antrian);
    }

    // ─────────────────────────── M-11 ───────────────────────────

    public function test_m11_plafon_biaya_tidak_lagi_muncul_di_api_publik(): void
    {
        PengaturanSitus::simpan('integrasi_berita_rewrite_maks_per_hari', '7', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_rewrite_maks', '3', 'integrasi_berita');

        $respon = $this->getJson('/api/v1/pengaturan')->assertOk();
        $data = (array) $respon->json('data');

        $this->assertArrayNotHasKey('integrasi_berita_rewrite_maks_per_hari', $data);
        $this->assertArrayNotHasKey('integrasi_berita_auto_rewrite_maks', $data);
        $respon->assertDontSee('integrasi_berita_rewrite_maks_per_hari', false);
        $respon->assertDontSee('integrasi_berita_auto_rewrite_maks', false);

        // Nilai tetap terbaca aplikasi: tanpa migrasi, tanpa duplikat kunci.
        $this->assertSame('7', (string) PengaturanSitus::ambil('integrasi_berita_rewrite_maks_per_hari'));
        $this->assertSame(7, $this->lw()->instance()->rewriteMaksPerHari());
    }
}
