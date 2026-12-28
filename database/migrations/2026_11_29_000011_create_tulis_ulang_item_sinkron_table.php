<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4 — batch khusus tulis ulang AI untuk item di tabel penampungan.
 *
 * Dipisahkan dari `tulis_ulang_ai_batch` karena batch lama menyimpan id
 * `media_berita` dan diproses oleh ProsesTulisUlangAi, sedangkan di sini id
 * yang diproses adalah id `berita_sinkron_item`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tulis_ulang_item_sinkron')) {
            return;
        }

        Schema::create('tulis_ulang_item_sinkron', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('sumber_id')->nullable()->constrained('berita_sumber')->nullOnDelete();
            $table->uuid('pengguna_id')->nullable();
            $table->string('asal', 30)->default('sinkron_tampung');
            $table->string('gaya_bahasa', 30)->nullable();
            $table->string('gaya_judul', 30)->nullable();
            $table->string('gaya_isi', 30)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('diproses')->default(0);
            $table->unsignedInteger('berhasil')->default(0);
            $table->unsignedInteger('gagal')->default(0);
            $table->json('item_ids');
            $table->json('log')->nullable();
            $table->text('pesan')->nullable();
            $table->timestamp('dimulai_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->index('sumber_id');
            $table->index(['status', 'dibuat_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tulis_ulang_item_sinkron');
    }
};