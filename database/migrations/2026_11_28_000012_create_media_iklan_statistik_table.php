<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media_iklan_statistik')) {
            return;
        }

        // Rekap harian impresi & klik per iklan per slot.
        Schema::create('media_iklan_statistik', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('iklan_id');
            $table->uuid('slot_id')->nullable();
            $table->date('tanggal');
            $table->unsignedInteger('impresi')->default(0);
            $table->unsignedInteger('klik')->default(0);
            $table->timestamp('dibuat_pada')->useCurrent();
            $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('iklan_id')->references('id')->on('media_iklan')->cascadeOnDelete();
            $table->foreign('slot_id')->references('id')->on('media_iklan_slot')->cascadeOnDelete();
            $table->unique(['iklan_id', 'slot_id', 'tanggal'], 'media_iklan_statistik_unik_harian');
            $table->index('tanggal', 'media_iklan_statistik_tanggal_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_iklan_statistik');
    }
};
