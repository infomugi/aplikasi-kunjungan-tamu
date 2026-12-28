<?php

namespace App\Jobs;

use App\Models\Content\Berita;
use App\Models\Content\TagAiBatch;
use App\Services\BeritaGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProsesTagAi implements ShouldQueue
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

        $batch = TagAiBatch::find($this->batchId);

        if (! $batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => TagAiBatch::STATUS_MEMPROSES,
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

        try {
            foreach ($daftarId as $id) {
                $batch->refresh();

                if ($batch->status !== TagAiBatch::STATUS_MEMPROSES) {
                    break;
                }

                $berita = Berita::find($id);

                if (! $berita) {
                    $gagal++;
                    $log[] = [
                        'judul' => 'Artikel tidak ditemukan',
                        'status' => 'gagal',
                        'pesan' => 'Artikel sudah dihapus atau tidak tersedia.',
                        'tag_baru' => 0,
                    ];
                } else {
                    $mulaiItem = microtime(true);

                    try {
                        $hasil = $generator->tagOtomatis(
                            (string) $berita->judul,
                            (string) $berita->ringkasan,
                            (string) $berita->isi_konten,
                            $model
                        );
                    } catch (Throwable $e) {
                        $hasil = [
                            'success' => false,
                            'message' => 'Terjadi kesalahan saat menghubungi layanan AI.',
                        ];
                        report($e);
                    }

                    if ($hasil['success'] ?? false) {
                        $lama = $berita->tag_entitas_grup;
                        [$gabungan, $jumlahBaru] = self::gabungTag($lama, is_array($hasil['hasil'] ?? null) ? $hasil['hasil'] : []);

                        if ($jumlahBaru > 0) {
                            $berita->forceFill([
                                'tag_entitas' => $gabungan,
                                'tag' => collect($gabungan)->flatten()->values()->all(),
                            ])->save();
                        }

                        $berhasil++;
                        $log[] = [
                            'berita_id' => (string) $berita->id,
                            'judul' => (string) $berita->judul,
                            'status' => 'berhasil',
                            'pesan' => $jumlahBaru > 0
                                ? "{$jumlahBaru} tag baru ditambahkan."
                                : 'Tidak ada tag baru; entitas sudah terdaftar.',
                            'tag_baru' => $jumlahBaru,
                            'durasi' => (int) round(microtime(true) - $mulaiItem),
                        ];
                    } else {
                        $gagal++;
                        $log[] = [
                            'berita_id' => (string) $berita->id,
                            'judul' => (string) $berita->judul,
                            'status' => 'gagal',
                            'pesan' => (string) ($hasil['message'] ?? 'AI gagal mengekstrak tag.'),
                            'tag_baru' => 0,
                            'durasi' => (int) round(microtime(true) - $mulaiItem),
                        ];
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

            if ($batch->status === TagAiBatch::STATUS_MEMPROSES) {
                $batch->forceFill([
                    'status' => TagAiBatch::STATUS_SELESAI,
                    'selesai_pada' => now(),
                ])->save();
            } elseif ($batch->status === TagAiBatch::STATUS_DIBATALKAN && $batch->selesai_pada === null) {
                $batch->forceFill(['selesai_pada' => now()])->save();
            }
        } catch (Throwable $e) {
            $batch->forceFill([
                'status' => TagAiBatch::STATUS_GAGAL,
                'pesan' => 'Terjadi kesalahan saat memproses tag AI di latar belakang.',
                'selesai_pada' => now(),
            ])->save();

            report($e);
        }
    }

    /**
     * Gabungkan tag lama dengan hasil AI tanpa duplikat, maksimum 8 per kelompok.
     *
     * @param  array<string,array<int,string>>  $lama
     * @param  array<string,mixed>  $baru
     * @return array{0: array<string,array<int,string>>, 1: int}
     */
    public static function gabungTag(array $lama, array $baru): array
    {
        $hasil = [];
        $jumlahBaru = 0;

        foreach (array_keys(Berita::JENIS_TAG) as $jenis) {
            $grup = [];
            $kunciAda = [];

            foreach ((array) ($lama[$jenis] ?? []) as $tag) {
                $tag = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $tag)) ?? '');

                if (mb_strlen($tag) < 2 || isset($kunciAda[mb_strtolower($tag)])) {
                    continue;
                }

                $grup[] = mb_substr($tag, 0, 80);
                $kunciAda[mb_strtolower($tag)] = true;
            }

            foreach ((array) ($baru[$jenis] ?? []) as $tag) {
                $tag = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $tag)) ?? '');
                $kunci = mb_strtolower($tag);

                if (mb_strlen($tag) < 2 || isset($kunciAda[$kunci]) || count($grup) >= 8) {
                    continue;
                }

                $grup[] = mb_substr($tag, 0, 80);
                $kunciAda[$kunci] = true;
                $jumlahBaru++;
            }

            $hasil[$jenis] = array_values($grup);
        }

        return [$hasil, $jumlahBaru];
    }

    public function failed(?Throwable $e): void
    {
        $batch = TagAiBatch::find($this->batchId);

        if (! $batch || $batch->sudahSelesai()) {
            return;
        }

        $batch->forceFill([
            'status' => TagAiBatch::STATUS_GAGAL,
            'pesan' => 'Proses antrean berhenti sebelum selesai. Silakan jalankan ulang.',
            'selesai_pada' => now(),
        ])->save();
    }
}