<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('portal_laporan_kategori')) {
            Schema::create('portal_laporan_kategori', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('nama_kategori', 100);
                $table->string('slug', 100)->unique();
                $table->string('ikon', 50)->default('tag');
                $table->string('kode_warna_hex', 10)->default('#0049B8');
                $table->text('deskripsi')->nullable();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('aktif')->default(true);
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (DB::table('portal_laporan_kategori')->count() === 0) {
            $bawaan = [
                ['nama_kategori' => 'Lalu Lintas & Kecelakaan', 'slug' => 'lalu-lintas', 'ikon' => 'car-front', 'kode_warna_hex' => '#0284C7'],
                ['nama_kategori' => 'Bencana & Cuaca', 'slug' => 'bencana', 'ikon' => 'cloud-lightning', 'kode_warna_hex' => '#D97706'],
                ['nama_kategori' => 'Fasilitas Publik', 'slug' => 'fasilitas', 'ikon' => 'building-2', 'kode_warna_hex' => '#0049B8'],
                ['nama_kategori' => 'Lingkungan & Sampah', 'slug' => 'lingkungan', 'ikon' => 'leaf', 'kode_warna_hex' => '#10B981'],
                ['nama_kategori' => 'Kriminalitas', 'slug' => 'kriminal', 'ikon' => 'shield-alert', 'kode_warna_hex' => '#DC2626'],
                ['nama_kategori' => 'Kegiatan Warga', 'slug' => 'kegiatan', 'ikon' => 'users', 'kode_warna_hex' => '#8B5CF6'],
                ['nama_kategori' => 'Lainnya', 'slug' => 'lainnya', 'ikon' => 'more-horizontal', 'kode_warna_hex' => '#475569'],
            ];

            $now = now();
            $rows = [];
            foreach ($bawaan as $index => $item) {
                $rows[] = $item + [
                    'id' => (string) Str::uuid(),
                    'deskripsi' => null,
                    'urutan' => $index + 1,
                    'aktif' => true,
                    'dibuat_pada' => $now,
                    'diperbarui_pada' => $now,
                ];
            }

            DB::table('portal_laporan_kategori')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_laporan_kategori');
    }
};
