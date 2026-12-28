<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Buat tabel media_kategori_galeri
        if (!Schema::hasTable('media_kategori_galeri')) {
            Schema::create('media_kategori_galeri', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('nama_kategori', 100);
                $table->string('slug', 100)->unique();
                $table->string('kode_warna_hex', 10)->default('#0049B8');
                $table->text('deskripsi')->nullable();
                $table->timestamp('dibuat_pada')->useCurrent();
                $table->timestamp('diperbarui_pada')->useCurrent()->useCurrentOnUpdate();
            });
        }

        // 2. Tambah kolom kategori_id pada media_galeri_album jika belum ada
        if (Schema::hasTable('media_galeri_album') && !Schema::hasColumn('media_galeri_album', 'kategori_id')) {
            Schema::table('media_galeri_album', function (Blueprint $table) {
                $table->foreignUuid('kategori_id')->nullable()->after('id')->constrained('media_kategori_galeri')->nullOnDelete();
            });
        }

        // 3. Tambah kolom deskripsi pada media_kategori_berita jika belum ada
        if (Schema::hasTable('media_kategori_berita') && !Schema::hasColumn('media_kategori_berita', 'deskripsi')) {
            Schema::table('media_kategori_berita', function (Blueprint $table) {
                $table->text('deskripsi')->nullable()->after('kode_warna_hex');
            });
        }

        // 4. Tambah kolom kode_warna_hex dan deskripsi pada media_kategori_unduhan jika belum ada
        if (Schema::hasTable('media_kategori_unduhan')) {
            Schema::table('media_kategori_unduhan', function (Blueprint $table) {
                if (!Schema::hasColumn('media_kategori_unduhan', 'kode_warna_hex')) {
                    $table->string('kode_warna_hex', 10)->default('#D97706')->after('slug');
                }
                if (!Schema::hasColumn('media_kategori_unduhan', 'deskripsi')) {
                    $table->text('deskripsi')->nullable()->after('kode_warna_hex');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('media_galeri_album') && Schema::hasColumn('media_galeri_album', 'kategori_id')) {
            Schema::table('media_galeri_album', function (Blueprint $table) {
                $table->dropForeign(['kategori_id']);
                $table->dropColumn('kategori_id');
            });
        }

        Schema::dropIfExists('media_kategori_galeri');

        if (Schema::hasTable('media_kategori_berita') && Schema::hasColumn('media_kategori_berita', 'deskripsi')) {
            Schema::table('media_kategori_berita', function (Blueprint $table) {
                $table->dropColumn('deskripsi');
            });
        }

        if (Schema::hasTable('media_kategori_unduhan')) {
            Schema::table('media_kategori_unduhan', function (Blueprint $table) {
                if (Schema::hasColumn('media_kategori_unduhan', 'deskripsi')) {
                    $table->dropColumn('deskripsi');
                }
                if (Schema::hasColumn('media_kategori_unduhan', 'kode_warna_hex')) {
                    $table->dropColumn('kode_warna_hex');
                }
            });
        }
    }
};
