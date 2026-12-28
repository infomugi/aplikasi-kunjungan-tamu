<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci deduplikasi artikel hasil sinkron. Sengaja TIDAK unik karena data
 * lama (impor manual/seed) dapat memiliki nilai yang sama sebelum fitur ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media_berita')) {
            return;
        }

        if (Schema::hasColumn('media_berita', 'kunci_sumber')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            $table->string('kunci_sumber', 64)->nullable()->after('sumber_id');
            $table->index('kunci_sumber');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('media_berita') || ! Schema::hasColumn('media_berita', 'kunci_sumber')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            $table->dropIndex(['kunci_sumber']);
            $table->dropColumn('kunci_sumber');
        });
    }
};