<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('portal_video')) {
            Schema::create('portal_video', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->enum('tipe', ['spotlight', 'short'])->default('spotlight');
                $table->string('tag', 100)->nullable();
                $table->string('judul', 255);
                $table->text('deskripsi')->nullable();
                $table->string('thumbnail', 500);
                $table->string('durasi', 10)->default('00:00');
                $table->string('jumlah_tayangan', 30)->default('0 tayangan');
                $table->integer('jumlah_suka')->default(0);
                $table->integer('urutan')->default(0);
                $table->boolean('status_aktif')->default(true);
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (!Schema::hasTable('portal_wilayah')) {
            Schema::create('portal_wilayah', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('nama', 50)->unique();
                $table->string('cakupan', 255)->nullable();
                $table->integer('urutan')->default(0);
                $table->boolean('status_aktif')->default(true);
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_wilayah');
        Schema::dropIfExists('portal_video');
    }
};
