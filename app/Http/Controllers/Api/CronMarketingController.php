<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Pemicu HTTP untuk `marketing:dispatch`.
 *
 * Container produksi (Vercel) tidak menjalankan scheduler maupun worker
 * antrean, jadi tanpa pemicu luar outbox kampanye dan inbox webhook yang
 * tertahan tidak pernah dikuras. Endpoint ini memakai mode `--inline` supaya
 * pekerjaan benar-benar selesai pada request, bukan sekadar menambah job ke
 * antrean yang tidak pernah diambil. Autorisasi sama dengan cron berita:
 * `Authorization: Bearer <CRON_SECRET>`.
 */
class CronMarketingController extends Controller
{
    public function dispatch(): JsonResponse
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
            $kode = Artisan::call('marketing:dispatch', ['--inline' => true]);
            $keluaran = trim(Artisan::output());
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'sukses' => false,
                'pesan' => 'Perintah marketing:dispatch gagal dijalankan.',
                'data' => ['error' => $e->getMessage()],
            ], 500);
        }

        return response()->json([
            'sukses' => $kode === 0,
            'pesan' => 'Perintah marketing:dispatch selesai.',
            'data' => [
                'kode' => $kode,
                'keluaran' => $keluaran,
                'waktu' => now()->toIso8601String(),
            ],
        ]);
    }
}
