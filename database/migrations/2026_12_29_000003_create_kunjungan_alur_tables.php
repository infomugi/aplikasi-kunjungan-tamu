<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kunjungan', function (Blueprint $table) {
            // Awal status saat ini; dasar hitungan batas waktu.
            $table->timestamp('status_sejak')->nullable();
        });
        DB::table('kunjungan')->update(['status_sejak' => DB::raw('diperbarui_pada')]);

        Schema::table('kunjungan_disposisi', function (Blueprint $table) {
            $table->string('jabatan_pengirim', 330)->nullable();
        });

        // Penghitung nomor per tahun; barisnya dikunci saat nomor diambil.
        Schema::create('kunjungan_penomoran', function (Blueprint $table) {
            $table->unsignedSmallInteger('tahun')->primary();
            $table->unsignedInteger('terakhir')->default(0);
        });

        Schema::create('kunjungan_usulan_jadwal', function (Blueprint $table) {
            $this->induk($table);
            $table->dateTime('mulai')->index();
            $table->dateTime('selesai');
            $table->unsignedTinyInteger('urutan');
            $table->string('pengusul', 10)->default('tamu');
            $this->waktu($table);
            $table->unique(['kunjungan_id', 'pengusul', 'urutan'], 'kunjungan_usulan_unik');
        });

        Schema::create('kunjungan_otp', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('tujuan_hash', 64);
            $table->string('kode_hash', 64);
            $table->string('keperluan', 20);
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->dateTime('kedaluwarsa_pada')->index();
            $table->dateTime('dipakai_pada')->nullable();
            $this->waktu($table);
            $table->index(['tujuan_hash', 'keperluan']);
        });

        Schema::create('kunjungan_jadwal', function (Blueprint $table) {
            $this->induk($table);
            $table->foreignUuid('ruang_id')->constrained('ref_ruang')->restrictOnDelete();
            $table->dateTime('mulai');
            $table->dateTime('selesai');
            $table->string('token_qr_hash', 64)->unique();
            $table->boolean('aktif')->default(true);
            $this->waktu($table);
            $table->index(['ruang_id', 'aktif', 'mulai']);
        });

        Schema::create('kunjungan_kehadiran', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('jadwal_id')->unique()->constrained('kunjungan_jadwal')->restrictOnDelete();
            $table->dateTime('masuk');
            $table->dateTime('keluar')->nullable();
            $table->foreignUuid('petugas_id')->constrained('sys_pengguna')->restrictOnDelete();
            $this->waktu($table);
        });

        Schema::create('kunjungan_laporan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kunjungan_id')->unique()->constrained('kunjungan')->restrictOnDelete();
            $table->text('ringkasan');
            $table->text('peserta')->nullable();
            $table->foreignUuid('dibuat_oleh')->constrained('sys_pengguna')->restrictOnDelete();
            $this->waktu($table);
        });

        Schema::create('kunjungan_tindak_lanjut', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('laporan_id')->constrained('kunjungan_laporan')->restrictOnDelete();
            $table->foreignUuid('unit_kerja_id')->constrained('ref_unit_kerja')->restrictOnDelete();
            $table->text('uraian');
            $table->date('tenggat');
            $table->string('status', 10)->default('TERBUKA');
            $this->waktu($table);
            $table->index(['status', 'tenggat']);
        });

        Schema::create('kunjungan_riwayat_status', function (Blueprint $table) {
            $this->induk($table);
            $table->string('dari', 20)->nullable();
            $table->string('ke', 20);
            $table->uuid('pelaku_id')->nullable();
            $table->string('jabatan', 330)->nullable();
            $table->text('alasan')->nullable();
            $this->waktu($table);
        });

        Schema::create('kunjungan_notifikasi', function (Blueprint $table) {
            $this->induk($table);
            // Kosong = tamu.
            $table->foreignUuid('pengguna_id')->nullable()->constrained('sys_pengguna')->restrictOnDelete();
            $table->string('kanal', 10);
            $table->string('templat', 30);
            $table->string('status', 10)->default('antre')->index();
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->string('galat', 250)->nullable();
            $table->string('kunci_unik', 190)->unique();
            $this->waktu($table);
        });
    }

    public function down(): void
    {
        foreach (['notifikasi', 'riwayat_status', 'tindak_lanjut', 'laporan', 'kehadiran', 'jadwal', 'otp', 'usulan_jadwal', 'penomoran'] as $nama) {
            Schema::dropIfExists('kunjungan_'.$nama);
        }

        Schema::table('kunjungan_disposisi', fn (Blueprint $table) => $table->dropColumn('jabatan_pengirim'));
        Schema::table('kunjungan', fn (Blueprint $table) => $table->dropColumn('status_sejak'));
    }

    private function induk(Blueprint $table): void
    {
        $table->uuid('id')->primary();
        $table->foreignUuid('kunjungan_id')->constrained('kunjungan')->restrictOnDelete();
    }

    private function waktu(Blueprint $table): void
    {
        $table->timestamp('dibuat_pada')->useCurrent();
        $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
    }
};
