<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penambahan skema untuk sumber bertingkat (preset Simanis / Infomugi):
 * base URL yang dapat disetel, mode list vs keyword_news, konfigurasi
 * parent → detail, serta pembatas biaya per run.
 *
 * Migrasi 000001 juga sudah memuat kolom ini untuk instalasi baru; migrasi
 * ini menjaga database yang dibuat sebelum amandemen tetap sinkron. Setiap
 * kolom dijaga terpisah agar aman dijalankan berulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('berita_sumber')) {
            return;
        }

        Schema::table('berita_sumber', function (Blueprint $table) {
            if (! Schema::hasColumn('berita_sumber', 'base_url')) {
                $table->string('base_url', 255)->nullable()->after('endpoint');
            }

            if (! Schema::hasColumn('berita_sumber', 'mode')) {
                $table->enum('mode', ['list', 'keyword_news'])->default('list')->after('base_url');
            }

            if (! Schema::hasColumn('berita_sumber', 'parent_path')) {
                $table->string('parent_path', 255)->nullable()->after('mode');
            }

            if (! Schema::hasColumn('berita_sumber', 'parent_items_path')) {
                $table->string('parent_items_path', 100)->default('items')->after('parent_path');
            }

            if (! Schema::hasColumn('berita_sumber', 'parent_query')) {
                $table->json('parent_query')->nullable()->after('parent_items_path');
            }

            if (! Schema::hasColumn('berita_sumber', 'detail_path')) {
                $table->string('detail_path', 255)->nullable()->after('parent_query');
            }

            if (! Schema::hasColumn('berita_sumber', 'detail_query')) {
                $table->json('detail_query')->nullable()->after('detail_path');
            }

            if (! Schema::hasColumn('berita_sumber', 'mode_bulan')) {
                $table->enum('mode_bulan', ['berjalan', 'tetap'])->default('berjalan')->after('detail_query');
            }

            if (! Schema::hasColumn('berita_sumber', 'bulan_tetap')) {
                $table->char('bulan_tetap', 7)->nullable()->after('mode_bulan');
            }

            if (! Schema::hasColumn('berita_sumber', 'batas_keyword')) {
                $table->unsignedTinyInteger('batas_keyword')->default(5)->after('bulan_tetap');
            }

            if (! Schema::hasColumn('berita_sumber', 'maks_halaman_per_keyword')) {
                $table->unsignedTinyInteger('maks_halaman_per_keyword')->default(1)->after('batas_keyword');
            }

            if (! Schema::hasColumn('berita_sumber', 'bulan_sumber_halaman')) {
                $table->boolean('bulan_sumber_halaman')->default(true)->after('maks_halaman_per_keyword');
            }

            if (! Schema::hasColumn('berita_sumber', 'bersihkan_boilerplate')) {
                $table->boolean('bersihkan_boilerplate')->default(true)->after('bulan_sumber_halaman');
            }

            if (! Schema::hasColumn('berita_sumber', 'mapping_kategori')) {
                $table->json('mapping_kategori')->nullable()->after('mapping');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('berita_sumber')) {
            return;
        }

        $kolom = [
            'base_url', 'mode', 'parent_path', 'parent_items_path', 'parent_query',
            'detail_path', 'detail_query', 'mode_bulan', 'bulan_tetap', 'batas_keyword',
            'maks_halaman_per_keyword', 'bulan_sumber_halaman', 'bersihkan_boilerplate',
            'mapping_kategori',
        ];

        foreach ($kolom as $nama) {
            if (Schema::hasColumn('berita_sumber', $nama)) {
                Schema::table('berita_sumber', function (Blueprint $table) use ($nama) {
                    $table->dropColumn($nama);
                });
            }
        }
    }
};