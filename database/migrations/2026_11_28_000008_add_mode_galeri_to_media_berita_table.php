<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media_berita') || Schema::hasColumn('media_berita', 'mode_galeri')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            $table->string('mode_galeri', 20)->nullable()->after('keterangan_gambar');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('media_berita') || !Schema::hasColumn('media_berita', 'mode_galeri')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            $table->dropColumn('mode_galeri');
        });
    }
};