<?php

namespace App\Jobs;

use App\Exceptions\PromosiBeritaException;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Content\TulisUlangItemSinkron;
use App\Services\Berita\PromosiSinkronBerita;
use App\Services\Berita\KontenBeritaService;
use App\Services\BeritaGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Menulis ulang AI untuk item di tabel penampungan (Fase 4).
 *
 * Hasil masuk ke `judul_hasil`/`isi_hasil`; naskah asli tidak pernah diubah.
 * Bila sumber memakai mode promosi otomatis, item langsung dipromosikan
 * setelah percobaan rewrite selesai (berhasil maupun gagal).
 */
class ProsesRewriteItemSinkron implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    public bool $failOnTimeout = true;

    public function __construct(public string $batchId) {}

    public function handle(): void
    {
        @set_time_limit(1800);

        $batch = TulisUlangItemSinkron::find($this->batchId);

        if (! $batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => TulisUlangItemSinkron::STATUS_MEMPROSES,
            'dimulai_pada' => now(),
            'pesan' => null,
        ])->save();

        $generator = app(BeritaGeneratorService::class);
        $promosi = app(PromosiSinkronBerita::class);
        $konten = app(KontenBeritaService::class);
        $daftarId = is_array($batch->item_ids) ? $batch->item_ids : [];
        $log = is_array($batch->log) ? $batch->log : [];
        $diproses = (int) $batch->diproses;
        $berhasil = (int) $batch->berhasil;
        $gagal = (int) $batch->gagal;
        $model = $batch->model ?: null;
        $gaya = (string) $batch->gaya_bahasa;
        $gayaJudul = (string) ($batch->gaya_judul ?: $gaya);
        $gayaIsi = (string) ($batch->gaya_isi ?: $gaya);
        $sumber = $batch->sumber;

        try {
            foreach ($daftarId as $id) {
                $batch->refresh();

                if ($batch->status !== TulisUlangItemSinkron::STATUS_MEMPROSES) {
                    break;
                }

                $item = BeritaSinkronItem::find($id);

                if (! $item) {
                    $gagal++;
                    $log[] = [
                        'judul' => 'Item tidak ditemukan',
                        'status' => 'gagal',
                        'pesan' => 'Item penampungan sudah dihapus atau tidak tersedia.',
                    ];
                } elseif ($item->sudahDipromosikan() || $item->status === BeritaSinkronItem::STATUS_DITOLAK) {
                    $log[] = [
                        'item_id' => (string) $item->id,
                        'judul' => (string) $item->judul_asli,
                        'status' => 'dilewati',
                        'pesan' => 'Item sudah dipromosikan/ditolak sebelum rewrite berjalan.',
                    ];
                } else {
                    $sebelum = [
                        'judul' => (string) $item->judul_asli,
                        'isi_konten' => (string) $item->isi_asli,
                    ];
                    $mulaiItem = microtime(true);

                    try {
                        $hasil = $generator->tulisUlang(
                            $sebelum['judul'],
                            (string) ($item->ringkasan ?? ''),
                            $sebelum['isi_konten'],
                            $model,
                            $gaya,
                            $gayaJudul,
                            $gayaIsi,
                            null,
                            $item->jejakMediaKonteks()
                        );
                    } catch (Throwable $e) {
                        $hasil = [
                            'success' => false,
                            'message' => 'Terjadi kesalahan saat menghubungi layanan AI.',
                        ];
                        report($e);
                    }

                    $durasi = (int) round(microtime(true) - $mulaiItem);

                    if ($hasil['success'] ?? false) {
                        $naskah = is_array($hasil['hasil'] ?? null) ? $hasil['hasil'] : [];
                        $judulBaru = trim((string) ($naskah['judul'] ?? ''));
                        $isiBaru = trim((string) ($naskah['isi_konten'] ?? ''));

                        // F-8 (§26.2a): boilerplate yang ikut disalin model
                        // ("### Terbaru Lainnya ###" dan sejenisnya) dibuang
                        // sebelum disimpan supaya pratinjau penampungan dan
                        // artikel hasil promosi tidak mewarisinya. Naskah yang
                        // menjadi kosong tetap memakai keluaran model apa adanya.
                        if ($isiBaru !== '') {
                            $tersih = trim((string) ($konten->bersihkanBoilerplate($isiBaru)['html'] ?? ''));
                            $isiBaru = $tersih !== '' ? $tersih : $isiBaru;
                        }

                        $item->forceFill([
                            'judul_hasil' => $judulBaru !== '' ? mb_substr($judulBaru, 0, 255) : null,
                            'isi_hasil' => $isiBaru !== '' ? $isiBaru : null,
                            'sebelum_rewrite' => $sebelum,
                            'sesudah_rewrite' => [
                                'judul' => $judulBaru !== '' ? $judulBaru : $sebelum['judul'],
                                'isi_konten' => $isiBaru !== '' ? $isiBaru : $sebelum['isi_konten'],
                                // Penanda untuk editor: judul hampir sama dengan
                                // aslinya, atau hasil memakai model cadangan.
                                'mirip_tingkat' => $generator->miripTingkat($sebelum['judul'], $judulBaru),
                                'model' => (string) ($hasil['model'] ?? $model),
                                'fallback' => (bool) ($hasil['fallback'] ?? false),
                                'jumlah_permintaan' => (int) ($hasil['jumlah_permintaan'] ?? 1),
                            ],
                            'status_rewrite' => BeritaSinkronItem::REWRITE_BERHASIL,
                            'alasan_rewrite' => null,
                            'diperbarui_pada' => now(),
                        ])->save();

                        $berhasil++;
                        $log[] = [
                            'item_id' => (string) $item->id,
                            'judul' => mb_substr((string) $item->judul_tampil, 0, 120),
                            'status' => 'berhasil',
                            'pesan' => (string) ($hasil['message'] ?? 'Naskah berhasil ditulis ulang.'),
                            'mirip_tingkat' => $generator->miripTingkat($sebelum['judul'], $judulBaru),
                            'jumlah_permintaan' => (int) ($hasil['jumlah_permintaan'] ?? 1),
                            'durasi' => $durasi,
                        ];
                    } else {
                        $pesan = (string) ($hasil['message'] ?? 'AI gagal menulis ulang naskah.');

                        $item->forceFill([
                            'sebelum_rewrite' => $sebelum,
                            'sesudah_rewrite' => null,
                            'status_rewrite' => BeritaSinkronItem::REWRITE_GAGAL,
                            'alasan_rewrite' => mb_substr($pesan, 0, 500),
                            'diperbarui_pada' => now(),
                        ])->save();

                        $gagal++;
                        $log[] = [
                            'item_id' => (string) $item->id,
                            'judul' => mb_substr((string) $item->judul_asli, 0, 120),
                            'status' => 'gagal',
                            'pesan' => $pesan,
                            // Bukti beban tagihan: >1 berarti model utama gagal
                            // lalu model cadangan ikut dipanggil.
                            'jumlah_permintaan' => (int) ($hasil['jumlah_permintaan'] ?? 1),
                            'durasi' => $durasi,
                        ];
                    }

                    $log = $this->promosikanBilaOtomatis($promosi, $item->refresh(), $log);
                }

                $diproses++;

                $batch->forceFill([
                    'diproses' => $diproses,
                    'berhasil' => $berhasil,
                    'gagal' => $gagal,
                    'log' => array_slice($log, -200),
                ])->save();
            }

            $batch->refresh();

            if ($batch->status === TulisUlangItemSinkron::STATUS_MEMPROSES) {
                $batch->forceFill([
                    'status' => TulisUlangItemSinkron::STATUS_SELESAI,
                    'selesai_pada' => now(),
                    'pesan' => sprintf('%d berhasil, %d gagal dari %d item.', $berhasil, $gagal, $diproses),
                ])->save();
            } elseif ($batch->status === TulisUlangItemSinkron::STATUS_DIBATALKAN && $batch->selesai_pada === null) {
                $batch->forceFill(['selesai_pada' => now()])->save();
            }
        } catch (Throwable $e) {
            $batch->forceFill([
                'status' => TulisUlangItemSinkron::STATUS_GAGAL,
                'pesan' => 'Terjadi kesalahan saat memproses tulis ulang item penampungan.',
                'selesai_pada' => now(),
            ])->save();

            report($e);
        }
    }

    /**
     * @param  array<int,array<string,mixed>>  $log
     * @return array<int,array<string,mixed>>
     */
    private function promosikanBilaOtomatis(PromosiSinkronBerita $promosi, BeritaSinkronItem $item, array $log): array
    {
        $sumber = $item->sumber;

        if (! $sumber instanceof BeritaSumber || ! $sumber->promosiOtomatisAktif()) {
            return $log;
        }

        try {
            $berita = $promosi->promosikanOtomatis($item);

            if ($berita !== null) {
                $log[] = [
                    'item_id' => (string) $item->id,
                    'judul' => mb_substr((string) $item->judul_tampil, 0, 120),
                    'status' => 'dipromosikan',
                    'pesan' => 'Item dipindahkan otomatis ke Berita (mode '.$sumber->auto_publish.').',
                ];
            }
        } catch (PromosiBeritaException $e) {
            $log[] = [
                'item_id' => (string) $item->id,
                'judul' => mb_substr((string) $item->judul_asli, 0, 120),
                'status' => 'promosi_gagal',
                'pesan' => $e->getMessage(),
            ];
        } catch (Throwable $e) {
            report($e);
            $log[] = [
                'item_id' => (string) $item->id,
                'judul' => mb_substr((string) $item->judul_asli, 0, 120),
                'status' => 'promosi_gagal',
                'pesan' => 'Promosi otomatis gagal karena kesalahan internal.',
            ];
        }

        return $log;
    }

    public function failed(?Throwable $e): void
    {
        $batch = TulisUlangItemSinkron::find($this->batchId);

        if (! $batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => TulisUlangItemSinkron::STATUS_GAGAL,
            'pesan' => 'Proses antrean berhenti sebelum selesai. Item yang belum ditulis ulang tetap di penampungan.',
            'selesai_pada' => now(),
        ])->save();

        // Item yang belum sempat diproses tetap dipromosikan bila sumber
        // memakai mode otomatis, agar alur tidak menggantung selamanya.
        $promosi = app(PromosiSinkronBerita::class);
        foreach ((array) ($batch->item_ids ?? []) as $id) {
            $item = BeritaSinkronItem::find($id);

            if ($item === null) {
                continue;
            }

            // Beri kesempatan tulis ulang ulang: status 'dijadwalkan' yang
            // menggantung akan memblokir tombol Tulis Ulang AI di UI.
            if ($item->status === BeritaSinkronItem::STATUS_MENUNGGU
                && $item->status_rewrite === BeritaSinkronItem::REWRITE_DIJADWALKAN) {
                $item->forceFill([
                    'status_rewrite' => BeritaSinkronItem::REWRITE_GAGAL,
                    'alasan_rewrite' => 'Antrean berhenti sebelum item ini selesai ditulis ulang.',
                    'diperbarui_pada' => now(),
                ])->save();
            }

            try {
                $promosi->promosikanOtomatis($item);
            } catch (Throwable) {
                // Kegagalan promosi pengganti cukup dibiarkan; editor melihat item.
            }
        }
    }
}
