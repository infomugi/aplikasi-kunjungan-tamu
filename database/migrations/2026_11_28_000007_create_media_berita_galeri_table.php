<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media_berita_galeri')) {
            return;
        }

        Schema::create('media_berita_galeri', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('berita_id')->constrained('media_berita')->cascadeOnDelete();
            $table->string('path', 255);
            $table->string('keterangan', 255)->nullable();
            $table->integer('urutan')->default(0);
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();

            $table->index(['berita_id', 'urutan'], 'media_berita_galeri_berita_urutan_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_berita_galeri');
    }
};