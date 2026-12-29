<?php

namespace App\Services\Keamanan;

use App\Models\Core\LogAktivitas;
use App\Models\Core\Pengguna;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

class DuaFaktorService
{
    /** Kunci sesi berisi id pengguna yang sudah lolos 2FA. */
    public const SESI = 'dua_faktor_lolos';

    public function __construct(private Google2FA $totp) {}

    public function buatRahasia(): string
    {
        return $this->totp->generateSecretKey(32);
    }

    public function qrSvg(Pengguna $pengguna, string $rahasia): string
    {
        $url = $this->totp->getQRCodeUrl((string) config('app.name'), $pengguna->email, $rahasia);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($url);

        return trim(substr($svg, (int) strpos($svg, '<svg')));
    }

    public function aktifkan(Pengguna $pengguna, string $rahasia, string $kode): bool
    {
        $langkah = $this->cocok($rahasia, $kode, null);

        if ($langkah === null) {
            return false;
        }

        DB::transaction(function () use ($pengguna, $rahasia, $langkah): void {
            $pengguna->forceFill([
                'dua_faktor_rahasia' => $rahasia,
                'dua_faktor_aktif_pada' => now(),
                'dua_faktor_langkah' => $langkah,
            ])->saveQuietly();
            LogAktivitas::catat('aktifkan_2fa', $pengguna->getTable(), $pengguna->getKey());
        });

        return true;
    }

    /** Baris dikunci supaya kode yang sama tidak lolos dua kali secara bersamaan. */
    public function verifikasi(Pengguna $pengguna, string $kode): bool
    {
        return DB::transaction(function () use ($pengguna, $kode): bool {
            $baris = Pengguna::whereKey($pengguna->getKey())->lockForUpdate()->first();

            if (! $baris?->dua_faktor_aktif_pada || ! $baris->dua_faktor_rahasia) {
                return false;
            }

            $langkah = $this->cocok($baris->dua_faktor_rahasia, $kode, $baris->dua_faktor_langkah);

            if ($langkah === null) {
                return false;
            }

            $baris->forceFill(['dua_faktor_langkah' => $langkah])->saveQuietly();

            return true;
        });
    }

    public function reset(Pengguna $pengguna): void
    {
        DB::transaction(function () use ($pengguna): void {
            $pengguna->forceFill([
                'dua_faktor_rahasia' => null, 'dua_faktor_aktif_pada' => null, 'dua_faktor_langkah' => null,
            ])->saveQuietly();
            LogAktivitas::catat('reset_2fa', $pengguna->getTable(), $pengguna->getKey());
        });
    }

    private function cocok(string $rahasia, string $kode, ?int $langkahLama): ?int
    {
        $kode = preg_replace('/\s/', '', $kode);

        if (! preg_match('/^\d{6}$/', $kode)) {
            return null;
        }

        // Langkah lama 0 membuat pustaka mengembalikan nomor langkah, bukan sekadar true.
        $hasil = $this->totp->verifyKeyNewer($rahasia, $kode, $langkahLama ?? 0, 1);

        return is_int($hasil) ? $hasil : null;
    }
}
