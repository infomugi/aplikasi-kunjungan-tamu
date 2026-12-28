<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 — audit gaya judul/isi terpisah pada batch rewrite dan riwayatnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tulis_ulang_ai_batch')) {
            Schema::table('tulis_ulang_ai_batch', function (Blueprint $table) {
                if (! Schema::hasColumn('tulis_ulang_ai_batch', 'gaya_judul')) {
                    $table->string('gaya_judul', 30)->nullable()->after('gaya_bahasa');
                }

                if (! Schema::hasColumn('tulis_ulang_ai_batch', 'gaya_isi')) {
                    $table->string('gaya_isi', 30)->nullable()->after('gaya_judul');
                }
            });
        }

        if (Schema::hasTable('riwayat_tulis_ulang_berita')) {
            Schema::table('riwayat_tulis_ulang_berita', function (Blueprint $table) {
                if (! Schema::hasColumn('riwayat_tulis_ulang_berita', 'gaya_judul')) {
                    $table->string('gaya_judul', 30)->nullable()->after('gaya_bahasa');
                }

                if (! Schema::hasColumn('riwayat_tulis_ulang_berita', 'gaya_isi')) {
                    $table->string('gaya_isi', 30)->nullable()->after('gaya_judul');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['tulis_ulang_ai_batch', 'riwayat_tulis_ulang_berita'] as $tabel) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            foreach (['gaya_isi', 'gaya_judul'] as $kolom) {
                if (Schema::hasColumn($tabel, $kolom)) {
                    Schema::table($tabel, function (Blueprint $table) use ($kolom) {
                        $table->dropColumn($kolom);
                    });
                }
            }
        }
    }
};