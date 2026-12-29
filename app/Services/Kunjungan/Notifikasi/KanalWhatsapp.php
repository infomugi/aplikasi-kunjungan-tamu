<?php

namespace App\Services\Kunjungan\Notifikasi;

use App\Services\EvolutionWhatsappService;

class KanalWhatsapp implements KanalNotifikasi
{
    public function __construct(private EvolutionWhatsappService $wa) {}

    public function siap(): bool
    {
        return $this->wa->getApiKey() !== '';
    }

    public function kirim(string $tujuan, string $judul, string $isi): void
    {
        $hasil = $this->wa->sendTextMessage($tujuan, "*{$judul}*\n\n{$isi}");

        if (! $hasil['success']) {
            throw new GagalKirimException($hasil['message'], in_array($hasil['failure_kind'] ?? null, ['not_sent', 'rate_limited'], true));
        }
    }
}
