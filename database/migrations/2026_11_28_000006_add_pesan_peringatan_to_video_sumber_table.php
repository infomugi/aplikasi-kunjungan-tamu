<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('video_sumber') || Schema::hasColumn('video_sumber', 'pesan_peringatan')) {
            return;
        }

        Schema::table('video_sumber', function (Blueprint $table) {
            $table->text('pesan_peringatan')->nullable()->after('pesan_error');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('video_sumber') || !Schema::hasColumn('video_sumber', 'pesan_peringatan')) {
            return;
        }

        Schema::table('video_sumber', function (Blueprint $table) {
            $table->dropColumn('pesan_peringatan');
        });
    }
};