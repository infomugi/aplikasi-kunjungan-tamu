<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tamu tidak lagi memakai kode OTP. */
    public function up(): void
    {
        Schema::dropIfExists('kunjungan_otp');
    }

    public function down(): void
    {
        Schema::create('kunjungan_otp', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('tujuan_hash', 64);
            $table->string('kode_hash', 64);
            $table->string('keperluan', 20);
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->dateTime('kedaluwarsa_pada')->index();
            $table->dateTime('dipakai_pada')->nullable();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->index(['tujuan_hash', 'keperluan']);
        });
    }
};
