<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media_iklan')) {
            return;
        }

        // Data iklan: banner internal (milik admin) atau kode jaringan (fallback).
        Schema::create('media_iklan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('judul', 150);
            $table->string('pengiklan', 150)->nullable();
            $table->string('sumber', 20)->default('banner');
            $table->string('gambar', 500)->nullable();
            $table->string('url_tujuan', 500)->nullable();
            $table->string('alt_teks', 255)->nullable();
            $table->longText('kode_iklan')->nullable();
            $table->string('imprint', 100)->nullable();
            $table->uuid('slot_id')->nullable();
            $table->unsignedInteger('prioritas')->default(0);
            $table->unsignedInteger('bobot')->default(1);
            $table->unsignedInteger('batas_impresi')->nullable();
            $table->datetime('tanggal_mulai')->nullable();
            $table->datetime('tanggal_selesai')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->unsignedInteger('impresi_total')->default(0);
            $table->unsignedInteger('klik_total')->default(0);
            $table->text('catatan')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes('dihapus_pada');

            $table->foreign('slot_id')->references('id')->on('media_iklan_slot')->nullOnDelete();
            $table->index(['status_aktif', 'prioritas'], 'media_iklan_aktif_prioritas_index');
            $table->index(['sumber', 'status_aktif'], 'media_iklan_sumber_aktif_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_iklan');
    }
};
