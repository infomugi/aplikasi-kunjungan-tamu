<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom profil & persetujuan pengguna yang dipakai aplikasi tetapi belum
     * ada pada database produksi (skema Neon diimpor lebih awal dari kode).
     * Idempoten: aman dijalankan pada database yang kolomnya sudah lengkap.
     */
    public function up(): void
    {
        Schema::table('sys_pengguna', function (Blueprint $table) {
            if (! Schema::hasColumn('sys_pengguna', 'jenis_kelamin')) {
                $table->string('jenis_kelamin', 1)->nullable();
            }

            if (! Schema::hasColumn('sys_pengguna', 'tanggal_lahir')) {
                $table->date('tanggal_lahir')->nullable();
            }

            if (! Schema::hasColumn('sys_pengguna', 'pekerjaan')) {
                $table->string('pekerjaan', 100)->nullable();
            }

            if (! Schema::hasColumn('sys_pengguna', 'nik')) {
                $table->string('nik', 16)->nullable();
            }

            if (! Schema::hasColumn('sys_pengguna', 'kecamatan_id')) {
                $table->uuid('kecamatan_id')->nullable();
            }

            if (! Schema::hasColumn('sys_pengguna', 'desa_kelurahan_id')) {
                $table->uuid('desa_kelurahan_id')->nullable();
            }

            if (! Schema::hasColumn('sys_pengguna', 'duta_id')) {
                $table->uuid('duta_id')->nullable();
            }

            if (! Schema::hasColumn('sys_pengguna', 'disetujui_pada')) {
                $table->timestamp('disetujui_pada')->nullable();
            }

            if (! Schema::hasColumn('sys_pengguna', 'disetujui_oleh')) {
                $table->uuid('disetujui_oleh')->nullable();
            }
        });
    }

    public function down(): void
    {
        foreach ([
            'disetujui_oleh',
            'disetujui_pada',
            'duta_id',
            'desa_kelurahan_id',
            'kecamatan_id',
            'nik',
            'pekerjaan',
            'tanggal_lahir',
            'jenis_kelamin',
        ] as $column) {
            if (Schema::hasColumn('sys_pengguna', $column)) {
                Schema::table('sys_pengguna', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
