<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tulis_ulang_ai_batch', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('pengguna_id', 36)->nullable();
            $table->string('gaya_bahasa', 30)->default('jurnalistik');
            $table->string('model', 120)->nullable();
            $table->string('status', 20)->default('menunggu')->index();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('diproses')->default(0);
            $table->unsignedInteger('berhasil')->default(0);
            $table->unsignedInteger('gagal')->default(0);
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
        Schema::dropIfExists('tulis_ulang_ai_batch');
    }
};