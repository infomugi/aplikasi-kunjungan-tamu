<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 — tautan batch rewrite ke sumber integrasi asal.
 *
 * Dibutuhkan agar job rewrite dapat menjadwalkan publikasi otomatis
 * (mode & offset diambil dari konfigurasi sumber) dan mencatat asal.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tulis_ulang_ai_batch')) {
            return;
        }

        Schema::table('tulis_ulang_ai_batch', function (Blueprint $table) {
            if (! Schema::hasColumn('tulis_ulang_ai_batch', 'sumber_id')) {
                $table->char('sumber_id', 36)->nullable()->after('pengguna_id');
            }
        });

        try {
            if (! Schema::hasIndex('tulis_ulang_ai_batch', 'tulis_ulang_ai_batch_sumber_id_index')) {
                Schema::table('tulis_ulang_ai_batch', function (Blueprint $table) {
                    $table->index('sumber_id', 'tulis_ulang_ai_batch_sumber_id_index');
                });
            }
        } catch (\Throwable) {
            // Index opsional.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tulis_ulang_ai_batch')) {
            return;
        }

        try {
            if (Schema::hasIndex('tulis_ulang_ai_batch', 'tulis_ulang_ai_batch_sumber_id_index')) {
                Schema::table('tulis_ulang_ai_batch', function (Blueprint $table) {
                    $table->dropIndex('tulis_ulang_ai_batch_sumber_id_index');
                });
            }
        } catch (\Throwable) {
            // Abaikan.
        }

        if (Schema::hasColumn('tulis_ulang_ai_batch', 'sumber_id')) {
            Schema::table('tulis_ulang_ai_batch', function (Blueprint $table) {
                $table->dropColumn('sumber_id');
            });
        }
    }
};