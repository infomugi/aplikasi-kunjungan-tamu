<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Core\PengaturanSitus;
use App\Services\EvolutionWhatsappService;
use App\Services\WhatsappBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WhatsappWebhookController extends Controller
{
    /**
     * Terima webhook Evolution API untuk pesan WhatsApp masuk.
     */
    public function __invoke(
        Request $request,
        WhatsappBotService $bot,
        EvolutionWhatsappService $evolution
    ): JsonResponse
    {
        $token = (string) PengaturanSitus::ambil('wa_bot_webhook_token', '');

        if ($token !== '') {
            $diberikan = (string) ($request->query('token') ?: $request->header('X-Bot-Token', ''));

            if ($diberikan === '' || ! hash_equals($token, $diberikan)) {
                Log::warning('WhatsApp Webhook ditolak: token tidak valid', [
                    'ip' => $request->ip(),
                ]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized',
                ], 403);
            }
        }

        $payload = $request->all();

        // Tolak event dari instance Evolution lain agar webhook tidak dipalsukan.
        $instance = trim((string) ($payload['instance'] ?? ''));
        $instanceDiharapkan = trim((string) $evolution->getInstanceName());

        if ($instance !== '' && $instanceDiharapkan !== '' && ! hash_equals($instanceDiharapkan, $instance)) {
            Log::warning('WhatsApp Webhook ditolak: instance tidak cocok', [
                'instance' => $instance,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Instance mismatch',
            ], 403);
        }

        Log::info('WhatsApp Webhook Received', [
            'event' => $payload['event'] ?? 'unknown',
            'instance' => $payload['instance'] ?? null,
        ]);

        $mulai = microtime(true);
        $statusProses = 'diproses';

        try {
            // Worker-first + fallback inline: event selalu tersimpan lebih dulu,
            // lalu diantrekan. Bila tidak ada pekerja antrean yang masih hidup,
            // event diproses pada request ini agar pesan tidak hilang senyap.
            app(\App\Services\Marketing\WebhookInboxService::class)->store($payload);
        } catch (\App\Services\Marketing\MarketingSibuk $e) {
            // Bukan kegagalan: event sudah tersimpan di inbox dan percobaan
            // berikutnya dilakukan antrean. Gateway tidak boleh menganggap ini
            // kegagalan lalu mengirim ulang event yang sama secara agresif.
            Log::info('WhatsApp Webhook ditunda: percakapan sedang diproses.', [
                'event' => $payload['event'] ?? null,
                'kontak' => $e->kontakId,
            ]);
        } catch (\Throwable $e) {
            $statusProses = 'gagal';
            Log::error('WhatsApp Webhook gagal disimpan: ' . $e->getMessage(), [
                'event' => $payload['event'] ?? null,
                'instance' => $payload['instance'] ?? null,
            ]);
        }

        // Diagnostik ringan untuk panel admin: kapan webhook terakhir diterima.
        Cache::put('wa_webhook_terakhir', [
            'event' => (string) ($payload['event'] ?? 'unknown'),
            'waktu' => now()->toIso8601String(),
            'durasi_detik' => round(microtime(true) - $mulai, 2),
            'status' => $statusProses,
        ], now()->addDays(7));

        return response()->json([
            'status' => $statusProses === 'gagal' ? 'error' : 'success',
        ], $statusProses === 'gagal' ? 503 : 200);
    }
}
