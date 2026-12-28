<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. SISTEM & OTENTIKASI (sys_*)
        Schema::create('sys_peran', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama_peran', 50);
            $table->string('slug', 50)->unique();
            $table->string('deskripsi', 255)->nullable();
            $table->json('hak_akses')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('sys_pengguna', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('peran_id')->constrained('sys_peran')->restrictOnDelete();
            $table->string('nama_lengkap', 100);
            $table->string('email', 100)->unique();
            $table->string('kata_sandi', 255);
            $table->string('nomor_telepon', 25)->nullable();
            $table->string('foto_profil', 255)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->rememberToken();
            $table->timestamp('terakhir_masuk')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes('dihapus_pada');
        });

        Schema::create('sys_pengaturan_situs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kunci_pengaturan', 100)->unique();
            $table->longText('nilai_pengaturan')->nullable();
            $table->string('kelompok', 50)->default('umum');
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('sys_log_aktivitas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pengguna_id')->nullable()->constrained('sys_pengguna')->nullOnDelete();
            $table->string('jenis_aksi', 50);
            $table->string('nama_tabel', 100);
            $table->uuid('id_entitas')->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->string('alamat_ip', 45)->nullable();
            $table->string('agen_pengguna', 255)->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
        });

        // 2. REFERENSI WILAYAH (ref_*)
        Schema::create('ref_kecamatan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama_kecamatan', 100);
            $table->string('slug', 100)->unique();
            $table->string('alamat_kantor', 255)->nullable();
            $table->string('nomor_telepon', 25)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('ref_desa_kelurahan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kecamatan_id')->constrained('ref_kecamatan')->cascadeOnDelete();
            $table->string('nama_desa_kelurahan', 100);
            $table->string('slug', 100);
            $table->enum('jenis', ['desa', 'kelurahan'])->default('desa');
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['kecamatan_id', 'slug']);
        });

        // 3. PUBLIKASI & MEDIA (media_*)
        Schema::create('media_kategori_berita', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama_kategori', 100);
            $table->string('slug', 100)->unique();
            $table->string('kode_warna_hex', 10)->default('#1bb55c');
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('media_berita', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kategori_id')->constrained('media_kategori_berita')->restrictOnDelete();
            $table->foreignUuid('penulis_id')->constrained('sys_pengguna')->restrictOnDelete();
            $table->string('judul', 255);
            $table->string('slug', 255)->unique();
            $table->text('ringkasan');
            $table->longText('isi_konten');
            $table->string('gambar_utama', 255);
            $table->string('keterangan_gambar', 255)->nullable();
            $table->integer('jumlah_dilihat')->default(0);
            $table->boolean('status_unggulan')->default(false);
            $table->enum('status_publikasi', ['draft', 'published', 'archived'])->default('draft');
            $table->timestamp('tanggal_publikasi')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes('dihapus_pada');
        });

        Schema::create('media_galeri_album', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('judul_album', 200);
            $table->string('slug', 200)->unique();
            $table->date('tanggal_kegiatan')->nullable();
            $table->string('gambar_sampul', 255)->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('status_tampil')->default(true);
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('media_galeri_foto', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('album_id')->constrained('media_galeri_album')->cascadeOnDelete();
            $table->string('judul_foto', 200);
            $table->string('gambar_url', 255);
            $table->text('keterangan_foto')->nullable();
            $table->enum('tipe_grid', ['normal', 'col-span-2 row-span-2', 'col-span-1 row-span-2', 'col-span-2 row-span-1'])->default('normal');
            $table->integer('urutan')->default(0);
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('media_kategori_unduhan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama_kategori', 100);
            $table->string('slug', 100)->unique();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('media_unduhan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kategori_id')->constrained('media_kategori_unduhan')->restrictOnDelete();
            $table->foreignUuid('pengunggah_id')->constrained('sys_pengguna')->restrictOnDelete();
            $table->string('judul_dokumen', 255);
            $table->string('berkas_path', 255);
            $table->string('ekstensi_berkas', 10);
            $table->string('ukuran_berkas', 20);
            $table->string('nama_ikon', 50)->default('file-text');
            $table->integer('jumlah_unduhan')->default(0);
            $table->boolean('status_publik')->default(true);
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            $table->softDeletes('dihapus_pada');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_unduhan');
        Schema::dropIfExists('media_kategori_unduhan');
        Schema::dropIfExists('media_galeri_foto');
        Schema::dropIfExists('media_galeri_album');
        Schema::dropIfExists('media_berita');
        Schema::dropIfExists('media_kategori_berita');
        Schema::dropIfExists('ref_desa_kelurahan');
        Schema::dropIfExists('ref_kecamatan');
        Schema::dropIfExists('sys_log_aktivitas');
        Schema::dropIfExists('sys_pengaturan_situs');
        Schema::dropIfExists('sys_pengguna');
        Schema::dropIfExists('sys_peran');
    }
};
