<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Pemicu HTTP untuk perintah terjadwal berita.
 *
 * Vercel Cron hanya mengirim GET ke path proyek, dan pada plan Hobby frekuensi
 * dibatasi sekali sehari, jadi endpoint ini juga dipakai pemicu eksternal
 * (GitHub Actions, cron-job.org) agar interval per sumber tetap berarti.
 * Autorisasi memakai header `Authorization: Bearer <CRON_SECRET>` yang
 * otomatis dikirim Vercel bila env CRON_SECRET ada.
 */
class CronBeritaController extends Controller
{
    public function sinkron(): JsonResponse
    {
        return $this->jalankan('berita:sinkron');
    }

    public function terbitkan(): JsonResponse
    {
        return $this->jalankan('berita:terbitkan');
    }

    private function jalankan(string $perintah): JsonResponse
    {
        $rahasia = (string) config('services.cron.secret', '');

        if ($rahasia === '') {
            return response()->json([
                'sukses' => false,
                'pesan' => 'CRON_SECRET belum dikonfigurasi di server.',
            ], 503);
        }

        if (! hash_equals($rahasia, (string) request()->bearerToken())) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Token cron tidak valid.',
            ], 401);
        }

        try {
            $kode = Artisan::call($perintah);
            $keluaran = trim(Artisan::output());
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'sukses' => false,
                'pesan' => "Perintah {$perintah} gagal dijalankan.",
                'data' => ['error' => $e->getMessage()],
            ], 500);
        }

        return response()->json([
            'sukses' => $kode === 0,
            'pesan' => "Perintah {$perintah} selesai.",
            'data' => [
                'kode' => $kode,
                'keluaran' => $keluaran,
                'waktu' => now()->toIso8601String(),
            ],
        ]);
    }
}
