<?php

namespace App\Jobs;

use App\Models\Content\Berita;
use App\Models\Content\BeritaSumber;
use App\Models\Content\RiwayatTulisUlangBerita;
use App\Models\Content\TulisUlangAiBatch;
use App\Services\Berita\PublikasiBerita;
use App\Services\BeritaGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProsesTulisUlangAi implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    public bool $failOnTimeout = true;

    public function __construct(public string $batchId)
    {
    }

    public function handle(): void
    {
        @set_time_limit(1800);

        $batch = TulisUlangAiBatch::find($this->batchId);

        if (! $batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => TulisUlangAiBatch::STATUS_MEMPROSES,
            'dimulai_pada' => now(),
            'pesan' => null,
        ])->save();

        $generator = app(BeritaGeneratorService::class);
        $daftarId = is_array($batch->berita_ids) ? $batch->berita_ids : [];
        $log = is_array($batch->log) ? $batch->log : [];
        $diproses = (int) $batch->diproses;
        $berhasil = (int) $batch->berhasil;
        $gagal = (int) $batch->gagal;
        $model = $batch->model ?: null;
        $gaya = (string) $batch->gaya_bahasa;
        $gayaJudul = (string) ($batch->gaya_judul ?: $gaya);
        $gayaIsi = (string) ($batch->gaya_isi ?: $gaya);

        try {
            foreach ($daftarId as $id) {
                $batch->refresh();

                if ($batch->status !== TulisUlangAiBatch::STATUS_MEMPROSES) {
                    break;
                }

                $berita = Berita::withTrashed()->find($id);

                if (! $berita) {
                    $gagal++;
                    $log[] = [
                        'judul' => 'Artikel tidak ditemukan',
                        'status' => 'gagal',
                        'pesan' => 'Artikel sudah dihapus atau tidak tersedia.',
                    ];
                } elseif ($berita->trashed()) {
                    // Artikel di sampah tidak ditulis ulang; catat eksplisit agar
                    // batch tidak "gagal diam-diam" tanpa jejak.
                    $gagal++;
                    $entri = [
                        'berita_id' => (string) $berita->id,
                        'judul' => (string) $berita->judul,
                        'status' => 'gagal',
                        'pesan' => 'Artikel sudah dihapus (ada di sampah); tulis ulang dilewati.',
                        'durasi' => 0,
                        'sebelum' => [
                            'judul' => (string) $berita->judul,
                            'isi_konten' => (string) $berita->isi_konten,
                        ],
                        'sesudah' => null,
                    ];
                    $log[] = $entri;
                    $this->catatRiwayat($batch, $entri, $gaya, $gayaJudul, $gayaIsi, $model);
                } else {
                    $sebelum = [
                        'judul' => (string) $berita->judul,
                        'isi_konten' => (string) $berita->isi_konten,
                    ];
                    $mulaiItem = microtime(true);

                    try {
                        $hasil = $generator->tulisUlang(
                            $sebelum['judul'],
                            (string) $berita->ringkasan,
                            $sebelum['isi_konten'],
                            $model,
                            $gaya,
                            $gayaJudul,
                            $gayaIsi
                        );
                    } catch (Throwable $e) {
                        $hasil = [
                            'success' => false,
                            'message' => 'Terjadi kesalahan saat menghubungi layanan AI.',
                        ];
                        report($e);
                    }

                    if ($hasil['success'] ?? false) {
                        $naskah = is_array($hasil['hasil'] ?? null) ? $hasil['hasil'] : [];
                        $judulBaru = trim((string) ($naskah['judul'] ?? ''));
                        $isiBaru = trim((string) ($naskah['isi_konten'] ?? ''));

                        // Slug & ringkasan dibiarkan agar tautan dan sinopsis tidak berubah.
                        $berita->forceFill([
                            'judul' => mb_substr($judulBaru !== '' ? $judulBaru : $berita->judul, 0, 255),
                            'isi_konten' => $isiBaru !== '' ? $isiBaru : $berita->isi_konten,
                        ])->save();

                        $berhasil++;
                        $entri = [
                            'berita_id' => (string) $berita->id,
                            'judul' => (string) $berita->judul,
                            'status' => 'berhasil',
                            'pesan' => (string) ($hasil['message'] ?? 'Naskah berhasil ditulis ulang.'),
                            'durasi' => (int) round(microtime(true) - $mulaiItem),
                            'sebelum' => $sebelum,
                            'sesudah' => [
                                'judul' => (string) $berita->judul,
                                'isi_konten' => (string) $berita->isi_konten,
                            ],
                        ];
                        $log[] = $entri;
                        $this->catatRiwayat($batch, $entri, $gaya, $gayaJudul, $gayaIsi, $model);
                        $this->jadwalkanPublikasi($berita, $batch);
                    } else {
                        $gagal++;
                        $entri = [
                            'berita_id' => (string) $berita->id,
                            'judul' => (string) $berita->judul,
                            'status' => 'gagal',
                            'pesan' => (string) ($hasil['message'] ?? 'AI gagal menulis ulang naskah.'),
                            'durasi' => (int) round(microtime(true) - $mulaiItem),
                            'sebelum' => $sebelum,
                            'sesudah' => null,
                        ];
                        $log[] = $entri;
                        $this->catatRiwayat($batch, $entri, $gaya, $gayaJudul, $gayaIsi, $model);
                        $this->jadwalkanPublikasi($berita, $batch);
                    }
                }

                $diproses++;

                $batch->forceFill([
                    'diproses' => $diproses,
                    'berhasil' => $berhasil,
                    'gagal' => $gagal,
                    'log' => $log,
                ])->save();
            }

            $batch->refresh();

            if ($batch->status === TulisUlangAiBatch::STATUS_MEMPROSES) {
                $batch->forceFill([
                    'status' => TulisUlangAiBatch::STATUS_SELESAI,
                    'selesai_pada' => now(),
                ])->save();
            } elseif ($batch->status === TulisUlangAiBatch::STATUS_DIBATALKAN && $batch->selesai_pada === null) {
                $batch->forceFill(['selesai_pada' => now()])->save();
            }
        } catch (Throwable $e) {
            $batch->forceFill([
                'status' => TulisUlangAiBatch::STATUS_GAGAL,
                'pesan' => 'Terjadi kesalahan saat memproses Tulis Ulang AI di latar belakang.',
                'selesai_pada' => now(),
            ])->save();

            report($e);
        }
    }

    /**
     * @param  array<string,mixed>  $entri
     */
    private function catatRiwayat(
        TulisUlangAiBatch $batch,
        array $entri,
        string $gaya,
        string $gayaJudul,
        string $gayaIsi,
        ?string $model
    ): void {
        try {
            RiwayatTulisUlangBerita::create([
                'berita_id' => $entri['berita_id'],
                'batch_id' => (string) $batch->id,
                'sumber' => $batch->asal === 'sinkron_api' ? 'Sinkron API' : 'Bulk AI Writer',
                'pengguna_id' => $batch->pengguna_id,
                'gaya_bahasa' => $gaya,
                'gaya_judul' => $gayaJudul,
                'gaya_isi' => $gayaIsi,
                'model' => $model,
                'status' => $entri['status'],
                'pesan' => $entri['pesan'],
                'durasi' => $entri['durasi'],
                'sebelum' => $entri['sebelum'],
                'sesudah' => $entri['sesudah'],
            ]);
        } catch (Throwable $e) {
            // Riwayat tidak boleh menggagalkan proses tulis ulang itu sendiri.
            report($e);
        }
    }

    /**
     * Artikel sumber yang auto-publish-nya 'langsung'/'terjadwal' baru diberi
     * jadwal setelah rewrite selesai (berhasil maupun gagal), supaya tidak ada
     * artikel terbit dengan isi yang belum ditulis ulang.
     */
    private function jadwalkanPublikasi(Berita $berita, TulisUlangAiBatch $batch): void
    {
        try {
            $sumberId = (string) ($batch->sumber_id ?? '');
            if ($sumberId === '') {
                return;
            }

            $sumber = BeritaSumber::find($sumberId);
            if (!$sumber || !$sumber->publishOtomatisAktif()) {
                return;
            }

            app(PublikasiBerita::class)->jadwalkan($berita, $sumber);
        } catch (Throwable $e) {
            // Penjadwalan tidak boleh menggagalkan rewrite yang sudah tersimpan.
            report($e);
        }
    }

    public function failed(?Throwable $e): void
    {
        $batch = TulisUlangAiBatch::find($this->batchId);

        if (! $batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => TulisUlangAiBatch::STATUS_GAGAL,
            'pesan' => 'Proses antrean berhenti sebelum selesai. Silakan jalankan ulang.',
            'selesai_pada' => now(),
        ])->save();

        // Batch berhenti total: artikel yang belum sempat ditulis ulang tetap
        // dijadwalkan agar alur auto-publish tidak menggantung selamanya.
        $daftarId = is_array($batch->berita_ids) ? $batch->berita_ids : [];
        foreach ($daftarId as $id) {
            $berita = Berita::withTrashed()->find($id);
            if ($berita !== null && ! $berita->trashed()) {
                $this->jadwalkanPublikasi($berita, $batch);
            }
        }
    }
}