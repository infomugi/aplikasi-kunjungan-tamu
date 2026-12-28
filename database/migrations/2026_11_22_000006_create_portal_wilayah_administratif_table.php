<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('portal_wilayah_administratif')) {
            Schema::create('portal_wilayah_administratif', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('kode', 15)->unique();
                $table->string('nama', 100);
                $table->enum('tingkat', ['provinsi', 'kabupaten', 'kecamatan', 'desa']);
                $table->string('parent_kode', 15)->nullable()->index();
                $table->unsignedInteger('urutan')->default(0);
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (Schema::hasTable('portal_laporan_warga')) {
            foreach (['provinsi', 'kabupaten', 'kecamatan', 'desa'] as $kolom) {
                if (!Schema::hasColumn('portal_laporan_warga', $kolom)) {
                    Schema::table('portal_laporan_warga', function (Blueprint $table) use ($kolom) {
                        $table->string($kolom, 100)->nullable()->after('wilayah');
                    });
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('portal_laporan_warga')) {
            foreach (['provinsi', 'kabupaten', 'kecamatan', 'desa'] as $kolom) {
                if (Schema::hasColumn('portal_laporan_warga', $kolom)) {
                    Schema::table('portal_laporan_warga', function (Blueprint $table) use ($kolom) {
                        $table->dropColumn($kolom);
                    });
                }
            }
        }

        Schema::dropIfExists('portal_wilayah_administratif');
    }
};
