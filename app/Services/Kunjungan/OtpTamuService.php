<?php

namespace App\Services\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Models\Kunjungan\KontakTamu;
use App\Models\Kunjungan\OtpTamu;
use App\Services\Kunjungan\Notifikasi\GagalKirimException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/** Kode 6 digit, berlaku 5 menit, maksimal 5 percobaan. Hanya hash yang disimpan. */
class OtpTamuService
{
    public function kirim(string $telepon, ?string $email, string $keperluan): void
    {
        $tujuan = KontakTamu::hashTelepon($telepon);
        $this->batasi('otp-nomor:'.$tujuan, 3, 600);
        $this->batasi('otp-ip:'.request()->ip(), 20, 3600);

        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $baris = OtpTamu::create([
            'tujuan_hash' => $tujuan,
            'kode_hash' => $this->hash($tujuan, $keperluan, $kode),
            'keperluan' => $keperluan,
            'kedaluwarsa_pada' => now()->addMinutes(5),
        ]);

        $isi = "Kode verifikasi Anda: {$kode}\nBerlaku 5 menit. Jangan berikan kode ini kepada siapa pun.";

        // Dikirim langsung, bukan lewat antrean: tamu sedang menunggu, dan kodenya
        // tidak ikut tersimpan di tabel jobs.
        foreach (['whatsapp' => $telepon, 'email' => $email] as $nama => $alamat) {
            $kanal = NotifikasiKunjungan::kanal($nama);

            if (! $alamat || ! $kanal->siap()) {
                continue;
            }

            try {
                $kanal->kirim($alamat, 'Kode verifikasi kunjungan', $isi);

                return;
            } catch (GagalKirimException) {
                continue;
            }
        }

        $baris->delete();

        throw new AlurKunjunganException('Kode verifikasi belum dapat dikirim. Isi email atau coba beberapa saat lagi.');
    }

    public function periksa(string $telepon, string $keperluan, string $kode): bool
    {
        $tujuan = KontakTamu::hashTelepon($telepon);

        return DB::transaction(function () use ($tujuan, $keperluan, $kode): bool {
            // Hanya kode terbaru yang berlaku.
            $baris = OtpTamu::where('tujuan_hash', $tujuan)->where('keperluan', $keperluan)
                ->latest('dibuat_pada')->latest('id')->lockForUpdate()->first();

            if ($baris === null || $baris->dipakai_pada || $baris->percobaan >= 5 || $baris->kedaluwarsa_pada->isPast()) {
                return false;
            }

            $benar = hash_equals($baris->kode_hash, $this->hash($tujuan, $keperluan, trim($kode)));
            $baris->update($benar ? ['dipakai_pada' => now()] : ['percobaan' => $baris->percobaan + 1]);

            return $benar;
        });
    }

    private function hash(string $tujuan, string $keperluan, string $kode): string
    {
        return hash_hmac('sha256', "otp|{$tujuan}|{$keperluan}|{$kode}", KontakTamu::kunciHash());
    }

    private function batasi(string $kunci, int $maks, int $detik): void
    {
        if (RateLimiter::tooManyAttempts($kunci, $maks)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);

            throw new AlurKunjunganException("Terlalu banyak permintaan kode. Coba lagi dalam {$menit} menit.");
        }

        RateLimiter::hit($kunci, $detik);
    }
}
