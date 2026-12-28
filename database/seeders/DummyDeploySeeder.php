<?php

namespace Database\Seeders;

use App\Models\Content\Berita;
use App\Models\Core\Pengguna;
use Illuminate\Database\Seeder;
use Throwable;

/**
 * Satu perintah pengisi data dummy untuk deployment Docker.
 *
 * Dipanggil docker/entrypoint.sh (RUN_SEEDERS=true), atau manual:
 *   php artisan db:seed --force --class='Database\Seeders\DummyDeploySeeder'
 *
 * Isinya komposisi DatabaseSeeder (peran, akun admin, pengaturan situs, contoh
 * berita/unduhan/galeri, IklanSeeder, Menu::sinkronkanDefault) + PortalSeeder
 * (berita & video dummy dari database/seeders/data, penulis, wilayah administratif).
 *
 * PENJAGA: kalau database sudah berisi pengguna atau berita, seluruh seeder DILEWATI.
 * DatabaseSeeder dan PortalSeeder memakai updateOrCreate yang dicocokkan dari email
 * atau slug, jadi pada database yang sudah terpakai keduanya akan menimpa ulang kata
 * sandi admin@starterkit.test menjadi "password", mengembalikan identitas situs ke
 * nilai contoh, dan menimpa baris yang slug/nama penulisnya sama. Paksa dengan
 * SEED_DUMMY_PAKSA=true hanya bila menimpa ulang memang tujuannya.
 *
 * PenggunaInstansiDummySeeder sengaja TIDAK ikut dipanggil: seeder itu membuat akun
 * Super Admin dengan kata sandi seragam dan dokumentasinya melarang dipakai di
 * production.
 */
class DummyDeploySeeder extends Seeder
{
    public function run(): void
    {
        $paksa = filter_var(getenv('SEED_DUMMY_PAKSA') ?: '', FILTER_VALIDATE_BOOLEAN);

        if (! $paksa && $this->sudahTerisi()) {
            $this->command?->warn(
                'Data dummy dilewati: database sudah berisi pengguna/berita. '
                .'Set SEED_DUMMY_PAKSA=true bila memang mau menimpa ulang.'
            );

            return;
        }

        $this->command?->info('Mengisi data dummy (DatabaseSeeder + PortalSeeder)...');
        $this->call(DatabaseSeeder::class);
        $this->call(PortalSeeder::class);

        $this->command?->info(sprintf(
            'Data dummy selesai: %d pengguna, %d berita.',
            Pengguna::query()->count(),
            Berita::query()->count()
        ));
        $this->command?->warn(
            'Ganti kata sandi admin@starterkit.test (dan akun penulis "password") '
            .'sebelum situs dibuka untuk umum, serta sesuaikan nama/tagline situs — '
            .'PortalSeeder mengisinya dengan identitas contoh.'
        );
    }

    /**
     * Database dianggap sudah terisi kalau ada akun atau berita. Saat tabelnya
     * belum dibuat (migrate gagal), pertanyaan ini tidak bisa dijawab — anggap
     * kosong supaya seeder berjalan dan pesan aslinya ("table ... doesn't exist")
     * tetap muncul, bukan pesan penjaga yang menyesatkan.
     */
    private function sudahTerisi(): bool
    {
        try {
            return Pengguna::query()->count() > 0 || Berita::query()->count() > 0;
        } catch (Throwable) {
            return false;
        }
    }
}
