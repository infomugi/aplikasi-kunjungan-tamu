<?php

namespace App\Services\Marketing;

use App\Models\Marketing\Kuota;
use App\Models\Marketing\StatusSistem;
use App\Support\SkemaTersedia;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Penyimpanan berbasis DB untuk kuota, jarak kirim, dan heartbeat.
 *
 * Sengaja tidak memakai Cache: flush cache (atau deploy) tidak boleh membuat
 * kuota harian terasa nol lagi, dan tidak boleh membuat webhook berhenti
 * diproses. Semua klaim memakai increment/update berkondisi sehingga dua worker
 * tidak pernah menghitung slot yang sama (PRD §3.3).
 */
class MarketingState
{
    /** Kunci kuota kampanye global (satu baris per hari operasional). */
    public const KUOTA_KAMPANYE = '';

    /** Imbuhan heartbeat yang menandakan pekerja antrean masih hidup (PRD D1). */
    public const DENYUT_PEKERJA = 'wa.queue_heartbeat';

    public const DENYUT_SCHEDULER = 'marketing.scheduler';

    public const STATUS_GATEWAY = 'marketing.gateway';

    public static function hari(): string
    {
        return now('Asia/Jakarta')->format('Y-m-d');
    }

    /**
     * Apakah tabel state modul marketing tersedia di basis data ini.
     *
     * Deployment yang tidak menjalankan `artisan migrate` (image produksi hanya
     * menjalankan FrankenPHP, tanpa `docker/entrypoint.sh`) membuat tabel modul
     * absent. Satu query ke tabel itu melempar 42P01, dan karena jalur webhook
     * memanggil state lebih dulu, seluruh bot WhatsApp jadi diam tanpa error di
     * sisi gateway.jawabannya: anggap modul tidak terpasang, jangan matikan bot.
     */
    public static function tersedia(): bool
    {
        return SkemaTersedia::tabel('portal_marketing_status');
    }

    /**
     * Jalankan query modul. Tabel yang belum ada menghasilkan nilai netral;
     * kesalahan database lain (koneksi, syntax, constraint) tetap dilempar agar
     * tidak menyamarkan kerusakan sungguhan.
     */
    private static function aman(callable $fn, mixed $netral = null): mixed
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            if (! SkemaTersedia::tabelBelumAda($e)) {
                throw $e;
            }

            if (! self::$diperingatkan) {
                self::$diperingatkan = true;
                Log::warning('Modul marketing belum dimigrasi di basis data ini; status modul dilewati dan alur lain tetap jalan.', [
                    'penyebab' => Str::limit($e->getMessage(), 160),
                ]);
            }

            return $netral;
        }
    }

    private static bool $diperingatkan = false;

    /** Reset penanda peringatan (dipakai test dan proses panjang). */
    public static function lupaPeringatan(): void
    {
        self::$diperingatkan = false;
    }

    /** Baris kuota hari ini; dibuat diam-diam bila belum ada. */
    public static function pastikanBaris(string $hari, string $kunci): void
    {
        self::aman(fn () => DB::table('portal_marketing_kuota')->insertOrIgnore([
            'id' => (string) Str::uuid(), 'hari' => $hari, 'kunci' => $kunci, 'pakai' => 0,
            'dibuat_pada' => now(), 'diperbarui_pada' => now(),
        ]));
    }

    /**
     * Klaim satu slot kuota secara atomik.
     *
     * @return bool true bila slot diperoleh (pakai < batas)
     */
    public static function klaimKuota(int $batas, string $kunci = self::KUOTA_KAMPANYE): bool
    {
        $hari = self::hari();
        self::pastikanBaris($hari, $kunci);

        return (bool) self::aman(fn () => DB::table('portal_marketing_kuota')
            ->where('hari', $hari)->where('kunci', $kunci)->where('pakai', '<', max(1, $batas))
            ->update(['pakai' => DB::raw('pakai + 1'), 'diperbarui_pada' => now()]) === 1, false);
    }

    /** Pemakaian dan sisa kuota hari ini. */
    public static function kuota(int $batas, string $kunci = self::KUOTA_KAMPANYE): array
    {
        $pakai = (int) self::aman(fn () => DB::table('portal_marketing_kuota')
            ->where('hari', self::hari())->where('kunci', $kunci)->value('pakai'));

        return ['pakai' => $pakai, 'sisa' => max(0, max(1, $batas) - $pakai)];
    }

    /**
     * Klaim slot jarak antar pengiriman secara atomik.
     *
     * @return int|null null bila slot diperoleh; integer = detik yang harus ditunggu
     */
    public static function klaimJarak(int $detik): ?int
    {
        $hari = self::hari();
        self::pastikanBaris($hari, self::KUOTA_KAMPANYE);
        $batas = now()->subSeconds(max(0, $detik));

        $diklaim = (bool) self::aman(fn () => DB::table('portal_marketing_kuota')
            ->where('hari', $hari)->where('kunci', self::KUOTA_KAMPANYE)
            ->where(fn ($q) => $q->whereNull('terkirim_pada')->orWhere('terkirim_pada', '<=', $batas))
            ->update(['terkirim_pada' => now(), 'diperbarui_pada' => now()]) === 1, false);

        if ($diklaim) {
            return null;
        }

        $terakhir = self::aman(fn () => DB::table('portal_marketing_kuota')
            ->where('hari', $hari)->where('kunci', self::KUOTA_KAMPANYE)->value('terkirim_pada'));

        if (! $terakhir) {
            return $detik;
        }

        // Carbon menghitung selisih dari $this ke argumen: `A->diffInSeconds(B, false)`
        // = B - A. Untuk waktu di masa lalu hasilnya negatif, jadi arah harus dibalik
        // dan sisa tunggu = interval - waktu yang sudah lewat.
        $lewat = (int) floor(Carbon::parse($terakhir)->diffInSeconds(now(), false));

        return max(1, $detik - max(0, $lewat));
    }

    /** Waktu klaim jarak terakhir, untuk diagnostik ringkasan. */
    public static function terkirimTerakhir(): ?string
    {
        return self::aman(fn () => DB::table('portal_marketing_kuota')
            ->where('hari', self::hari())->where('kunci', self::KUOTA_KAMPANYE)->value('terkirim_pada'));
    }

    /**
     * Tulis heartbeat/status. Isi `nilai` bebas; waktu memakai `diperbarui_pada`.
     *
     * `diperbarui_pada` diisi eksplisit: Eloquent melewati UPDATE sama sekali
     * bila model tidak dirty, padahal heartbeat dengan isi kosong harus tetap
     * maju supaya fallback inline webhook tidak aktif permanen.
     */
    public static function tulis(string $kunci, array $nilai = []): void
    {
        self::aman(function () use ($kunci, $nilai) {
            $baris = StatusSistem::firstOrNew(['kunci' => $kunci]);
            $baris->fill(['nilai' => $nilai ?: null]);
            $baris->diperbarui_pada = now();

            $baris->save();
        });
    }

    public static function baca(string $kunci): ?array
    {
        return self::aman(fn () => StatusSistem::where('kunci', $kunci)->first()?->nilai);
    }

    /** Detik sejak kunci terakhir diperbarui; null bila belum pernah ditulis. */
    public static function umur(string $kunci): ?int
    {
        $waktu = self::aman(fn () => StatusSistem::where('kunci', $kunci)->value('diperbarui_pada'));

        // Arah diff dibalik (lihat klaimJarak): umur = sekarang - waktu tulis.
        return $waktu ? max(0, (int) ceil(Carbon::parse($waktu)->diffInSeconds(now(), false))) : null;
    }

    /**
     * Apakah pekerja antrean masih menjalankan tugas (PRD D1).
     *
     * Ditulis oleh `marketing:dispatch` dan oleh setiap job marketing. Bila
     * heartbeat basi (default 90 detik) webhook diproses inline supaya pesan
     * masuk tidak menunggu worker yang tidak pernah ada.
     */
    public static function pekerjaHidup(): bool
    {
        if (! config('whatsapp_bot.webhook.inline_fallback', true)) {
            return true;
        }

        $umur = self::umur(self::DENYUT_PEKERJA);

        return $umur !== null && $umur <= (int) config('whatsapp_bot.webhook.heartbeat_detik', 90);
    }

    /**
     * Simpan token pratinjau/hasil impor di tabel status (kolom json = longtext),
     * bukan berkas disk lokal: tahan restart PHP-FPM dan deployment multi-container.
     */
    public static function simpanToken(string $token, array $data): void
    {
        self::tulis('impor:'.(auth()->id() ?? 'anon').':'.$token, $data);
    }

    public static function bacaToken(string $token): ?array
    {
        return self::aman(function () use ($token) {
            $baris = StatusSistem::where('kunci', 'impor:'.(auth()->id() ?? 'anon').':'.$token)->first();

            if (! $baris || ! is_array($baris->nilai) || $baris->diperbarui_pada?->lt(now()->subDay())) {
                return null;
            }

            return $baris->nilai;
        });
    }

    public static function hapusToken(string $token): void
    {
        self::aman(fn () => StatusSistem::where('kunci', 'impor:'.(auth()->id() ?? 'anon').':'.$token)->delete());
    }

    /** Bersihkan baris bantu yang sudah tua (dipanggil `marketing:dispatch`). */
    public static function pangkas(): void
    {
        self::aman(function () {
            DB::table('portal_marketing_kuota')->where('hari', '<', now('Asia/Jakarta')->subDays(30)->format('Y-m-d'))->delete();
            StatusSistem::where('kunci', 'like', 'impor:%')
                ->where('diperbarui_pada', '<', now()->subDay())->delete();
            StatusSistem::where('kunci', 'not like', 'impor:%')
                ->where('dibuat_pada', '<', now()->subDays(180))->delete();
        });
    }
}
