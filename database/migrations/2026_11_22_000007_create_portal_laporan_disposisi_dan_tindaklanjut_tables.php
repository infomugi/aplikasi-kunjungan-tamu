<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('portal_laporan_disposisi')) {
            Schema::create('portal_laporan_disposisi', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('laporan_id')->index();
                $table->uuid('dari_pengguna_id')->nullable();
                $table->string('dari_nama', 100);
                $table->uuid('ke_pengguna_id')->nullable();
                $table->string('ke_nama', 100);
                $table->text('instruksi');
                $table->enum('prioritas', ['rendah', 'normal', 'tinggi', 'segera'])->default('normal');
                $table->date('batas_waktu')->nullable();
                $table->enum('status', ['menunggu', 'diproses', 'selesai'])->default('menunggu');
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (!Schema::hasTable('portal_laporan_tindaklanjut')) {
            Schema::create('portal_laporan_tindaklanjut', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('laporan_id')->index();
                $table->uuid('disposisi_id')->nullable()->index();
                $table->uuid('pengguna_id')->nullable();
                $table->string('petugas', 100);
                $table->date('tanggal');
                $table->text('isi');
                $table->text('hasil')->nullable();
                $table->enum('status', ['proses', 'selesai'])->default('proses');
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_laporan_tindaklanjut');
        Schema::dropIfExists('portal_laporan_disposisi');
    }
};
