<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat satu kali eksekusi sinkronisasi per sumber. Bentuk kolom
 * mengikuti tulis_ulang_ai_batch agar UI progres/log konsisten.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('berita_sinkron_batch')) {
            return;
        }

        Schema::create('berita_sinkron_batch', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('sumber_id', 36)->index();
            $table->char('pengguna_id', 36)->nullable();
            $table->enum('dipicu_oleh', ['manual', 'cron'])->default('manual');
            $table->string('model_ai', 120)->nullable();
            $table->string('gaya_bahasa', 30)->nullable();
            $table->string('status', 20)->default('menunggu')->index();
            $table->unsignedInteger('total_ditemukan')->default(0);
            $table->unsignedInteger('diimpor')->default(0);
            $table->unsignedInteger('dilewati_duplikat')->default(0);
            $table->unsignedInteger('dilewati_invalid')->default(0);
            $table->unsignedInteger('gagal')->default(0);
            $table->unsignedInteger('rewrite_dijadwalkan')->default(0);
            $table->unsignedInteger('rewrite_berhasil')->default(0);
            $table->unsignedInteger('rewrite_gagal')->default(0);
            $table->json('berita_ids')->nullable();
            $table->json('log')->nullable();
            $table->text('pesan')->nullable();
            $table->timestamp('dimulai_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index('pengguna_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_sinkron_batch');
    }
};