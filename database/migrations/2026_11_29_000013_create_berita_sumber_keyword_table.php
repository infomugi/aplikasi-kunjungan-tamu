<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-18 (2026-11-29) — cache daftar keyword per sumber `keyword_news`.
 *
 * Tabel ini menyimpan hasil "Sinkron Keyword" (Langkah 1) agar operator dapat
 * memilih keyword yang akan ditarik beritanya. Bersifat idempoten: upsert
 * berdasarkan unik (berita_sumber_id, keyword_id); pilihan manual (`dipilih`)
 * tidak pernah dihapus oleh sinkron ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('berita_sumber_keyword')) {
            return;
        }

        Schema::create('berita_sumber_keyword', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('berita_sumber_id')->constrained('berita_sumber')->cascadeOnDelete();
            $table->char('keyword_id', 36);
            $table->string('label', 255)->nullable();
            $table->string('query', 255)->nullable();
            $table->string('category', 100)->nullable();
            $table->timestamp('last_grabbed_at')->nullable();
            $table->boolean('dipilih')->default(false);
            $table->timestamp('sinkron_pada')->nullable();

            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->unique(['berita_sumber_id', 'keyword_id'], 'berita_sumber_keyword_unik');
            $table->index('dipilih', 'berita_sumber_keyword_dipilih_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita_sumber_keyword');
    }
};