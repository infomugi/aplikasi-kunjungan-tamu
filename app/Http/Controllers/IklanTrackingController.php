<?php

namespace App\Http\Controllers;

use App\Models\Content\Iklan;
use App\Models\Content\IklanSlot;
use App\Services\IklanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Endpoint pelacak iklan untuk halaman publik.
 *
 * - impressi: piksel 1x1 transparan (dipanggil <img> pada slot).
 * - klik: hitung klik lalu redirect ke url_tujuan milik admin.
 *
 * Kedua route dipasang tanpa middleware session (lihat routes/frontend.php)
 * supaya trafik bot/piksel tidak menulis baris session.
 */
class IklanTrackingController extends Controller
{
    /** GIF transparan 1x1. */
    protected const PIXEL = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    public function __construct(protected IklanService $iklan)
    {
    }

    /**
     * GET /iklan/impresi/{id}?s={kunci slot}
     */
    public function impresi(Request $request, string $id): Response
    {
        $iklan = $this->iklanLayakTayang($id);

        if ($iklan && !$this->iklan->permintaBot()) {
            $this->iklan->catatImpresi($iklan, $this->slotTerkirim($request, $iklan));
        }

        return response($this->buatPixel(), 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => 'Wed, 11 Jan 1984 05:00:00 GMT',
        ]);
    }

    /**
     * GET /iklan/klik/{id}?s={kunci slot}
     */
    public function klik(Request $request, string $id): RedirectResponse
    {
        $iklan = $this->iklanLayakTayang($id);

        if (!$iklan) {
            return redirect('/');
        }

        if (!$this->iklan->permintaBot()) {
            $this->iklan->catatKlik($iklan, $this->slotTerkirim($request, $iklan));
        }

        // Hanya tautan tersimpan admin, skema http/https, tanpa redirect loop.
        $tujuan = $this->iklan->urlTujuanAman($iklan->url_tujuan);

        return $tujuan ? redirect()->away($tujuan) : redirect('/');
    }

    /**
     * Penempatan yang sedang dirender (query param `s` = kunci slot).
     *
     * Nilai mentah dari user tidak pernah dipakai langsung: ia hanya jadi kunci
     * pencarian yang diselesaikan IklanService::slot() (cache + scope aktif),
     * sehingga kunci palsu/nonaktif jatuh ke fallback slot milik iklan (NULL untuk
     * iklan lintas slot) — bukan error.
     */
    protected function slotTerkirim(Request $request, Iklan $iklan): ?IklanSlot
    {
        $kunci = trim((string) $request->query('s'));

        if ($kunci === '' || strlen($kunci) > 100 || !preg_match('/^[a-z0-9._\-]+$/i', $kunci)) {
            return $iklan->slot;
        }

        return $this->iklan->slot($kunci) ?? $iklan->slot;
    }

    /**
     * Iklan harus aktif, masih dalam jadwal tayang, dan belum melewati batas impresi.
     */
    protected function iklanLayakTayang(string $id): ?Iklan
    {
        if ($id === '' || !preg_match('/^[0-9a-f\-]{16,64}$/i', $id)) {
            return null;
        }

        return Iklan::query()->siapTayang()->with('slot')->find($id);
    }

    /**
     * Body 1x1 GIF transparan (fallback biner statis bila dekoder tidak tersedia).
     */
    protected function buatPixel(): string
    {
        $biner = base64_decode(self::PIXEL, true);

        return $biner !== false && $biner !== '' ? $biner : '';
    }
}
