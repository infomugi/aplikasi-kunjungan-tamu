<?php

namespace App\Support;

use App\Models\Core\PengaturanSitus;

/**
 * Satu sumber kebenaran status tampil kartu widget di kolom samping portal:
 * Topik Trending, Terpopuler, Kanal Wilayah, dan kartu ajakan Lapor.
 *
 * Satu saklar menyangkut SEMUA varian serumpun (sidebar /berita, sidebar
 * beranda, dan sidebar halaman detail) — sesuai keputusan user.
 *
 * Semantik identik BlokBeranda: baris pengaturan tidak ada = ON; hanya nilai
 * literal '0' yang mematikan (kolom longText, tanpa cast boolean, tanpa cache
 * baru).
 */
class BlokSisi
{
    public const TRENDING = 'sisi_widget_trending_aktif';

    public const TERPOPULER = 'sisi_widget_terpopuler_aktif';

    public const WILAYAH = 'sisi_widget_wilayah_aktif';

    public const LAPOR = 'sisi_widget_lapor_aktif';

    public const KELOMPOK = 'sisi';

    public static function trendingAktif(): bool
    {
        return PengaturanSitus::ambil(self::TRENDING, '1') !== '0';
    }

    public static function terpopulerAktif(): bool
    {
        return PengaturanSitus::ambil(self::TERPOPULER, '1') !== '0';
    }

    public static function wilayahAktif(): bool
    {
        return PengaturanSitus::ambil(self::WILAYAH, '1') !== '0';
    }

    public static function laporAktif(): bool
    {
        return PengaturanSitus::ambil(self::LAPOR, '1') !== '0';
    }

    /**
     * Masih ada kartu widget sidebar yang hidup? Dipakai berita-index untuk
     * memutuskan kolom aside boleh ditutup (hindari kolom hampa) tanpa pernah
     * menyembunyikan slot iklan berita.index.sidebar secara diam-diam.
     */
    public static function adaWidget(): bool
    {
        return self::trendingAktif() || self::terpopulerAktif() || self::wilayahAktif();
    }
}
