<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sys_pengguna', function (Blueprint $table) {
            $table->text('dua_faktor_rahasia')->nullable();
            $table->timestamp('dua_faktor_aktif_pada')->nullable();
            // Langkah waktu kode terakhir, supaya satu kode tidak bisa dipakai dua kali.
            $table->unsignedBigInteger('dua_faktor_langkah')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sys_pengguna', function (Blueprint $table) {
            $table->dropColumn(['dua_faktor_rahasia', 'dua_faktor_aktif_pada', 'dua_faktor_langkah']);
        });
    }
};
