<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media_berita') || Schema::hasColumn('media_berita', 'nama_penerbit')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            $table->string('nama_penerbit', 100)->nullable()->after('penulis_id');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('media_berita') || !Schema::hasColumn('media_berita', 'nama_penerbit')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            $table->dropColumn('nama_penerbit');
        });
    }
};