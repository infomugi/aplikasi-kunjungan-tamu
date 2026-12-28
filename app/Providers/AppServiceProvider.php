<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS URL scheme when behind SSL reverse proxy (Coolify / Traefik / Docker / Production)
        if (app()->environment('production') || request()->header('X-Forwarded-Proto') === 'https' || str_starts_with(config('app.url', ''), 'https://')) {
            URL::forceScheme('https');
        }

        $observer = \App\Observers\AktivitasObserver::class;
        
        \App\Models\Content\Berita::observe($observer);
        \App\Models\Content\GaleriAlbum::observe($observer);
        \App\Models\Content\GaleriFoto::observe($observer);
        \App\Models\Content\Unduhan::observe($observer);
        \App\Models\Core\Pengguna::observe($observer);
        \App\Models\Core\PengaturanSitus::observe($observer);

        // Modul iklan: flush cache "iklan:*" setiap data iklan/slot berubah.
        $observerIklan = \App\Observers\IklanObserver::class;
        $observerSlotIklan = \App\Observers\IklanSlotObserver::class;
        \App\Models\Content\Iklan::observe($observerIklan);
        \App\Models\Content\IklanSlot::observe($observerSlotIklan);

        // Chip topik & sitemap: buang cache daftar tag setiap artikel terbit/tag berubah.
        \App\Models\Content\Berita::observe(\App\Observers\BeritaTagObserver::class);

        // Kredensial S3/MinIO bisa diubah dari panel admin: pasang overlay sebelum
        // disk mana pun diselesaikan, lalu baca ulang tiap job karena worker hidup lama.
        \App\Support\PenyimpananSitus::terapkan();
        \Illuminate\Support\Facades\Queue::before(function (): void {
            \App\Support\PenyimpananSitus::segarkan();
        });
    }
}
