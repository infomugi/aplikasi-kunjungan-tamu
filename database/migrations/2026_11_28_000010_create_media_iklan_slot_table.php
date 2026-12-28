<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media_iklan_slot')) {
            return;
        }

        // Slot iklan = posisi penempatan di halaman publik (placement key).
        Schema::create('media_iklan_slot', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kunci', 100)->unique();
            $table->string('nama', 150);
            $table->string('kelompok', 50)->default('global');
            $table->string('format', 30)->default('responsive');
            $table->unsignedInteger('lebar')->nullable();
            $table->unsignedInteger('tinggi')->nullable();
            $table->unsignedInteger('lebar_mobile')->nullable();
            $table->unsignedInteger('tinggi_mobile')->nullable();
            $table->longText('kode_jaringan')->nullable();
            $table->string('ad_client', 150)->nullable();
            $table->string('ad_slot', 100)->nullable();
            $table->string('ad_format', 50)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->boolean('muat_lazy')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();

            $table->index(['kelompok', 'status_aktif'], 'media_iklan_slot_kelompok_aktif_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_iklan_slot');
    }
};
