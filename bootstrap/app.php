<?php

use App\Http\Middleware\CekPeran;
use App\Http\Middleware\CekStatusFrontend;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'peran' => CekPeran::class,
            'frontend.aktif' => CekStatusFrontend::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('marketing:dispatch')->everyMinute()->withoutOverlapping(5);
        // Sinkronisasi video beranda tiap 6 jam. Di produksi pastikan cron
        // menjalankan `php artisan schedule:run` tiap menit.
        $schedule->command('video:sinkron')->everySixHours()->withoutOverlapping();

        // Sinkronisasi berita eksternal memeriksa sumber yang jatuh tempo tiap
        // menit (interval per sumber). Image Docker sudah menjalankan
        // schedule:work + queue:work lewat docker/supervisord.conf; untuk
        // deployment lain (mis. container Vercel yang scale-to-zero) tetap
        // butuhkan pemicu eksternal tiap menit:
        // `php artisan schedule:run` dan `php artisan queue:work --tries=1`.
        $schedule->command('berita:sinkron')->everyMinute()->withoutOverlapping(55)->runInBackground();

        // Publikasi terjadwal: hanya draft yang sudah punya jadwal & sumber
        // masih mengizinkan auto-publish. Kill switch global dicek di command.
        $schedule->command('berita:terbitkan')->everyMinute()->withoutOverlapping(55)->runInBackground();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
