<?php

namespace App\Console\Commands;

use App\Models\Content\Berita;
use App\Models\Content\BeritaSumber;
use App\Models\Content\TulisUlangAiBatch;
use App\Models\Core\PengaturanSitus;
use App\Services\Berita\PublikasiBerita;
use Illuminate\Console\Command;
use Throwable;

/**
 * Menerbitkan artikel yang jadwal publikasinya sudah jatuh tempo.
 *
 * Hanya menyentuh draft ber-jadwal, dengan kill switch global
 * `integrasi_berita_auto_publish_aktif` (default mati). Transisi memakai
 * PublikasiBerita sehingga tidak mungkin dobel dan broadcast mengikuti
 * `publish_broadcast` per sumber.
 */
class BeritaTerbitkan extends Command
{
    protected $signature = 'berita:terbitkan {--limit=50 : Maksimum artikel per eksekusi}';

    protected $description = 'Terbitkan artikel draft yang jadwal publikasinya sudah jatuh tempo';

    public function handle(PublikasiBerita $publikasi): int
    {
        $aktif = '0';

        try {
            $aktif = (string) PengaturanSitus::ambil('integrasi_berita_auto_publish_aktif', '0');
        } catch (Throwable) {
            // Pengaturan belum tersedia: anggap mati.
        }

        if ($aktif !== '1') {
            $this->info('Auto-publish dilewati: sakelar global mati.');

            return self::SUCCESS;
        }

        $batas = max(1, min(200, (int) $this->option('limit')));

        $daftar = Berita::query()
            ->with('sumberIntegrasi')
            ->where('status_publikasi', 'draft')
            ->whereNotNull('jadwal_publikasi_pada')
            ->where('jadwal_publikasi_pada', '<=', now())
            ->orderBy('jadwal_publikasi_pada')
            ->limit($batas)
            ->get();

        $terbit = 0;
        $dilewati = 0;
        $gagal = 0;

        // Artikel yang masih menunggu/dalam proses rewrite AI tidak boleh terbit dulu.
        $menungguRewrite = TulisUlangAiBatch::query()
            ->whereIn('status', [TulisUlangAiBatch::STATUS_MENUNGGU, TulisUlangAiBatch::STATUS_MEMPROSES])
            ->pluck('berita_ids')
            ->flatten()
            ->map(fn ($id) => (string) $id)
            ->filter()
            ->unique()
            ->flip();

        foreach ($daftar as $berita) {
            /** @var BeritaSumber|null $sumber */
            $sumber = $berita->sumberIntegrasi;

            if ($menungguRewrite->has((string) $berita->id)) {
                // Jadwal dibiarkan; job rewrite akan menyegarkan jadwal setelah selesai.
                $dilewati++;
                $this->line('Dilewati (menunggu rewrite AI): ' . $berita->judul);
                continue;
            }

            if (! $sumber) {
                // Artikel yatim (sumber dihapus) tidak diterbitkan otomatis.
                $publikasi->batalkanJadwal($berita);
                $dilewati++;
                $this->warn('Dilewati (sumber tidak ditemukan): ' . $berita->judul);
                continue;
            }

            if (! $sumber->publishOtomatisAktif()) {
                $publikasi->batalkanJadwal($berita);
                $dilewati++;
                $this->line('Dilewati (auto-publish sumber nonaktif): ' . $berita->judul);
                continue;
            }

            try {
                if ($publikasi->terbitkan($berita, BeritaSumber::SUMBER_PUBLIKASI_CRON, (bool) $sumber->publish_broadcast)) {
                    $terbit++;
                    $this->line('Terbit: ' . $berita->judul);
                } else {
                    $dilewati++;
                    $this->line('Dilewati (sudah terbit/tidak memenuhi): ' . $berita->judul);
                }
            } catch (Throwable $e) {
                $gagal++;
                report($e);
                $this->error('Gagal menerbitkan: ' . $berita->judul);
            }
        }

        $this->info(sprintf(
            'Selesai: %d terbit, %d dilewati, %d gagal dari %d jatuh tempo.',
            $terbit,
            $dilewati,
            $gagal,
            $daftar->count()
        ));

        return self::SUCCESS;
    }
}