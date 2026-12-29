<?php

namespace App\Support\Kunjungan;

/** Pola isian yang dipakai bersama. Saringan ketikan di resources/js/saring-isian.js mengikuti pola ini. */
class AturanIsian
{
    /** Nama orang beserta gelar: huruf, spasi, titik, koma, apostrof, dan tanda hubung. */
    public const NAMA = "regex:/^(?=.*\p{L})[\p{L}\p{M}\s.,'’\-]+$/u";

    /** Harus memuat huruf, supaya tidak diisi angka atau tanda baca saja. */
    public const TEKS = 'regex:/\p{L}/u';

    /** Nomor seluler Indonesia, 10 sampai 13 digit bila diawali 08. */
    public const WHATSAPP = 'regex:/^\+?(62|0)[\s-]?8(?:[\s-]?\d){8,11}$/';

    /** Nomor telepon apa pun, termasuk telepon kantor. */
    public const TELEPON = 'regex:/^\+?\d(?:[\s-]?\d){7,14}$/';

    public static function digit(string $nomor): string
    {
        return preg_replace('/\D/', '', $nomor);
    }
}
