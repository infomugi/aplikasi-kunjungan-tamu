<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media_berita') || Schema::hasColumn('media_berita', 'tag_entitas')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            $table->json('tag_entitas')->nullable()->after('tag');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('media_berita') || !Schema::hasColumn('media_berita', 'tag_entitas')) {
            return;
        }

        Schema::table('media_berita', function (Blueprint $table) {
            $table->dropColumn('tag_entitas');
        });
    }
};