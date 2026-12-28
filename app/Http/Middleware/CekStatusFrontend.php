<?php

namespace App\Http\Middleware;

use App\Models\Core\PengaturanSitus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekStatusFrontend
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $frontendAktif = filter_var(PengaturanSitus::ambil('tampilkan_frontend', '1'), FILTER_VALIDATE_BOOLEAN);

        if (!$frontendAktif) {
            return redirect()->route('admin.masuk');
        }

        return $next($request);
    }
}
