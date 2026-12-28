<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-19 (2026-11-29) — atribusi keyword per item penampungan + cache
 * "Cek jumlah berita" per keyword.
 *
 * - `berita_sinkron_item.keyword_id`/`keyword_label` diisi saat item
 *   ditampung (diambil dari `__parent` pada mode keyword → news), agar kolom
 *   "Di Penampungan" dan atribusi per keyword dapat dihitung.
 * - `berita_sumber_keyword.jumlah_berita`/`cek_pada` menyimpan hasil satu
 *   panggilan GET gratis (`per_page=1`, baca `data.pagination.total`).
 *
 * Idempoten: setiap kolom diperiksa dengan `Schema::hasColumn`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('berita_sinkron_item')) {
            if (! Schema::hasColumn('berita_sinkron_item', 'keyword_id')) {
                Schema::table('berita_sinkron_item', function (Blueprint $table) {
                    $table->char('keyword_id', 36)->nullable()->after('berita_sinkron_batch_id');
                    $table->index('keyword_id', 'berita_sinkron_item_keyword_id_index');
                });
            }

            if (! Schema::hasColumn('berita_sinkron_item', 'keyword_label')) {
                Schema::table('berita_sinkron_item', function (Blueprint $table) {
                    $table->string('keyword_label', 120)->nullable()->after('keyword_id');
                });
            }
        }

        if (Schema::hasTable('berita_sumber_keyword')) {
            if (! Schema::hasColumn('berita_sumber_keyword', 'jumlah_berita')) {
                Schema::table('berita_sumber_keyword', function (Blueprint $table) {
                    $table->unsignedInteger('jumlah_berita')->nullable();
                });
            }

            if (! Schema::hasColumn('berita_sumber_keyword', 'cek_pada')) {
                Schema::table('berita_sumber_keyword', function (Blueprint $table) {
                    $table->timestamp('cek_pada')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('berita_sinkron_item')) {
            if (Schema::hasColumn('berita_sinkron_item', 'keyword_label')) {
                Schema::table('berita_sinkron_item', function (Blueprint $table) {
                    $table->dropColumn('keyword_label');
                });
            }

            if (Schema::hasColumn('berita_sinkron_item', 'keyword_id')) {
                Schema::table('berita_sinkron_item', function (Blueprint $table) {
                    $table->dropIndex('berita_sinkron_item_keyword_id_index');
                    $table->dropColumn('keyword_id');
                });
            }
        }

        if (Schema::hasTable('berita_sumber_keyword')) {
            if (Schema::hasColumn('berita_sumber_keyword', 'cek_pada')) {
                Schema::table('berita_sumber_keyword', function (Blueprint $table) {
                    $table->dropColumn('cek_pada');
                });
            }

            if (Schema::hasColumn('berita_sumber_keyword', 'jumlah_berita')) {
                Schema::table('berita_sumber_keyword', function (Blueprint $table) {
                    $table->dropColumn('jumlah_berita');
                });
            }
        }
    }
};