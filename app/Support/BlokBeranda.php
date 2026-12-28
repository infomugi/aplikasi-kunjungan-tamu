<?php

namespace App\Support;

use App\Models\Core\PengaturanSitus;

/**
 * Satu sumber kebenaran status tampil blok video di beranda portal.
 *
 * Semantik: baris pengaturan tidak ada = ON; hanya nilai literal '0' yang
 * mematikan blok (kolom longText, jadi tidak memakai cast boolean).
 */
class BlokBeranda
{
    public const SPOTLIGHT = 'beranda_blok_spotlight_aktif';

    public const SHORTS = 'beranda_blok_shorts_aktif';

    public const KELOMPOK = 'beranda';

    public static function spotlightAktif(): bool
    {
        return PengaturanSitus::ambil(self::SPOTLIGHT, '1') !== '0';
    }

    public static function shortsAktif(): bool
    {
        return PengaturanSitus::ambil(self::SHORTS, '1') !== '0';
    }

    public static function semua(): array
    {
        return [
            self::SPOTLIGHT => self::spotlightAktif(),
            self::SHORTS => self::shortsAktif(),
        ];
    }
}