<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('portal_video')) {
            return;
        }

        Schema::table('portal_video', function (Blueprint $table) {
            if (!Schema::hasColumn('portal_video', 'platform')) {
                // Nilai: youtube | tiktok. Baris hasil seed lama tetap null.
                $table->string('platform', 20)->nullable();
            }

            if (!Schema::hasColumn('portal_video', 'video_id')) {
                $table->string('video_id', 64)->nullable();
            }

            if (!Schema::hasColumn('portal_video', 'url')) {
                $table->string('url', 500)->nullable();
            }

            if (!Schema::hasColumn('portal_video', 'sumber_id')) {
                // Tanpa foreign key fisik: SQLite tidak mendukung ALTER TABLE ADD CONSTRAINT.
                // Perilaku nullOnDelete dijalankan di aplikasi saat sumber dihapus.
                $table->uuid('sumber_id')->nullable()->index();
            }

            if (!Schema::hasColumn('portal_video', 'dipublikasikan_pada')) {
                $table->timestamp('dipublikasikan_pada')->nullable();
            }

            if (!Schema::hasColumn('portal_video', 'jumlah_tayangan_angka')) {
                $table->unsignedBigInteger('jumlah_tayangan_angka')->nullable();
            }
        });

        // Video dari RSS YouTube tidak membawa durasi, jadi kolom harus nullable.
        $kolom = collect(Schema::getColumns('portal_video'))->keyBy('name');
        if (array_key_exists('durasi', $kolom->all()) && ($kolom['durasi']['nullable'] ?? false) === false) {
            Schema::table('portal_video', function (Blueprint $table) {
                $table->string('durasi', 10)->nullable()->change();
            });
        }

        $sudahUnik = collect(Schema::getIndexes('portal_video'))
            ->contains(fn (array $index) => ($index['name'] ?? '') === 'portal_video_platform_video_id_unique');

        if (!$sudahUnik) {
            Schema::table('portal_video', function (Blueprint $table) {
                $table->unique(['platform', 'video_id'], 'portal_video_platform_video_id_unique');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('portal_video')) {
            return;
        }

        $sudahUnik = collect(Schema::getIndexes('portal_video'))
            ->contains(fn (array $index) => ($index['name'] ?? '') === 'portal_video_platform_video_id_unique');

        Schema::table('portal_video', function (Blueprint $table) use ($sudahUnik) {
            if ($sudahUnik) {
                $table->dropUnique('portal_video_platform_video_id_unique');
            }

            foreach (['jumlah_tayangan_angka', 'dipublikasikan_pada', 'sumber_id', 'url', 'video_id', 'platform'] as $kolom) {
                if (Schema::hasColumn('portal_video', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });

        // Kolom durasi sengaja dibiarkan nullable agar data hasil sinkron tidak gagal.
    }
};