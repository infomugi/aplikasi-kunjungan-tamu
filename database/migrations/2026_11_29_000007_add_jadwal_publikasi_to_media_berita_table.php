<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 — kolom jadwal publikasi terpisah dari tanggal editorial.
 *
 * `tanggal_publikasi` tetap dipakai untuk urutan/arsip portal, sedangkan
 * `jadwal_publikasi_pada` adalah kapan artikel boleh ditayangkan oleh
 * command `berita:terbitkan`. `berita_sumber_id` menautkan artikel hasil
 * sinkron ke konfigurasi sumber (broadcast WA per sumber & audit asal).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media_berita')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            if (! Schema::hasColumn('media_berita', 'jadwal_publikasi_pada')) {
                $table->dateTime('jadwal_publikasi_pada')->nullable()->after('tanggal_publikasi');
            }

            if (! Schema::hasColumn('media_berita', 'sumber_publikasi')) {
                $table->string('sumber_publikasi', 30)->nullable()->after('jadwal_publikasi_pada');
            }

            if (! Schema::hasColumn('media_berita', 'dipublikasikan_pada')) {
                $table->dateTime('dipublikasikan_pada')->nullable()->after('sumber_publikasi');
            }

            if (! Schema::hasColumn('media_berita', 'berita_sumber_id')) {
                $table->uuid('berita_sumber_id')->nullable()->after('kunci_sumber');
            }
        });

        try {
            if (! Schema::hasIndex('media_berita', 'media_berita_jadwal_status_index')) {
                Schema::table('media_berita', function (Blueprint $table) {
                    $table->index(['jadwal_publikasi_pada', 'status_publikasi'], 'media_berita_jadwal_status_index');
                });
            }
        } catch (\Throwable) {
            // Index opsional: jangan gagalkan migrasi bila driver tidak mendukung cek index.
        }

        try {
            if (! Schema::hasIndex('media_berita', 'media_berita_berita_sumber_id_index')) {
                Schema::table('media_berita', function (Blueprint $table) {
                    $table->index('berita_sumber_id', 'media_berita_berita_sumber_id_index');
                });
            }
        } catch (\Throwable) {
            // Index opsional.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('media_berita')) {
            return;
        }

        foreach (['media_berita_jadwal_status_index', 'media_berita_berita_sumber_id_index'] as $index) {
            try {
                if (Schema::hasIndex('media_berita', $index)) {
                    Schema::table('media_berita', function (Blueprint $table) use ($index) {
                        $table->dropIndex($index);
                    });
                }
            } catch (\Throwable) {
                // Abaikan index yang sudah tidak ada.
            }
        }

        foreach (['berita_sumber_id', 'dipublikasikan_pada', 'sumber_publikasi', 'jadwal_publikasi_pada'] as $kolom) {
            if (Schema::hasColumn('media_berita', $kolom)) {
                Schema::table('media_berita', function (Blueprint $table) use ($kolom) {
                    $table->dropColumn($kolom);
                });
            }
        }
    }
};