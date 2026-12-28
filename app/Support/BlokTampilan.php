<?php

namespace App\Support;

use App\Models\Core\PengaturanSitus;

/**
 * Satu sumber kebenaran status tampil strip "TERKINI" (ticker breaking news)
 * pada topbar portal.
 *
 * Semantik identik BlokBeranda: baris pengaturan tidak ada = ON; hanya nilai
 * literal '0' yang mematikan (kolom longText, jadi tidak memakai cast boolean
 * dan tidak menambah layer cache baru).
 */
class BlokTampilan
{
    public const TICKER = 'tampilan_ticker_terkini_aktif';

    public const KELOMPOK = 'tampilan';

    public static function tickerAktif(): bool
    {
        return PengaturanSitus::ambil(self::TICKER, '1') !== '0';
    }
}
