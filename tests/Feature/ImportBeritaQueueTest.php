<?php

namespace Tests\Feature;

use App\Jobs\ProsesImportBerita;
use App\Livewire\Backend\Berita\BeritaImport;
use App\Models\Content\ImporBeritaBatch;
use App\Models\Content\KategoriBerita;
use App\Services\BeritaImportService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ImportBeritaQueueTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.default' => 'local']);
        Storage::fake('local');
    }

    public function test_import_50_baris_atau_kurang_diproses_langsung(): void
    {
        $berkas = $this->buatCsv(3, 'Langsung');

        $komponen = Livewire::test(BeritaImport::class)
            ->set('kategoriId', $this->kategoriId())
            ->set('berkas', $berkas)
            ->call('impor');

        $komponen->assertSet('batchId', null);

        $hasil = $komponen->get('hasil');
        $this->assertSame(3, $hasil['diimpor']);
        $this->assertSame(0, ImporBeritaBatch::query()->count());
        $this->assertSame(3, DB::table('media_berita')->where('sumber_id', 'like', 'TEST-QUEUE-%')->count());
    }

    public function test_import_lebih_dari_50_baris_masuk_antrean_lalu_selesai(): void
    {
        config(['queue.default' => 'database']);

        $komponen = Livewire::test(BeritaImport::class)
            ->set('kategoriId', $this->kategoriId())
            ->set('berkas', $this->buatCsv(60, 'Antrean'))
            ->call('impor');

        $komponen->assertSet('batchId', fn ($id) => is_string($id) && $id !== '');

        $batch = ImporBeritaBatch::query()->firstOrFail();
        $this->assertSame('menunggu', $batch->status);
        $this->assertSame(60, $batch->total_baris);
        $this->assertSame(1, DB::table('jobs')->count());
        Storage::disk('local')->assertExists($batch->path);

        $this->artisan('queue:work', ['--once' => true, '--tries' => 1])->assertSuccessful();

        $batch->refresh();
        $this->assertSame('selesai', $batch->status);
        $this->assertSame(60, $batch->diimpor);
        $this->assertSame(60, DB::table('media_berita')->where('sumber_id', 'like', 'TEST-QUEUE-%')->count());
        Storage::disk('local')->assertMissing($batch->path);

        $komponen->call('cekStatusBatch');

        $komponen->assertSet('batchId', null);
        $hasil = $komponen->get('hasil');
        $this->assertSame(60, $hasil['diimpor']);
    }

    public function test_import_besar_dengan_koneksi_sync_langsung_menampilkan_hasil(): void
    {
        config(['queue.default' => 'sync']);

        $komponen = Livewire::test(BeritaImport::class)
            ->set('kategoriId', $this->kategoriId())
            ->set('berkas', $this->buatCsv(60, 'Sync'))
            ->call('impor');

        $komponen->assertSet('batchId', null);

        $hasil = $komponen->get('hasil');
        $this->assertSame(60, $hasil['diimpor']);
        $this->assertSame('selesai', ImporBeritaBatch::query()->firstOrFail()->status);
    }

    public function test_batch_yang_masih_berjalan_dipulihkan_saat_halaman_dibuka(): void
    {
        $admin = \App\Models\Core\Pengguna::query()->where('email', 'admin@starterkit.test')->firstOrFail();
        $this->actingAs($admin);

        $batch = ImporBeritaBatch::create([
            'pengguna_id' => $admin->id,
            'kategori_id' => $this->kategoriId(),
            'status_publikasi' => 'published',
            'nama_berkas' => 'sedang-jalan.csv',
            'disk' => 'local',
            'path' => 'import-berita/sedang-jalan.csv',
            'status' => 'memproses',
            'total_baris' => 80,
            'siap_impor' => 80,
        ]);

        Livewire::test(BeritaImport::class)
            ->assertSet('batchId', (string) $batch->id)
            ->assertSee('Import diproses di latar belakang')
            ->assertSee('sedang-jalan.csv');
    }

    public function test_halaman_import_dan_panel_antrean_dapat_dirender(): void
    {
        $admin = \App\Models\Core\Pengguna::query()->where('email', 'admin@starterkit.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.berita.import'))
            ->assertOk()
            ->assertSee('Import Berita dari Excel');

        Livewire::test(BeritaImport::class)
            ->set('batchId', 'batch-uji')
            ->set('infoBatch', [
                'id' => 'batch-uji',
                'status' => 'memproses',
                'status_label' => 'Sedang diproses',
                'nama_berkas' => 'monitoring.xlsx',
                'total_baris' => 531,
                'siap_impor' => 500,
                'dilewati_duplikat' => 20,
                'dilewati_invalid' => 11,
                'dibuat_pada' => '26 Nov 2026 10:00',
            ])
            ->assertSee('Import diproses di latar belakang')
            ->assertSee('monitoring.xlsx')
            ->assertSee('531');
    }

    public function test_berkas_tetap_bisa_diproses_setelah_berkas_sementara_hilang(): void
    {
        $csv = $this->buatCsv(3, 'Restart');

        $komponen = Livewire::test(BeritaImport::class)
            ->set('kategoriId', $this->kategoriId())
            ->set('berkas', $csv)
            ->call('prosesPratinjau');

        $komponen->assertSet('sudahPratinjau', true);
        $pathDurable = $komponen->get('pathBerkas');
        $this->assertIsString($pathDurable);
        Storage::disk('local')->assertExists($pathDurable);

        // Simulasikan container restart: berkas sementara Livewire hilang.
        @unlink($csv->getRealPath());

        $komponen->call('impor');

        $komponen->assertHasNoErrors();
        $hasil = $komponen->get('hasil');
        $this->assertSame(3, $hasil['diimpor']);
        Storage::disk('local')->assertMissing($pathDurable);
    }

    public function test_berkas_hilang_menampilkan_pesan_bukan_error_500(): void
    {
        $komponen = Livewire::test(BeritaImport::class)
            ->set('kategoriId', $this->kategoriId())
            ->call('impor');

        $komponen->assertSet('galat', fn ($pesan) => is_string($pesan) && str_contains($pesan, 'unggah ulang'));
        $this->assertSame([], $komponen->get('hasil'));
    }

    public function test_koneksi_pgsql_tidak_memakai_prepared_statement_server(): void
    {
        if (!defined('PDO::PGSQL_ATTR_DISABLE_PREPARES')) {
            $this->markTestSkipped('pdo_pgsql tidak menyediakan PGSQL_ATTR_DISABLE_PREPARES.');
        }

        $opsi = config('database.connections.pgsql.options', []);

        $this->assertTrue($opsi[\PDO::PGSQL_ATTR_DISABLE_PREPARES] ?? false);
    }

    public function test_job_menandai_gagal_bila_berkas_hilang(): void
    {
        config(['queue.default' => 'database']);

        $batch = ImporBeritaBatch::create([
            'pengguna_id' => null,
            'kategori_id' => $this->kategoriId(),
            'status_publikasi' => 'published',
            'nama_berkas' => 'hilang.xlsx',
            'disk' => 'local',
            'path' => 'import-berita/tidak-ada.xlsx',
            'status' => 'menunggu',
            'total_baris' => 60,
        ]);

        ProsesImportBerita::dispatch((string) $batch->id);

        $this->artisan('queue:work', ['--once' => true, '--tries' => 1])->assertSuccessful();

        $batch->refresh();
        $this->assertSame('gagal', $batch->status);
        $this->assertNotEmpty($batch->pesan);
    }

    public function test_transaksi_abort_diulang_dengan_koneksi_baru(): void
    {
        $layanan = app(BeritaImportService::class);
        $panggilan = 0;

        $metode = new \ReflectionMethod($layanan, 'ulangiSaatTransaksiAbort');
        $metode->invoke($layanan, function () use (&$panggilan) {
            $panggilan++;

            if ($panggilan < 3) {
                throw $this->queryException('25P02');
            }
        });

        $this->assertSame(3, $panggilan);
    }

    public function test_galat_database_selain_transaksi_abort_tidak_diulang(): void
    {
        $layanan = app(BeritaImportService::class);
        $panggilan = 0;

        $metode = new \ReflectionMethod($layanan, 'ulangiSaatTransaksiAbort');

        try {
            $metode->invoke($layanan, function () use (&$panggilan) {
                $panggilan++;

                throw $this->queryException('23505');
            });

            $this->fail('Seharusnya QueryException dilempar kembali.');
        } catch (QueryException $e) {
            $this->assertSame('23505', $e->errorInfo[0] ?? null);
        }

        $this->assertSame(1, $panggilan);
    }

    private function queryException(string $sqlState): QueryException
    {
        $pdo = new \PDOException('SQLSTATE[' . $sqlState . ']: pesan uji');
        $pdo->errorInfo = [$sqlState, 7, 'pesan uji'];

        return new QueryException('pgsql', 'insert into "media_berita" ("id") values (?)', ['uji'], $pdo);
    }

    private function kategoriId(): string
    {
        return (string) (KategoriBerita::query()->value('id')
            ?? KategoriBerita::create(['nama_kategori' => 'JABAR NEWS', 'slug' => 'jabar-news'])->id);
    }

    private function buatCsv(int $jumlah, string $prefix): UploadedFile
    {
        $baris = ['Judul Berita,Summary,Content,URL Sumber,Tanggal Terbit,ID,Media Sumber,Sentimen,Skor Sentimen,Status,Keywords,Catatan'];

        for ($i = 1; $i <= $jumlah; $i++) {
            $baris[] = implode(',', [
                '"' . $prefix . ' Berita ' . $i . '"',
                '"Ringkasan berita ' . $i . '"',
                '"<p>Konten berita ' . $i . '</p>"',
                'https://example.test/' . strtolower($prefix) . '/' . $i,
                '2026-11-20 10:00:00',
                'TEST-QUEUE-' . $i,
                'Media Uji',
                'neutral',
                '0.000',
                'Published',
                'uji',
                '-',
            ]);
        }

        return UploadedFile::fake()->createWithContent(strtolower($prefix) . '.csv', implode("\n", $baris) . "\n");
    }
}
