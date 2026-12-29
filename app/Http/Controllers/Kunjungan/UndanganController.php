<?php

namespace App\Http\Controllers\Kunjungan;

use App\Http\Controllers\Controller;
use App\Services\Kunjungan\TokenQrService;
use Illuminate\Http\Response;

class UndanganController extends Controller
{
    public function __invoke(string $token, TokenQrService $layanan): Response
    {
        // Jadwal yang diubah, dibatalkan, atau sudah check-out tidak ditemukan lagi.
        $jadwal = $layanan->cari($token);

        if (! $jadwal) {
            return response()->view('kunjungan.undangan-tidak-berlaku', [], 404)
                ->withHeaders(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer']);
        }

        return response()->view('kunjungan.undangan', [
            'jadwal' => $jadwal,
            'kunjungan' => $jadwal->kunjungan,
            'pic' => $jadwal->kunjungan->pic()->with('pengguna', 'unitKerja')->get(),
            'qr' => $layanan->svg($token),
        ])->withHeaders(['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer']);
    }
}
