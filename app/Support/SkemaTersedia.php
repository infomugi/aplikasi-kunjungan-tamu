<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda "modul belum dimigrasi", bukan penanda database rusak.
 *
 * Deployment produksi berjalan dari image yang tidak memanggil
 * `docker/entrypoint.sh` (CMD-nya langsung FrankenPHP) dan tanpa
 * `RUN_MIGRATIONS`, jadi tabel modul bisa absent di server tertentu sementara
 * kodenya sudah terpasang. Satu query ke tabel itu melempar 42P01/42S02; bila
 * exception itu dibiarkan, jalur webhook berhenti dan SEMUA bot WhatsApp diam
 * padahal hanya satu modul yang belum ada.
 *
 * Aturan mainnya: kegagalan "tabel belum ada" boleh dilewati dengan nilai
 * netral, sedangkan kesalahan database lain (koneksi, syntax, constraint)
 * HARUS tetap dilempar supaya tidak menyamarkan kerusakan sungguhan.
 */
final class SkemaTersedia
{
    /** SQLSTATE tabel tidak ada: 42P01 (PostgreSQL), 42S02 (SQL Server/ANSI), 1146 (MySQL via HY000). */
    private const KODE = ['42P01', '42S02'];

    public static function tabel(string $nama): bool
    {
        try {
            return Schema::hasTable($nama);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function tabelBelumAda(?\Throwable $e): bool
    {
        if (! $e instanceof QueryException) {
            return false;
        }

        $pesan = $e->getMessage();

        // SQLite melaporkan "no such table" dengan SQLSTATE HY000, jadi kode
        // state diperiksa lebih dulu TANPA memotong pemeriksaan pesan.
        if (preg_match('/SQLSTATE\[([0-9A-Za-z]{5})\]/', $pesan, $m) === 1
            && in_array(strtoupper($m[1]), self::KODE, true)) {
            return true;
        }

        return str_contains($pesan, 'no such table')
            || str_contains($pesan, 'does not exist')
            || str_contains($pesan, 'Unknown table')
            || str_contains($pesan, 'Base table or view not found');
    }
}
