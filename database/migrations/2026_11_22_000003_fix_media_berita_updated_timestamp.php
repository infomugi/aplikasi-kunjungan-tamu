<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_berita', function (Blueprint $table) {
            $table->timestamp('diperbarui_pada')->useCurrent()->change();
        });
    }

    public function down(): void
    {
        Schema::table('media_berita', function (Blueprint $table) {
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate()->change();
        });
    }
};
