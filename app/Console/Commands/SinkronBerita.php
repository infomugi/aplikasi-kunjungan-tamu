<?php

namespace App\Console\Commands;

use App\Models\Content\BeritaSumber;
use App\Models\Content\BeritaSumberKeyword;
use App\Models\Core\PengaturanSitus;
use App\Services\Berita\KuotaHarianBerita;
use App\Services\Berita\SinkronkanBeritaSumber;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Sinkronisasi terjadwal sumber berita eksternal.
 *
 * Dijalankan tiap menit oleh scheduler; hanya sumber yang jatuh tempo
 * (berdasarkan interval_menit masing-masing) yang benar-benar diambil.
 *
 * FR-19.5 §25: jalur otomatis hanya memakai keyword yang diaktifkan untuk
 * integrasi otomatis (`berita_sumber_keyword.dipilih`), dibatasi
 * `berita_sumber.maks_per_hari` per hari WIB, dan hasilnya selalu draft.
 * `--dry-run` membaca rencana tanpa satu panggilan API dan tanpa menulis baris.
 */
class SinkronBerita extends Command
{
    protected $signature = 'berita:sinkron {--sumber= : ID sumber berita tertentu} '
        . '{--dry-run : Rencana run saja: keyword aktif + kuota harian, tanpa panggilan API dan tanpa menulis baris}';

    protected $description = 'Sinkronkan berita dari sumber API/RSS eksternal sesuai jadwal.';

    public function handle(SinkronkanBeritaSumber $layanan): int
    {
        $id = $this->option('sumber');
        $kering = (bool) $this->option('dry-run');

        try {
            $aktif = (string) PengaturanSitus::ambil('integrasi_berita_aktif', '0') === '1';
        } catch (Throwable $e) {
            $this->warn('Pengaturan integrasi berita belum dapat dibaca: ' . $e->getMessage());

            return self::SUCCESS;
        }

        // Sinkron terjadwal mengikuti sakelar global; permintaan eksplisit
        // --sumber tetap dilayani agar operator dapat menguji satu sumber.
        if (!$aktif && !$id && !$kering) {
            $this->info('Integrasi berita sedang nonaktif. Sinkron terjadwal dilewati.');

            return self::SUCCESS;
        }

        $permintaan = BeritaSumber::query()->where('aktif', true);

        if ($id) {
            $permintaan->whereKey($id);
        } else {
            $permintaan->where('sinkron_otomatis', true);
        }

        $daftar = $permintaan->orderBy('nama')->get();

        // Pada mode kering, filter jatuh tempo hanya ditampilkan, bukan menyaring:
        // operator harus melihat rencana penuh.
        if (!$id && !$kering) {
            $daftar = $daftar->filter(fn (BeritaSumber $sumber) => $sumber->jatuhTempo())->values();
        }

        if ($daftar->isEmpty()) {
            $this->info('Tidak ada sumber berita yang jatuh tempo.');

            return self::SUCCESS;
        }

        if ($kering) {
            return $this->tampilkanRencana($daftar, $aktif);
        }

        foreach ($daftar as $sumber) {
            try {
                $batch = $layanan->sinkron($sumber, null, 'cron');
                $this->info(sprintf(
                    '[OK] %s: %d diimpor, %d duplikat, %d invalid, %d gagal.',
                    $sumber->nama,
                    (int) $batch->diimpor,
                    (int) $batch->dilewati_duplikat,
                    (int) $batch->gagal
                ));

                // §25.3.3 — saat kuota habis cron berhenti intake; alasannya
                // ditulis eksplisit agar tidak terlihat seperti sumber kosong.
                if ($pesan = $layanan->pesanKuotaTerakhir()) {
                    $this->warn('[KUOTA] ' . $sumber->nama . ': ' . $pesan);
                }
            } catch (Throwable $e) {
                $this->error("[GAGAL] {$sumber->nama}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    /**
     * §25.5 V49 — rencana run tanpa panggilan API dan tanpa menulis baris.
     * Hanya keyword yang diaktifkan untuk integrasi otomatis yang disebutkan,
     * dan jumlahnya dibatasi kuota harian sumber.
     *
     * @param  Collection<int, BeritaSumber>  $daftar
     */
    private function tampilkanRencana(Collection $daftar, bool $sakelarGlobal): int
    {
        $kuota = app(KuotaHarianBerita::class);

        $this->warn('MODE KERING — tidak ada panggilan API, tidak ada baris yang ditulis.');
        $this->line('Sakelar global integrasi_berita_aktif: ' . ($sakelarGlobal ? 'AKTIF' : 'NONAKTIF (run terjadwal akan dilewati)'));

        foreach ($daftar as $sumber) {
            $laporan = $kuota->laporan($sumber);
            $batasRun = max(1, (int) $sumber->batas_per_run);
            $akan = min($batasRun, (int) $laporan['sisa']);

            $aktif = $sumber->memakaiKeywordNews()
                ? BeritaSumberKeyword::query()
                    ->where('berita_sumber_id', $sumber->id)
                    ->where('dipilih', true)
                    ->orderBy('label')
                    ->pluck('label', 'keyword_id')
                    ->all()
                : [];

            $this->table(
                ['Sumber', 'Mode', 'Jatuh tempo', 'Keyword aktif', 'Batas per run', 'Promosi otomatis hari ini', 'Batas per hari', 'Sisa', 'Diambil run ini'],
                [[
                    $sumber->nama,
                    $sumber->memakaiKeywordNews() ? 'keyword_news' : (string) $sumber->mode,
                    $sumber->jatuhTempo() ? 'ya' : 'tidak',
                    $sumber->memakaiKeywordNews() ? count($aktif) : 'n/a',
                    $batasRun,
                    $laporan['terpakai'] . '/' . $laporan['batas'],
                    $laporan['batas'],
                    $laporan['sisa'],
                    $akan,
                ]]
            );

            if ($sumber->memakaiKeywordNews()) {
                if ($aktif === []) {
                    $this->error('  Belum ada keyword diaktifkan — run ini mengambil 0 item (tidak ada fallback ke seluruh keyword).');
                } else {
                    foreach ($aktif as $label) {
                        $this->line('  · keyword aktif: ' . ($label !== '' ? $label : '(tanpa label)'));
                    }
                }
            }

            if ((int) $laporan['sisa'] <= 0) {
                $this->warn('  ' . (string) $laporan['pesan']);
            } else {
                $this->line('  Kuota dihitung sejak ' . $laporan['awal_wib'] . ' WIB (cross-check artikel cron: ' . $laporan['terpakai_silang'] . ').');
            }

            $this->line('  Hasil alur otomatis: draft — tanpa penayangan otomatis, tanpa rewrite AI (0 panggilan berbayar).');
        }

        return self::SUCCESS;
    }
}
