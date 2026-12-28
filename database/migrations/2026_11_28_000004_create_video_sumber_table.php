<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('video_sumber')) {
            return;
        }

        Schema::create('video_sumber', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('platform', ['youtube', 'tiktok']);
            $table->enum('tipe_target', ['spotlight', 'short'])->default('spotlight');
            $table->string('handle', 100);
            $table->string('channel_id', 64)->nullable();
            $table->boolean('aktif')->default(true);
            $table->boolean('sinkron_otomatis')->default(true);
            $table->timestamp('terakhir_sinkron_at')->nullable();
            $table->enum('terakhir_status', ['ok', 'error', 'belum'])->default('belum');
            $table->text('pesan_error')->nullable();
            $table->unsignedInteger('terakhir_jumlah')->default(0);
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['platform', 'handle'], 'video_sumber_platform_handle_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_sumber');
    }
};