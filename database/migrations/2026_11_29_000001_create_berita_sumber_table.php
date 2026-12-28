<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar sumber integrasi berita eksternal (REST JSON / RSS).
 * Struktur sumber dibuat independen dari media_berita agar konfigurasi
 * pemetaan bisa diubah tanpa menyentuh artikel hasil sinkron.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('berita_sumber')) {
            return;
        }

        Schema::create('berita_sumber', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama', 100);
            $table->enum('jenis', ['json', 'rss'])->default('json');
            $table->string('endpoint', 500);
            $table->string('base_url', 255)->nullable();
            $table->enum('mode', ['list', 'keyword_news'])->default('list');
            $table->string('parent_path', 255)->nullable();
            $table->string('parent_items_path', 100)->default('items');
            $table->string('detail_path', 255)->nullable();
            $table->json('parent_query')->nullable();
            $table->json('detail_query')->nullable();
            $table->enum('mode_bulan', ['berjalan', 'tetap'])->default('berjalan');
            $table->char('bulan_tetap', 7)->nullable();
            $table->unsignedTinyInteger('batas_keyword')->default(5);
            $table->unsignedTinyInteger('maks_halaman_per_keyword')->default(1);
            $table->boolean('bulan_sumber_halaman')->default(true);
            $table->boolean('bersihkan_boilerplate')->default(true);
            $table->string('metode', 10)->default('GET');
            $table->enum('auth_tipe', ['none', 'header', 'query', 'bearer'])->default('none');
            $table->string('auth_nama', 100)->nullable();
            $table->json('headers')->nullable();
            $table->string('items_path', 200)->nullable();
            $table->json('pagination')->nullable();
            $table->json('mapping')->nullable();
            $table->json('mapping_kategori')->nullable();
            $table->foreignUuid('kategori_id')->nullable()->constrained('media_kategori_berita')->nullOnDelete();
            $table->string('wilayah', 50)->nullable();
            $table->foreignUuid('penulis_id')->nullable()->constrained('sys_pengguna')->nullOnDelete();
            $table->string('nama_penerbit', 100)->nullable();
            $table->unsignedInteger('batas_per_run')->default(10);
            $table->unsignedTinyInteger('maks_halaman')->default(1);
            $table->string('format_tanggal', 50)->nullable();
            $table->boolean('url_artikel_dedup')->default(true);
            $table->boolean('aktif')->default(true);
            $table->boolean('sinkron_otomatis')->default(false);
            $table->unsignedInteger('interval_menit')->default(60);
            $table->boolean('auto_rewrite')->default(false);
            $table->string('model_ai', 120)->nullable();
            $table->string('gaya_bahasa', 30)->nullable();
            $table->timestamp('terakhir_sinkron_at')->nullable();
            $table->enum('terakhir_status', ['belum', 'ok', 'error', 'sebagian'])->default('belum');
            $table->unsignedInteger('terakhir_jumlah')->default(0);
            $table->unsignedInteger('terakhir_rewrite')->default(0);
            $table->text('pesan_error')->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();

            $table->index('aktif');
            $table->index('sinkron_otomatis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_sumber');
    }
};