<?php

namespace Tests\Feature;

use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronBatch;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\BeritaSumberKeyword;
use App\Models\Content\KategoriBerita;
use App\Models\Content\RiwayatTulisUlangBerita;
use App\Models\Core\PengaturanSitus;
use App\Models\Core\Pengguna;
use App\Services\Berita\KuotaHarianBerita;
use App\Services\Berita\PromosiSinkronBerita;
use App\Services\Berita\SinkronkanBeritaSumber;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;
use App\Livewire\Backend\Berita\BeritaIntegrasi;

/**
 * FR-19.5 (PRD §25) — integrasi post berita otomatis.
 *
 * Empat keputusan terkunci yang dibuktikan di sini:
 * 1. batas harian = SATU ANGKA PER SUMBER (`berita_sumber.maks_per_hari`) dengan
 *    cadangan global `integrasi_berita_maks_per_hari`;
 * 2. hasil alur otomatis SELALU draft — tidak pernah menayangkan;
 * 3. alur harian tidak memakai rewrite AI: 0 panggilan berbayar;
 * 4. alur otomatis hanya memakai keyword yang diaktifkan (`dipilih`): tanpa
 *    angketaan tidak ada yang diambil, dan kuota habis berhenti SEBELUM satu
 *    panggilan API pun.
 *
 * Seluruh HTTP di-fake, jadi tidak ada panggilan jaringan maupun AI sungguhan.
 */
class BeritaKuotaHarianTest extends TestCase
{
    private const BASE = 'https://example.com';

    private const ENDPOINT = 'https://example.com/api/articles';

    private function admin(): Pengguna
    {
        return Pengguna::query()->whereHas('peran', fn ($q) => $q->where('slug', 'super-admin'))->firstOrFail();
    }

    private function kategori(): KategoriBerita
    {
        return KategoriBerita::query()->firstOrFail();
    }

    /**
     * Sumber mode daftar (JSON datar) — cukup untuk uji aritmetika kuota.
     *
     * @param  array<string,mixed>  $tambahan
     */
    private function sumber(array $tambahan = []): BeritaSumber
    {
        return BeritaSumber::create(array_merge([
            'nama' => 'Sumber Kuota Uji',
            'jenis' => BeritaSumber::JENIS_JSON,
            'endpoint' => self::ENDPOINT,
            'metode' => 'GET',
            'auth_tipe' => BeritaSumber::AUTH_NONE,
            'mapping' => [
                'judul' => 'title',
                'slug' => 'id',
                'isi' => 'content',
                'ringkasan' => 'excerpt',
                'tanggal' => 'published_at',
                'url' => 'url',
                'sumber_id' => 'id',
            ],
            'kategori_id' => $this->kategori()->id,
            'penulis_id' => $this->admin()->id,
            'batas_per_run' => 10,
            'maks_halaman' => 1,
            'aktif' => true,
            'sinkron_otomatis' => true,
            'interval_menit' => 60,
            'url_artikel_dedup' => true,
            'auto_publish' => BeritaSumber::PUBLISH_DRAFT,
            'auto_rewrite' => false,
            'gaya_bahasa' => 'jurnalistik',
        ], $tambahan));
    }

    /**
     * Sumber mode keyword_news (preset Simanis) untuk uji intake.
     *
     * @param  array<string,mixed>  $tambahan
     */
    private function sumberKeyword(array $tambahan = []): BeritaSumber
    {
        return $this->sumber(array_merge([
            'nama' => 'Simanis Kuota',
            'endpoint' => '/api/v1/simanis/keywords',
            'base_url' => self::BASE,
            'mode' => BeritaSumber::MODE_KEYWORD_NEWS,
            'parent_path' => '/api/v1/simanis/keywords',
            'parent_items_path' => 'data.items',
            'detail_path' => '/api/v1/simanis/keywords/{id}/news',
            'items_path' => 'data.items',
            'detail_query' => ['month' => '{bulan}', 'per_page' => '20'],
            'mode_bulan' => BeritaSumber::MODE_BULAN_BERJALAN,
            'batas_keyword' => 5,
            'maks_halaman_per_keyword' => 1,
            'mapping_kategori' => ['instansi' => $this->kategori()->id],
        ], $tambahan));
    }

    /**
     * @param  array<int,array<string,mixed>>  $parents
     * @param  array<int,array<string,mixed>>  $items
     */
    private function fakeSimanis(array $parents, array $items): void
    {
        Http::fake(function (Request $request) use ($parents, $items) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            if (preg_match('~^/api/v1/simanis/keywords/[^/]+/news$~', $path) === 1) {
                return Http::response([
                    'data' => [
                        'items' => $items,
                        'pagination' => [
                            'current_page' => 1,
                            'last_page' => 1,
                            'total' => count($items),
                        ],
                    ],
                ], 200);
            }

            if ($path === '/api/v1/simanis/keywords') {
                return Http::response(['data' => ['items' => $parents]], 200);
            }

            return Http::response(['message' => 'tidak diharapkan'], 404);
        });
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function parentKeyword(string $id, string $label, ?string $grabbedAt = null): array
    {
        return [
            'id' => $id,
            'label' => $label,
            'query' => $label,
            'category' => 'instansi',
            'last_grabbed_at' => $grabbedAt,
        ];
    }

    /**
     * Simpan hasil daftar keyword ke `berita_sumber_keyword` + langsung aktifkan.
     *
     * @param  array<int,array<string,mixed>>  $parents
     */
    private function aktifkanKeyword(BeritaSumber $sumber, array $parents, bool $dipilih = true): void
    {
        foreach ($parents as $parent) {
            BeritaSumberKeyword::updateOrCreate(
                ['berita_sumber_id' => $sumber->id, 'keyword_id' => (string) $parent['id']],
                [
                    'label' => (string) $parent['label'],
                    'query' => (string) ($parent['query'] ?? ''),
                    'category' => (string) ($parent['category'] ?? ''),
                    'last_grabbed_at' => isset($parent['last_grabbed_at'])
                        ? Carbon::parse((string) $parent['last_grabbed_at'])
                        : null,
                    'dipilih' => $dipilih,
                    'sinkron_pada' => now(),
                ]
            );
        }
    }

    /**
     * @param  array<int,array<string,mixed>>  $items
     */
    private function fakeEndpoint(array $items): void
    {
        Http::fake([
            self::ENDPOINT . '*' => ['data' => ['items' => $items]],
            '*' => ['message' => 'tidak diharapkan'],
        ]);
    }

    private function itemJson(int $nomor): array
    {
        return [
            'id' => 'kw-1-news-' . $nomor,
            'title' => 'Judul Kuota ' . $nomor,
            'content' => '<p>' . str_repeat('Isi berita kuota untuk uji integrasi otomatis. ', 4) . '</p>',
            'excerpt' => 'Ringkasan kuota ' . $nomor,
            'published_at' => '2026-11-28 10:00:00',
            'url' => 'https://example.com/kuota/' . $nomor,
        ];
    }

    private function batch(BeritaSumber $sumber, string $dipicuOleh = BeritaSinkronBatch::PEMANTIK_CRON): BeritaSinkronBatch
    {
        return BeritaSinkronBatch::create([
            'sumber_id' => $sumber->id,
            'status' => BeritaSinkronBatch::STATUS_SELESAI,
            'dipicu_oleh' => $dipicuOleh,
            'dibuat_pada' => now(),
        ]);
    }

    /**
     * Artikel hasil promosi yang tertaut item penampungan pada satu waktu promosi.
     */
    private function itemPromosi(BeritaSumber $sumber, BeritaSinkronBatch $batch, Carbon $promosiPada): BeritaSinkronItem
    {
        $kode = strtolower(Str::random(10));

        $berita = Berita::create([
            'kategori_id' => $sumber->kategori_id,
            'penulis_id' => $sumber->penulis_id,
            'judul' => 'Artikel Otomatis ' . $kode,
            'slug' => 'artikel-otomatis-' . $kode,
            'ringkasan' => 'Ringkasan artikel otomatis untuk uji kuota harian.',
            'isi_konten' => '<p>' . str_repeat('Isi artikel otomatis untuk uji kuota harian. ', 4) . '</p>',
            'status_publikasi' => 'draft',
            'gambar_utama' => '',
            'jumlah_dilihat' => 0,
            'tanggal_publikasi' => null,
            'berita_sumber_id' => $sumber->id,
            'kunci_sumber' => hash('sha256', 'kuota-' . $kode),
            'sumber_publikasi' => BeritaSumber::SUMBER_PUBLIKASI_CRON,
        ]);

        return BeritaSinkronItem::create([
            'berita_sumber_id' => $sumber->id,
            'berita_sinkron_batch_id' => $batch->id,
            'media_berita_id' => $berita->id,
            'kunci_sumber' => hash('sha256', 'kuota-' . $kode),
            'judul_asli' => 'Judul Asli ' . $kode,
            'isi_asli' => '<p>' . str_repeat('Isi asli penampungan untuk uji kuota harian. ', 4) . '</p>',
            'ringkasan' => 'Ringkasan asli untuk uji kuota harian.',
            'status' => BeritaSinkronItem::STATUS_DRAFT,
            'status_rewrite' => BeritaSinkronItem::REWRITE_NONAKTIF,
            'url_sumber' => 'https://example.com/' . $kode,
            'sumber_nama' => 'Media Uji',
            'tanggal_sumber' => $promosiPada->copy()->subDay(),
            'kategori_id' => $sumber->kategori_id,
            'dipromosikan_pada' => $promosiPada,
            'dibuat_pada' => $promosiPada,
            'diperbarui_pada' => $promosiPada,
        ]);
    }

    private function itemTampungan(BeritaSumber $sumber, BeritaSinkronBatch $batch): BeritaSinkronItem
    {
        $kode = strtolower(Str::random(10));

        return BeritaSinkronItem::create([
            'berita_sumber_id' => $sumber->id,
            'berita_sinkron_batch_id' => $batch->id,
            'kunci_sumber' => hash('sha256', 'tampung-' . $kode),
            'judul_asli' => 'Judul Asli ' . $kode,
            'isi_asli' => '<p>' . str_repeat('Isi asli penampungan untuk uji kuota harian. ', 4) . '</p>',
            'ringkasan' => 'Ringkasan asli untuk uji kuota harian.',
            'status' => BeritaSinkronItem::STATUS_MENUNGGU,
            'status_rewrite' => BeritaSinkronItem::REWRITE_NONAKTIF,
            'url_sumber' => 'https://example.com/tampung/' . $kode,
            'sumber_nama' => 'Media Uji',
            'tanggal_sumber' => now()->subDay(),
            'kategori_id' => $sumber->kategori_id,
            'dibuat_pada' => now(),
            'diperbarui_pada' => now(),
        ]);
    }

    public function test_batas_memakai_kolom_sumber_lalu_cadangan_global_lalu_bawaan(): void
    {
        $kuota = app(KuotaHarianBerita::class);

        // Kolom sumber (1..100) menang atas cadangan global.
        PengaturanSitus::simpan(KuotaHarianBerita::KUNCI_BATAS_GLOBAL, '4', 'integrasi_berita');
        $this->assertSame(7, $kuota->batas($this->sumber(['maks_per_hari' => 7])));
        $this->assertSame(100, $kuota->batas($this->sumber(['nama' => 'S3', 'maks_per_hari' => 100])));

        // Kolom kosong (0) atau di luar rentang jatuh ke nilai global.
        $this->assertSame(4, $kuota->batas($this->sumber(['nama' => 'S1', 'maks_per_hari' => 0])));
        $this->assertSame(4, $kuota->batas($this->sumber(['nama' => 'S2', 'maks_per_hari' => 120])));

        // Default kolom di skema = 10 untuk sumber yang dibuat tanpa nilai eksplisit.
        $this->assertSame(10, $kuota->batas($this->sumber(['nama' => 'S5'])->fresh()));

        // Tanpa kolom dan tanpa baris pengaturan: bawaan 10.
        PengaturanSitus::query()->where('kunci_pengaturan', KuotaHarianBerita::KUNCI_BATAS_GLOBAL)->delete();
        $this->assertSame(
            KuotaHarianBerita::BATAS_BAWAAN,
            $kuota->batas($this->sumber(['nama' => 'S4', 'maks_per_hari' => 0]))
        );
        $this->assertSame(0, $kuota->batasGlobal(), 'Cadangan global tidak terpasang = 0; batas() yang memakai bawaan.');
    }

    public function test_penghitung_harian_memakai_tengah_malam_wib_bukan_utc(): void
    {
        // APP_TIMEZONE=UTC; tengah malam WIB = 17:00 UTC sehari sebelumnya.
        Carbon::setTestNow(Carbon::parse('2026-11-29 09:00:00', 'UTC'));

        $kuota = app(KuotaHarianBerita::class);
        $sumber = $this->sumber(['maks_per_hari' => 3]);
        $batch = $this->batch($sumber);

        $this->assertSame('2026-11-28 17:00:00', $kuota->awalHariWib()->timezone('UTC')->format('Y-m-d H:i:s'));

        // 23.30 WIB kemarin = 16.30 UTC kemarin -> bukan hari berjalan.
        $this->itemPromosi($sumber, $batch, Carbon::parse('2026-11-28 16:30:00', 'UTC'));
        // 00.30 WIB hari ini = 17.30 UTC kemarin -> dihitung.
        $this->itemPromosi($sumber, $batch, Carbon::parse('2026-11-28 17:30:00', 'UTC'));

        $this->assertSame(1, $kuota->terpakai($sumber), 'Hanya promosi sejak 00:00 WIB yang dihitung.');
        $this->assertSame(2, $kuota->sisa($sumber));
        $this->assertFalse($kuota->habis($sumber));

        Carbon::setTestNow();
    }

    public function test_jumlah_harian_tidak_berkurang_saat_editor_menghapus_artikel(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 09:00:00', 'UTC'));

        $kuota = app(KuotaHarianBerita::class);
        $sumber = $this->sumber(['maks_per_hari' => 2]);
        $item = $this->itemPromosi($sumber, $this->batch($sumber), Carbon::parse('2026-11-29 01:00:00', 'UTC'));

        // Editor membatalkan terbit: tetap dihitung pernah masuk.
        $item->berita?->update(['status_publikasi' => 'draft', 'dipublikasikan_pada' => null]);
        $this->assertSame(1, $kuota->terpakai($sumber));

        // Artikel dipindah ke sampah (soft delete): kuota tidak turun.
        $item->berita?->delete();
        $this->assertSame(1, $kuota->terpakai($sumber), 'Artikel di sampah tidak mengurangi kuota harian.');
        $this->assertSame(1, $kuota->terpakaiSilang($sumber));

        // Baris item ikut dihapus (rollback penuh): cross-check media_berita menang.
        $item->delete();
        $this->assertSame(0, $kuota->terpakai($sumber));
        $this->assertSame(1, $kuota->terpakaiSilang($sumber), 'Cross-check memakai withTrashed.');

        // Batch pemantik manual tidak dihitung sebagai intake otomatis.
        $itemManual = $this->itemPromosi($sumber, $this->batch($sumber, BeritaSinkronBatch::PEMANTIK_MANUAL), Carbon::parse('2026-11-29 02:00:00', 'UTC'));
        $this->assertSame(1, $kuota->terpakai($sumber), 'Promosi run manual bukan bagian kuota harian.');
        $itemManual->delete();

        Carbon::setTestNow();
    }

    public function test_run_terjadwal_berhenti_sebelum_api_saat_kwota_habis(): void
    {
        $sumber = $this->sumberKeyword(['maks_per_hari' => 1]);
        $this->aktifkanKeyword($sumber, [$this->parentKeyword('1', 'infrastruktur')]);
        $this->itemPromosi($sumber, $this->batch($sumber), now());
        $this->fakeSimanis([$this->parentKeyword('1', 'infrastruktur')], [$this->itemJson(1)]);

        $sebelum = BeritaSinkronItem::query()->count();
        $hasil = app(SinkronkanBeritaSumber::class)->sinkron($sumber, null, 'cron');

        $this->assertSame(0, (int) $hasil->diimpor);
        $this->assertSame(BeritaSinkronBatch::STATUS_SELESAI, (string) $hasil->status);
        $this->assertSame($sebelum, BeritaSinkronItem::query()->count(), 'Kuota habis: 0 baris item baru.');
        $this->assertStringContainsString('Kuota harian tercapai (1/1)', (string) $hasil->pesan);
        $this->assertStringContainsString('tambahan besok 00:00 WIB', (string) $hasil->pesan);
        $this->assertStringContainsString(
            'Kuota harian tercapai (1/1)',
            (string) collect((array) $hasil->log)->pluck('alasan')->implode(' ')
        );

        Http::assertNothingSent();

        // Tombol manual editor tetap dilayani (di luar jalur terjadwal).
        $manual = app(SinkronkanBeritaSumber::class)->sinkron($sumber->refresh(), $this->admin(), 'manual');
        $this->assertSame(1, (int) $manual->diimpor);
        $this->assertGreaterThan(0, $this->kuotaBatchTersimpan($manual));
    }

    private function kuotaBatchTersimpan(BeritaSinkronBatch $batch): int
    {
        return BeritaSinkronItem::query()->where('berita_sinkron_batch_id', $batch->id)->count();
    }

    public function test_run_terjadwal_tidak_mengambil_apa_pun_tanpa_keyword_aktif(): void
    {
        $sumber = $this->sumberKeyword(['batas_keyword' => 20]);
        // 76 keyword tersinkron, tidak satu pun diaktifkan.
        $parents = [];
        for ($i = 1; $i <= 76; $i++) {
            $parents[] = $this->parentKeyword((string) $i, 'keyword-' . $i);
        }
        $this->aktifkanKeyword($sumber, $parents, false);
        $this->fakeSimanis($parents, [$this->itemJson(1)]);

        $hasil = app(SinkronkanBeritaSumber::class)->sinkron($sumber, null, 'cron');

        $this->assertSame(0, (int) $hasil->diimpor);
        $this->assertSame(0, (int) $hasil->total_ditemukan);
        $this->assertSame(0, BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->count());
        $this->assertStringContainsString(
            'Belum ada keyword yang diaktifkan',
            (string) collect((array) $hasil->log)->pluck('alasan')->implode(' ')
        );
        $this->assertSame('cron', (string) $hasil->dipicu_oleh);
        Http::assertNothingSent();
    }

    public function test_hasil_alur_otomatis_draft_dengan_provenance_cron(): void
    {
        // Sakelar global ON + mode sumber `langsung`: keluaran cron tetap draft.
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_LANGSUNG, 'maks_per_hari' => 5]);
        $item = $this->itemTampungan($sumber, $this->batch($sumber, BeritaSinkronBatch::PEMANTIK_CRON));

        $berita = app(PromosiSinkronBerita::class)->promosikanOtomatis($item, $this->admin());

        $this->assertInstanceOf(Berita::class, $berita);
        $this->assertSame('draft', (string) $berita->status_publikasi);
        $this->assertNull($berita->dipublikasikan_pada, 'Jalur otomatis tidak men-setting tanggal terbit.');
        $this->assertSame(
            BeritaSumber::SUMBER_PUBLIKASI_CRON,
            (string) $berita->fresh()->sumber_publikasi,
            'Run scheduler dicatat cron, bukan manual/api.'
        );

        $item->refresh();
        $this->assertSame(BeritaSinkronItem::STATUS_DRAFT, (string) $item->status);
        $this->assertNotNull($item->media_berita_id);
        $this->assertNull($item->dipublikasikan_pada);

        // Jalur manual (tombol editor) tidak berubah: tetap memakai penanda api/manual.
        $manualItem = $this->itemTampungan($sumber, $this->batch($sumber, BeritaSinkronBatch::PEMANTIK_MANUAL));
        $manual = app(PromosiSinkronBerita::class)->promosikanOtomatis($manualItem, $this->admin());
        $this->assertInstanceOf(Berita::class, $manual);
        $this->assertNotSame(
            BeritaSumber::SUMBER_PUBLIKASI_CRON,
            (string) $manual->fresh()->sumber_publikasi
        );
    }

    public function test_promosi_otomatis_menahan_item_setelah_kwota_habis(): void
    {
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_publish_aktif', '1', 'integrasi_berita');

        $sumber = $this->sumber(['auto_publish' => BeritaSumber::PUBLISH_DRAFT, 'maks_per_hari' => 1]);
        $batch = $this->batch($sumber);

        // Satu artikel cron sudah masuk hari ini = kuota penuh.
        $this->itemPromosi($sumber, $batch, now());

        $menunggu = $this->itemTampungan($sumber, $batch);
        $this->assertNull(
            app(PromosiSinkronBerita::class)->promosikanOtomatis($menunggu, $this->admin()),
            'Item sisa tidak boleh dipromosikan melewati kuota harian.'
        );
        $this->assertSame(BeritaSinkronItem::STATUS_MENUNGGU, (string) $menunggu->refresh()->status);
        $this->assertNull($menunggu->media_berita_id);

        // Sumber yang sama tetap melayani promosi saat run manual.
        $manual = $this->itemTampungan($sumber, $this->batch($sumber, BeritaSinkronBatch::PEMANTIK_MANUAL));
        $this->assertNotNull(app(PromosiSinkronBerita::class)->promosikanOtomatis($manual, $this->admin()));
    }

    public function test_alur_harian_tidak_menjadwalkan_rewrite_ai(): void
    {
        PengaturanSitus::simpan('integrasi_berita_aktif', '1', 'integrasi_berita');
        PengaturanSitus::simpan('integrasi_berita_auto_rewrite_aktif', '1', 'integrasi_berita');
        config(['queue.default' => 'database']);

        $sumber = $this->sumberKeyword(['auto_rewrite' => true, 'auto_publish' => BeritaSumber::PUBLISH_DRAFT, 'maks_per_hari' => 10]);
        $this->aktifkanKeyword($sumber, [$this->parentKeyword('1', 'infrastruktur')]);
        $this->fakeSimanis([$this->parentKeyword('1', 'infrastruktur')], [$this->itemJson(1)]);

        $jobAwal = DB::table('jobs')->count();
        $riwayatAwal = RiwayatTulisUlangBerita::query()->count();

        $batch = app(SinkronkanBeritaSumber::class)->sinkron($sumber, null, 'cron');

        $this->assertSame(1, (int) $batch->diimpor);
        $this->assertSame(0, (int) $batch->rewrite_dijadwalkan, 'Run terjadwal tidak memakai rewrite AI.');
        $this->assertSame($jobAwal, DB::table('jobs')->count(), 'Tidak ada job antrean baru.');
        $this->assertSame($riwayatAwal, RiwayatTulisUlangBerita::query()->count());

        $item = BeritaSinkronItem::query()->where('berita_sumber_id', $sumber->id)->firstOrFail();
        $this->assertNotSame(BeritaSinkronItem::REWRITE_DIJADWALKAN, (string) $item->status_rewrite);
        $this->assertStringContainsString(
            'Rewrite AI dilewati',
            (string) collect((array) $batch->log)->pluck('alasan')->implode(' ')
        );

        // Hasil akhir run terjadwal: draft dengan provenance cron, bukan terbit.
        $item->refresh();
        if ($item->media_berita_id !== null) {
            $berita = Berita::query()->find($item->media_berita_id);
            $this->assertSame('draft', (string) $berita?->status_publikasi);
            $this->assertSame(BeritaSumber::SUMBER_PUBLIKASI_CRON, (string) $berita?->sumber_publikasi);
        }

        Http::assertSent(fn ($r): bool => ! str_contains((string) $r->url(), 'openrouter'));
    }

    public function test_keyword_aktif_dirotasi_saat_melebihi_plafon_per_run(): void
    {
        $sumber = $this->sumberKeyword(['maks_per_hari' => 100, 'batas_per_run' => 200]);
        $parents = [];
        for ($i = 1; $i <= 30; $i++) {
            // Dua keyword paling akhir diambil pada 1 November, sisanya lebih lama.
            $parents[] = $this->parentKeyword(
                (string) $i,
                sprintf('kw-%02d', $i),
                $i > 28 ? '2026-11-01 10:00:00' : '2026-10-01 10:00:00'
            );
        }
        $this->aktifkanKeyword($sumber, $parents);
        $this->fakeSimanis($parents, [$this->itemJson(1)]);

        $layanan = app(SinkronkanBeritaSumber::class);
        $batch = $layanan->sinkron($sumber, null, 'cron');

        // Plafon 25 keyword per run: 25 dari 30 diambil, 5 tertunda dan dicatat.
        $alasan = collect((array) $batch->log)->pluck('alasan')->implode(' ');
        $this->assertStringContainsString('5 keyword menyusul pada run berikutnya', $alasan);
        $this->assertStringContainsString('Keyword terpotong', (string) collect((array) $batch->log)->pluck('judul')->implode(' '));

        $dipanggil = collect(Http::recorded())->map(fn (array $p): string => (string) $p[0]->url());
        // Rotasi: kw-01 (paling lama tidak diambil) ikut, kw-29/30 menyusul.
        $this->assertTrue($dipanggil->contains(fn (string $u): bool => str_contains($u, '/keywords/1/news')));
        $this->assertFalse($dipanggil->contains(fn (string $u): bool => str_contains($u, '/keywords/29/news')));
        $this->assertSame(25, $dipanggil->filter(fn (string $u): bool => str_contains($u, '/news'))->count());
    }

    public function test_dry_run_menampilkan_rencana_tanpa_api_dan_tanpa_baris(): void
    {
        $sumber = $this->sumberKeyword(['nama' => 'Simanis Kering', 'maks_per_hari' => 6]);
        $this->aktifkanKeyword($sumber, [$this->parentKeyword('1', 'infrastruktur', '2026-11-20 10:00:00')]);
        Http::fake(['*' => ['message' => 'tidak boleh dipanggil']]);

        $itemAwal = BeritaSinkronItem::query()->count();
        $batchAwal = BeritaSinkronBatch::query()->count();

        Artisan::call('berita:sinkron', ['--dry-run' => true]);
        $keluaran = Artisan::output();

        $this->assertStringContainsString('MODE KERING', $keluaran);
        $this->assertStringContainsString('Simanis Kering', $keluaran);
        $this->assertStringContainsString('keyword_news', $keluaran);
        $this->assertStringContainsString('Hasil alur otomatis: draft', $keluaran);
        $this->assertStringContainsString('0 panggilan berbayar', $keluaran);
        $this->assertStringContainsString('Kuota dihitung sejak', $keluaran);
        $this->assertSame($itemAwal, BeritaSinkronItem::query()->count(), '--dry-run tidak menulis item.');
        $this->assertSame($batchAwal, BeritaSinkronBatch::query()->count(), '--dry-run tidak menulis batch.');
        Http::assertNothingSent();
    }

    public function test_form_sumber_menyimpan_batas_per_hari_dan_baris_hidup(): void
    {
        $this->actingAs($this->admin());
        $sumber = $this->sumber(['nama' => 'Sumber Form Kuota']);

        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormEdit', $sumber->id)
            ->assertSet('maksPerHari', '10')
            ->set('maksPerHari', '3')
            ->call('simpan')
            ->assertHasNoErrors('maksPerHari');

        $this->assertSame(3, (int) BeritaSumber::query()->find($sumber->id)?->maks_per_hari);

        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormEdit', $sumber->id)
            ->assertSee('Batas integrasi otomatis / hari')
            ->assertSee('Promosi otomatis hari ini')
            ->assertSee('efektif ±');

        // Validasi rentang 1..100.
        Livewire::test(BeritaIntegrasi::class)
            ->call('bukaFormEdit', $sumber->id)
            ->set('maksPerHari', '0')
            ->call('simpan')
            ->assertHasErrors('maksPerHari');

        $this->assertSame(3, (int) BeritaSumber::query()->find($sumber->id)?->maks_per_hari);
    }

    public function test_pengaturan_global_kwota_harian_tersimpan(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'jadwal')
            ->assertSee('Batas Bawaan Integrasi Otomatis / hari')
            ->assertSee('Kuota Integrasi Otomatis Hari Ini')
            ->set('maksPerHariGlobal', '5')
            ->call('simpanPengaturan');

        $this->assertSame('5', (string) PengaturanSitus::ambil(KuotaHarianBerita::KUNCI_BATAS_GLOBAL));
        $this->assertSame('integrasi_berita', (string) DB::table('sys_pengaturan_situs')
            ->where('kunci_pengaturan', KuotaHarianBerita::KUNCI_BATAS_GLOBAL)->value('kelompok'));
        $this->assertSame(5, app(KuotaHarianBerita::class)->batasGlobal());

        Livewire::test(BeritaIntegrasi::class)
            ->call('setTab', 'jadwal')
            ->set('maksPerHariGlobal', '500')
            ->call('simpanPengaturan')
            ->assertHasErrors('maksPerHariGlobal');
    }

    public function test_kolom_maks_per_hari_ada_pada_skema(): void
    {
        $this->assertContains('maks_per_hari', Schema::getColumnListing('berita_sumber'));
    }
}
