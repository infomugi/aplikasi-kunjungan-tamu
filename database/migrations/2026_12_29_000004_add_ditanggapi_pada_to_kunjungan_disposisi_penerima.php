<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dasar hitungan ketepatan tanggapan OPD.
        Schema::table('kunjungan_disposisi_penerima', fn (Blueprint $table) => $table->timestamp('ditanggapi_pada')->nullable());
    }

    public function down(): void
    {
        Schema::table('kunjungan_disposisi_penerima', fn (Blueprint $table) => $table->dropColumn('ditanggapi_pada'));
    }
};
