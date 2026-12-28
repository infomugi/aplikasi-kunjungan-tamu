<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4 — tabel penampungan hasil sinkron (gate penuh).
 *
 * Sinkron tidak lagi membuat baris media_berita. Setiap item masuk ke sini
 * dengan naskah asli utuh; promosi ke /admin/berita hanya lewat aksi editor
 * atau mode otomatis per sumber.
 *
 * Unik (berita_sumber_id, kunci_sumber) menjadi anti-duplikat sejak fase
 * tampung, sehingga item yang sudah ditolak pun tetap terdeteksi pada run
 * berikutnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('berita_sinkron_item')) {
            return;
        }

        Schema::create('berita_sinkron_item', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('berita_sumber_id')->constrained('berita_sumber')->cascadeOnDelete();
            $table->char('berita_sinkron_batch_id', 36)->nullable();
            $table->string('kunci_sumber', 64);

            // Naskah asli tidak pernah ditimpa hasil rewrite.
            $table->string('judul_asli', 255);
            $table->longText('isi_asli');
            $table->string('judul_hasil', 255)->nullable();
            $table->longText('isi_hasil')->nullable();
            $table->text('ringkasan')->nullable();
            $table->json('sebelum_rewrite')->nullable();
            $table->json('sesudah_rewrite')->nullable();
            $table->string('status_rewrite', 20)->default('nonaktif');
            $table->text('alasan_rewrite')->nullable();

            // Penanda kebersihan konten (kontrak log Fase 1).
            $table->boolean('bersih')->default(false);
            $table->unsignedInteger('char_sebelum_bersih')->default(0);
            $table->unsignedInteger('char_sesudah_bersih')->default(0);

            // Media & atribusi.
            $table->string('image_url', 1024)->nullable();
            $table->string('caption_gambar', 255)->nullable();
            $table->string('sumber_nama', 100)->nullable();
            $table->string('nama_penerbit', 100)->nullable();
            $table->string('url_sumber', 500)->nullable();
            $table->timestamp('tanggal_sumber')->nullable();

            // Meta editorial.
            $table->foreignUuid('kategori_id')->nullable()->constrained('media_kategori_berita')->nullOnDelete();
            $table->string('wilayah', 50)->nullable();
            $table->json('tag')->nullable();
            $table->string('sentimen', 20)->nullable();
            $table->decimal('skor_sentimen', 4, 3)->nullable();

            // Alur promosi.
            $table->string('status', 20)->default('menunggu');
            $table->char('media_berita_id', 36)->nullable();
            $table->timestamp('dipromosikan_pada')->nullable();
            $table->timestamp('dipublikasikan_pada')->nullable();

            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->unique(['berita_sumber_id', 'kunci_sumber'], 'berita_sinkron_item_unik');
            $table->index(['status', 'dibuat_pada'], 'berita_sinkron_item_status_tanggal_index');
            $table->index('status_rewrite', 'berita_sinkron_item_status_rewrite_index');
            $table->index('berita_sinkron_batch_id', 'berita_sinkron_item_batch_index');
            $table->index('media_berita_id', 'berita_sinkron_item_berita_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_sinkron_item');
    }
};