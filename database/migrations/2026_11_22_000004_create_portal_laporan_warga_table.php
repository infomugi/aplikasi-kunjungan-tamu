<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('portal_laporan_warga')) {
            Schema::create('portal_laporan_warga', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('nomor_laporan', 25)->unique();
                $table->string('nama_pelapor', 100);
                $table->string('email', 150)->nullable();
                $table->string('telepon', 30)->nullable();
                $table->string('wilayah', 50);
                $table->string('kategori', 60);
                $table->string('judul', 150);
                $table->string('lokasi', 200);
                $table->date('tanggal_kejadian')->nullable();
                $table->text('kronologi');
                $table->string('foto_path', 500)->nullable();
                $table->boolean('sembunyikan_identitas')->default(false);
                $table->enum('status', ['baru', 'diproses', 'diterbitkan', 'ditolak'])->default('baru');
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_laporan_warga');
    }
};
