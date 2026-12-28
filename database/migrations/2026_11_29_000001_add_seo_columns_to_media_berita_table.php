<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M-1 — Kolom metadata SEO per-artikel (PRD §4.5).
 *
 * WAJIB idempoten per kolom: basis data produksi dibuat dari import tanpa tabel
 * `migrations`, sehingga `docker/entrypoint.sh` menjalankan `migrate --force`
 * bare dan bisa encounter kolom yang sudah ada (B-18, R-3).
 */
return new class extends Migration
{
    private const TABEL = 'media_berita';

    /** @var array<string, string> kolom => pembuat closure Blueprint */
    private array $kolom = [];

    public function up(): void
    {
        if (! Schema::hasTable(self::TABEL)) {
            return;
        }

        foreach ($this->definisi() as $nama => $definisi) {
            if (Schema::hasColumn(self::TABEL, $nama)) {
                continue;
            }

            Schema::table(self::TABEL, function (Blueprint $table) use ($definisi) {
                $definisi($table);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::TABEL)) {
            return;
        }

        $hapus = array_values(array_filter(
            array_keys($this->definisi()),
            fn (string $nama): bool => Schema::hasColumn(self::TABEL, $nama)
        ));

        if ($hapus === []) {
            return;
        }

        Schema::table(self::TABEL, function (Blueprint $table) use ($hapus) {
            $table->dropColumn($hapus);
        });
    }

    /**
     * @return array<string, callable>
     */
    private function definisi(): array
    {
        return [
            'seo_title' => fn (Blueprint $table) => $table->string('seo_title', 191)->nullable(),
            'seo_description' => fn (Blueprint $table) => $table->string('seo_description', 320)->nullable(),
            'seo_image' => fn (Blueprint $table) => $table->string('seo_image', 255)->nullable(),
            'seo_robots' => fn (Blueprint $table) => $table->string('seo_robots', 60)->nullable(),
            'noindex' => fn (Blueprint $table) => $table->boolean('noindex')->default(false),
        ];
    }
};
