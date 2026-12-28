<?php

use App\Http\Controllers\Api\BeritaController;
use App\Http\Controllers\Api\CronBeritaController;
use App\Http\Controllers\Api\CronMarketingController;
use App\Http\Controllers\Api\WhatsappWebhookController;
use App\Livewire\Backend\Berita\BeritaIntegrasi;
use App\Models\Content\GaleriFoto;
use App\Models\Content\Unduhan;
use App\Models\Core\PengaturanSitus;
use App\Services\Berita\SinkronkanBeritaSumber;
use App\Support\RedaksiNilaiPengaturan;
use App\Support\SeoSitus;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Standard Starterkit Web & CMS
|--------------------------------------------------------------------------
| Menyediakan endpoint publik untuk integrasi data berita, galeri, unduhan, & pengaturan
*/

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    // 1. Pengaturan & Profil Situs
    Route::get('/pengaturan', function () {
        // Jangan pernah mengekspos kredensial maupun path aset privat (FR-AN-6).
        $kunciRahasia = [
            'openrouter_api_key',
            'evolution_api_key',
            'wa_bot_webhook_token',
            'smtp_password',
            'mail_password',
            SeoSitus::KUNCI_FAVICON,
            'logo_path',
            SeoSitus::KUNCI_APPLE_ICON,
            SeoSitus::KUNCI_SEO_OG_IMAGE,
            SeoSitus::KUNCI_SEO_PUBLISHER_LOGO,
            SeoSitus::KUNCI_SEO_WEBMASTER_GOOGLE,
            SeoSitus::KUNCI_SEO_WEBMASTER_BING,
            SeoSitus::KUNCI_SEO_WEBMASTER_YANDEX,
            SeoSitus::KUNCI_PWA_ICON_192,
            SeoSitus::KUNCI_PWA_ICON_512,
            SeoSitus::KUNCI_PWA_ICON_MASKABLE,
            SeoSitus::KUNCI_ANALYTICS_GA4_ID,
            // FR-21/FR-22 M-11: plafon biaya rewrite bukan konsumsi portal/feed.
            // Tidak ada pemakai publik di repo ini (diperiksa dengan grep seluruh
            // view, js, controller, dan docs), jadi angkanya tidak perlu bocor.
            BeritaIntegrasi::KUNCI_REWRITE_MAKS_PER_HARI,
            SinkronkanBeritaSumber::KUNCI_MAKS_REWRITE,
        ];

        // Imbuhan kunci: seluruh kelompok analytics & aset ikon PWA, plus kredensial
        // penyimpanan. Kunci SEO yang benar-benar publik (title/description/gerbang)
        // tetap dikembalikan agar kontrak response tidak berubah.
        $imbuhanRahasia = ['marketing_', 'storage_', 'analytics_', 'seo_webmaster_', 'pwa_icon_'];

        $semua = PengaturanSitus::query()
            ->pluck('nilai_pengaturan', 'kunci_pengaturan')
            ->all();

        // Fase 4c: saring berdasarkan NAMA kunci.
        $berdasarkanNama = collect($semua)
            ->reject(fn ($nilai, $kunci) => in_array($kunci, $kunciRahasia, true)
                || collect($imbuhanRahasia)->contains(fn (string $prefix) => str_starts_with((string) $kunci, $prefix))
                || preg_match('/_(api_key|password|token|secret|webhook_token)$/', (string) $kunci) === 1)
            ->all();

        // Fase 4f (A2): nama tidak menjamin isi. `evolution_webhook_url` lolos
        // semua filter di atas, padahal nilainya bisa URL webhook dengan
        // `?token=<wa_bot_webhook_token>` — token yang dipakai
        // WhatsappWebhookController memvalidasi event masuk. Karena itu setiap
        // NILAI ikut dimeriksa: URL bertanda tangan dibuang, query-string
        // kredensial distrip (kunci tetap ada => kontrak daftar kunci tidak
        // berubah), dan nilai yang memuat literal kredensial lain dibuang.
        $settings = RedaksiNilaiPengaturan::redaksi(
            $berdasarkanNama,
            RedaksiNilaiPengaturan::daftarKredensial($semua)
        );

        return response()->json([
            'sukses' => true,
            'pesan' => 'Data profil & konfigurasi situs',
            'data' => $settings,
        ]);
    });

    // 2. Berita & Artikel
    Route::get('/berita', [BeritaController::class, 'index']);
    Route::get('/berita/{slug}', [BeritaController::class, 'show']);

    // 3. Galeri Foto & Album
    Route::get('/galeri', function () {
        $galeri = GaleriFoto::with('album')
            ->orderBy('urutan')
            ->paginate(request('per_page', 12));

        return response()->json([
            'sukses' => true,
            'data' => $galeri,
        ]);
    });

    // 4. Pusat Unduhan
    Route::get('/unduhan', function () {
        $unduhan = Unduhan::with('kategori')
            ->orderByDesc('dibuat_pada')
            ->paginate(request('per_page', 10));

        return response()->json([
            'sukses' => true,
            'data' => $unduhan,
        ]);
    });
});

/*
|--------------------------------------------------------------------------
| Webhook WhatsApp Receiver (Evolution API)
|--------------------------------------------------------------------------
*/
Route::post('/webhook/whatsapp', WhatsappWebhookController::class)
    ->middleware('throttle:120,1');

/*
|--------------------------------------------------------------------------
| Pemicu Cron Berita (berita:sinkron & berita:terbitkan)
|--------------------------------------------------------------------------
| Diperlukan karena container Vercel tidak punya scheduler maupun worker.
*/
Route::prefix('cron/berita')->middleware('throttle:30,1')->group(function () {
    Route::get('/sinkron', [CronBeritaController::class, 'sinkron'])->name('api.cron.berita.sinkron');
    Route::get('/terbitkan', [CronBeritaController::class, 'terbitkan'])->name('api.cron.berita.terbitkan');
});

/*
|--------------------------------------------------------------------------
| Pemicu Cron Marketing (marketing:dispatch --inline)
|--------------------------------------------------------------------------
| Pengganti scheduler di lingkungan tanpa worker: menguras outbox kampanye,
| memulihkan inbox webhook yang tertahan, dan membalas AI yang menunggu.
*/
Route::get('/cron/marketing/dispatch', [CronMarketingController::class, 'dispatch'])
    ->middleware('throttle:30,1')->name('api.cron.marketing.dispatch');
