<?php

namespace App\Services\Kunjungan\Notifikasi;

use Illuminate\Support\Facades\Mail;
use Throwable;

class KanalEmail implements KanalNotifikasi
{
    public function siap(): bool
    {
        return true;
    }

    public function kirim(string $tujuan, string $judul, string $isi): void
    {
        try {
            Mail::raw($isi, fn ($surat) => $surat->to($tujuan)->subject($judul));
        } catch (Throwable $e) {
            report($e);

            throw new GagalKirimException('Email gagal dikirim.', true);
        }
    }
}
