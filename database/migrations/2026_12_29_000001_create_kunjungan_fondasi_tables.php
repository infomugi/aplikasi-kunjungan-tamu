<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_unit_kerja', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('induk_id')->nullable()->index();
            $table->string('nama', 150);
            $table->string('singkatan', 30)->nullable();
            $table->string('jenis', 20);
            $table->boolean('aktif')->default(true);
            $this->waktu($table);
        });

        Schema::create('ref_instansi_asal', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama', 200)->index();
            $table->string('jenis', 30);
            $table->string('kabupaten_kota', 100)->nullable();
            $table->string('provinsi', 100)->nullable();
            $this->waktu($table);
        });

        Schema::create('ref_ruang', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama', 100);
            $table->string('lokasi', 200)->nullable();
            $table->unsignedInteger('kapasitas')->nullable();
            $table->boolean('aktif')->default(true);
            $this->waktu($table);
        });

        Schema::create('ref_hari_libur', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->date('tanggal')->unique();
            $table->string('keterangan', 150);
            $this->waktu($table);
        });

        Schema::create('kunjungan_penugasan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pengguna_id')->constrained('sys_pengguna')->restrictOnDelete();
            $table->foreignUuid('unit_kerja_id')->constrained('ref_unit_kerja')->restrictOnDelete();
            $table->string('jabatan', 150);
            $table->string('peran', 30);
            $table->date('mulai');
            $table->date('selesai')->nullable();
            $table->uuid('mewakili_id')->nullable()->index();
            $table->timestamp('dicabut_pada')->nullable();
            $this->waktu($table);
            $table->index(['pengguna_id', 'peran']);
        });

        Schema::create('kunjungan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nomor', 20)->unique();
            $table->string('jenis', 15)->default('terjadwal');
            $table->foreignUuid('instansi_id')->nullable()->constrained('ref_instansi_asal')->restrictOnDelete();
            // Unit pembina bidang; menentukan kunjungan yang terlihat oleh Asisten.
            $table->foreignUuid('unit_bidang_id')->nullable()->constrained('ref_unit_kerja')->restrictOnDelete();
            $table->string('topik', 200);
            $table->text('tujuan');
            $table->unsignedInteger('jumlah_rencana')->default(1);
            $table->unsignedInteger('jumlah_hadir')->nullable();
            $table->string('status', 20)->index();
            $table->unsignedInteger('versi')->default(1);
            $table->string('usulan_keputusan', 20)->nullable();
            $table->text('usulan_alasan')->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->string('versi_persetujuan', 20)->nullable();
            $this->waktu($table);
            $table->index('dibuat_pada');
        });

        Schema::create('kunjungan_kontak', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kunjungan_id')->constrained('kunjungan')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->string('jabatan', 150)->nullable();
            $table->text('telepon')->nullable();
            $table->text('email')->nullable();
            $table->string('telepon_hash', 64)->nullable()->index();
            $table->string('email_hash', 64)->nullable()->index();
            $this->waktu($table);
        });

        Schema::create('kunjungan_berkas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kunjungan_id')->constrained('kunjungan')->restrictOnDelete();
            $table->string('jenis', 30);
            $table->string('nama_asli', 200);
            $table->string('path', 300);
            $table->string('mime', 60);
            $table->unsignedBigInteger('ukuran');
            $table->string('sha256', 64);
            $table->string('status_pindai', 15)->default('menunggu');
            $this->waktu($table);
        });

        Schema::create('kunjungan_disposisi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kunjungan_id')->constrained('kunjungan')->restrictOnDelete();
            $table->uuid('induk_id')->nullable()->index();
            $table->foreignUuid('pengirim_id')->constrained('sys_pengguna')->restrictOnDelete();
            $table->text('instruksi');
            $table->string('sifat', 15)->default('biasa');
            $table->date('batas_waktu')->nullable();
            // Kosong = konsep, belum terlihat oleh OPD.
            $table->timestamp('dikirim_pada')->nullable();
            $this->waktu($table);
        });

        Schema::create('kunjungan_disposisi_penerima', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('disposisi_id')->constrained('kunjungan_disposisi')->cascadeOnDelete();
            $table->foreignUuid('unit_kerja_id')->constrained('ref_unit_kerja')->restrictOnDelete();
            $table->string('sebagai', 15);
            $table->string('status', 15)->default('TERKIRIM');
            $table->timestamp('dibaca_pada')->nullable();
            $table->text('alasan')->nullable();
            $this->waktu($table);
            $table->unique(['disposisi_id', 'unit_kerja_id'], 'kunjungan_penerima_unik');
        });

        Schema::create('kunjungan_pic', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kunjungan_id')->constrained('kunjungan')->cascadeOnDelete();
            $table->foreignUuid('pengguna_id')->constrained('sys_pengguna')->restrictOnDelete();
            $table->foreignUuid('unit_kerja_id')->constrained('ref_unit_kerja')->restrictOnDelete();
            $this->waktu($table);
            $table->unique(['kunjungan_id', 'pengguna_id', 'unit_kerja_id'], 'kunjungan_pic_unik');
        });
    }

    public function down(): void
    {
        foreach ([
            'kunjungan_pic', 'kunjungan_disposisi_penerima', 'kunjungan_disposisi',
            'kunjungan_berkas', 'kunjungan_kontak', 'kunjungan', 'kunjungan_penugasan',
            'ref_hari_libur', 'ref_ruang', 'ref_instansi_asal', 'ref_unit_kerja',
        ] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }

    private function waktu(Blueprint $table): void
    {
        $table->timestamp('dibuat_pada')->useCurrent();
        $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
    }
};
