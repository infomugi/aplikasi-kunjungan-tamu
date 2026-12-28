<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_berita', function (Blueprint $table) {
            if (!Schema::hasColumn('media_berita', 'wilayah')) {
                $table->string('wilayah', 50)->nullable()->after('status_unggulan');
            }
            if (!Schema::hasColumn('media_berita', 'status_headline')) {
                $table->boolean('status_headline')->default(false)->after('wilayah');
            }
            if (!Schema::hasColumn('media_berita', 'status_pilihan_editor')) {
                $table->boolean('status_pilihan_editor')->default(false)->after('status_headline');
            }
            if (!Schema::hasColumn('media_berita', 'kutipan')) {
                $table->text('kutipan')->nullable()->after('isi_konten');
            }
            if (!Schema::hasColumn('media_berita', 'tag')) {
                $table->json('tag')->nullable()->after('kutipan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('media_berita', function (Blueprint $table) {
            foreach (['wilayah', 'status_headline', 'status_pilihan_editor', 'kutipan', 'tag'] as $kolom) {
                if (Schema::hasColumn('media_berita', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
