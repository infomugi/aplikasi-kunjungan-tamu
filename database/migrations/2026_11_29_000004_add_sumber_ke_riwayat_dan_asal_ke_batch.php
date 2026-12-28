<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - riwayat_tulis_ulang_berita.sumber: penanda asal eksekusi
 *   ("Sinkron API", "Bulk AI Writer", "Halaman edit").
 * - tulis_ulang_ai_batch.asal: penanda mesin pembuat batch agar job
 *   dapat menulis label sumber riwayat yang benar.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('riwayat_tulis_ulang_berita') && ! Schema::hasColumn('riwayat_tulis_ulang_berita', 'sumber')) {
            Schema::table('riwayat_tulis_ulang_berita', function (Blueprint $table) {
                $table->string('sumber', 30)->nullable()->after('batch_id');
            });
        }

        if (Schema::hasTable('tulis_ulang_ai_batch') && ! Schema::hasColumn('tulis_ulang_ai_batch', 'asal')) {
            Schema::table('tulis_ulang_ai_batch', function (Blueprint $table) {
                $table->string('asal', 30)->nullable()->after('pengguna_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('riwayat_tulis_ulang_berita') && Schema::hasColumn('riwayat_tulis_ulang_berita', 'sumber')) {
            Schema::table('riwayat_tulis_ulang_berita', function (Blueprint $table) {
                $table->dropColumn('sumber');
            });
        }

        if (Schema::hasTable('tulis_ulang_ai_batch') && Schema::hasColumn('tulis_ulang_ai_batch', 'asal')) {
            Schema::table('tulis_ulang_ai_batch', function (Blueprint $table) {
                $table->dropColumn('asal');
            });
        }
    }
};