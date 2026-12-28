<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portal_wa_broadcast_target')) {
            Schema::create('portal_wa_broadcast_target', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('nama', 100);
                $table->string('tipe', 10)->default('nomor')->index();
                $table->string('tujuan', 191);
                $table->text('keterangan')->nullable();
                $table->boolean('aktif')->default(true)->index();
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
                $table->unique(['tipe', 'tujuan'], 'wa_broadcast_target_tipe_tujuan_unique');
            });
        }

        if (! Schema::hasTable('portal_wa_broadcast')) {
            Schema::create('portal_wa_broadcast', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('berita_id')->nullable()->index();
                $table->string('judul', 255);
                $table->string('sumber', 10)->default('manual')->index();
                $table->longText('pesan');
                $table->unsignedInteger('total_target')->default(0);
                $table->unsignedInteger('total_berhasil')->default(0);
                $table->unsignedInteger('total_gagal')->default(0);
                $table->string('status', 20)->default('menunggu')->index();
                $table->uuid('dibuat_oleh')->nullable();
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('portal_wa_broadcast_penerima')) {
            Schema::create('portal_wa_broadcast_penerima', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('broadcast_id')->index();
                $table->uuid('target_id')->nullable()->index();
                $table->string('nama', 100)->nullable();
                $table->string('tujuan', 191);
                $table->string('tipe', 10)->default('nomor');
                $table->string('status', 20)->default('menunggu')->index();
                $table->text('pesan_error')->nullable();
                $table->timestamp('terkirim_pada')->nullable();
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_wa_broadcast_penerima');
        Schema::dropIfExists('portal_wa_broadcast');
        Schema::dropIfExists('portal_wa_broadcast_target');
    }
};