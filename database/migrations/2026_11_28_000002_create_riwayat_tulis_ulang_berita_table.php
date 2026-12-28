<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_tulis_ulang_berita', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('berita_id');
            $table->uuid('batch_id')->nullable();
            $table->uuid('pengguna_id')->nullable();
            $table->string('gaya_bahasa', 30)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('status', 20)->default('berhasil');
            $table->text('pesan')->nullable();
            $table->unsignedInteger('durasi')->default(0);
            $table->json('sebelum');
            $table->json('sesudah')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index('berita_id');
            $table->index('batch_id');
            $table->index('pengguna_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_tulis_ulang_berita');
    }
};