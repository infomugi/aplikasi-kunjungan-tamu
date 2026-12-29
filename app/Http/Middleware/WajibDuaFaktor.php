<?php

namespace App\Http\Middleware;

use App\Models\Core\Pengguna;
use App\Services\Keamanan\DuaFaktorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dipasang pada seluruh rute panel, sehingga semua jalur masuk (form, "ingat saya",
 * bypass lokal) tetap melewati 2FA.
 */
class WajibDuaFaktor
{
    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        // Saat impersonasi, yang dibuktikan adalah 2FA milik admin aslinya.
        if ($pengguna && $request->session()->has('impersonator_id')) {
            $pengguna = Pengguna::find($request->session()->get('impersonator_id'));
            abort_if($pengguna === null, 403);
        }

        if (! $pengguna) {
            return $next($request);
        }

        if ($pengguna->dua_faktor_aktif_pada) {
            return $request->session()->get(DuaFaktorService::SESI) === $pengguna->getKey()
                ? $next($request)
                : redirect()->guest(route('admin.2fa.verifikasi'));
        }

        return config('kunjungan.wajib_2fa')
            ? redirect()->route('admin.2fa.atur')
            : $next($request);
    }
}
