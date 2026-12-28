<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Addendum 16.5 — URL gambar panjang tidak boleh dibuang saat penampungan.
 * `media_berita.gambar_utama` tetap 255; pemotongan terjadi saat promosi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('berita_sinkron_item') || ! Schema::hasColumn('berita_sinkron_item', 'image_url')) {
            return;
        }

        Schema::table('berita_sinkron_item', function (Blueprint $table) {
            $table->string('image_url', 1024)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('berita_sinkron_item') || ! Schema::hasColumn('berita_sinkron_item', 'image_url')) {
            return;
        }

        Schema::table('berita_sinkron_item', function (Blueprint $table) {
            $table->string('image_url', 500)->nullable()->change();
        });
    }
};