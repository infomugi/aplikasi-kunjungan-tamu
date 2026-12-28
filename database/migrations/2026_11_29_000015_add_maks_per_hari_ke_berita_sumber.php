<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-19.5 (§25.2) — batas harian item yang boleh dipromosikan otomatis per sumber.
 *
 * `maks_per_hari` adalah SATU ANGKA PER SUMBER (bukan per keyword): jumlah item
 * yang boleh dipromosikan ke `media_berita` pada hari WIB berjalan (00:00–23:59)
 * untuk sumber ini. Rentang sah 1–100; nilai kosong/0 berarti pakai fallback
 * global `integrasi_berita_maks_per_hari` (kolom sumber menang atas global).
 *
 * Idempoten dan aman untuk DB yang di-import tanpa tabel migrations: seluruh
 * langkah dijaga Schema::hasTable/hasColumn dan hanya boleh diterapkan dengan
 * `php artisan migrate --path=<file> --force`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('berita_sumber')) {
            return;
        }

        Schema::table('berita_sumber', function (Blueprint $table) {
            if (! Schema::hasColumn('berita_sumber', 'maks_per_hari')) {
                $table->unsignedTinyInteger('maks_per_hari')->default(10)->after('batas_per_run');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('berita_sumber') || ! Schema::hasColumn('berita_sumber', 'maks_per_hari')) {
            return;
        }

        Schema::table('berita_sumber', function (Blueprint $table) {
            $table->dropColumn('maks_per_hari');
        });
    }
};
