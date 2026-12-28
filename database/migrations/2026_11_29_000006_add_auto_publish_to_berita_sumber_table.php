<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 — publikasi otomatis & gaya judul/isi terpisah per sumber.
 *
 * auto_publish: tidak | langsung | terjadwal
 * - langsung : artikel dijadwalkan terbit segera setelah rantai rewrite selesai
 * - terjadwal: jadwal = selesai rewrite + jadwal_offset_menit
 * Kolom gaya_bahasa fase 1 tetap dipertahankan untuk kompatibilitas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('berita_sumber')) {
            return;
        }

        Schema::table('berita_sumber', function (Blueprint $table) {
            if (! Schema::hasColumn('berita_sumber', 'auto_publish')) {
                $table->string('auto_publish', 15)->default('tidak')->after('auto_rewrite');
            }

            if (! Schema::hasColumn('berita_sumber', 'jadwal_offset_menit')) {
                $table->smallInteger('jadwal_offset_menit')->default(0)->after('auto_publish');
            }

            if (! Schema::hasColumn('berita_sumber', 'publish_broadcast')) {
                $table->boolean('publish_broadcast')->default(false)->after('jadwal_offset_menit');
            }

            if (! Schema::hasColumn('berita_sumber', 'gaya_judul')) {
                $table->string('gaya_judul', 30)->nullable()->after('publish_broadcast');
            }

            if (! Schema::hasColumn('berita_sumber', 'gaya_isi')) {
                $table->string('gaya_isi', 30)->nullable()->after('gaya_judul');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('berita_sumber')) {
            return;
        }

        foreach (['gaya_isi', 'gaya_judul', 'publish_broadcast', 'jadwal_offset_menit', 'auto_publish'] as $kolom) {
            if (Schema::hasColumn('berita_sumber', $kolom)) {
                Schema::table('berita_sumber', function (Blueprint $table) use ($kolom) {
                    $table->dropColumn($kolom);
                });
            }
        }
    }
};