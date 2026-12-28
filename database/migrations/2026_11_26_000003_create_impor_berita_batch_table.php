<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('impor_berita_batch', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('pengguna_id', 36)->nullable();
            $table->char('kategori_id', 36);
            $table->string('status_publikasi', 20)->default('published');
            $table->string('nama_berkas', 255);
            $table->string('disk', 50);
            $table->string('path', 500);
            $table->string('status', 20)->default('menunggu')->index();
            $table->unsignedInteger('total_baris')->default(0);
            $table->unsignedInteger('siap_impor')->default(0);
            $table->unsignedInteger('diimpor')->default(0);
            $table->unsignedInteger('dilewati_duplikat')->default(0);
            $table->unsignedInteger('dilewati_invalid')->default(0);
            $table->unsignedInteger('duplikat_di_file')->default(0);
            $table->unsignedInteger('duplikat_di_db')->default(0);
            $table->json('errors')->nullable();
            $table->text('pesan')->nullable();
            $table->timestamp('dimulai_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index('kategori_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impor_berita_batch');
    }
};
