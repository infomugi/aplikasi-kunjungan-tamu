<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_berita', function (Blueprint $table) {
            if (!Schema::hasColumn('media_berita', 'sumber_media')) {
                $table->string('sumber_media', 100)->nullable()->after('status_publikasi');
            }
            if (!Schema::hasColumn('media_berita', 'url_sumber')) {
                $table->string('url_sumber', 500)->nullable()->after('sumber_media');
            }
            if (!Schema::hasColumn('media_berita', 'sentimen')) {
                $table->string('sentimen', 20)->nullable()->after('url_sumber');
            }
            if (!Schema::hasColumn('media_berita', 'skor_sentimen')) {
                $table->decimal('skor_sentimen', 4, 3)->nullable()->after('sentimen');
            }
            if (!Schema::hasColumn('media_berita', 'sumber_id')) {
                $table->string('sumber_id', 64)->nullable()->after('skor_sentimen');
            }
        });
    }

    public function down(): void
    {
        Schema::table('media_berita', function (Blueprint $table) {
            foreach (['sumber_media', 'url_sumber', 'sentimen', 'skor_sentimen', 'sumber_id'] as $kolom) {
                if (Schema::hasColumn('media_berita', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
