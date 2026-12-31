<?php

namespace Database\Seeders;

use App\Models\Core\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Isi awal untuk deployment baru: peran, unit kerja puncak, menu, dan satu akun admin
 * dengan kata sandi dari environment (bukan "password" seperti data dummy).
 *
 * Dipanggil docker/entrypoint.sh bila ADMIN_PASSWORD diisi. Dilewati begitu database
 * sudah punya pengguna, jadi deploy ulang tidak mengubah kata sandi yang sudah diganti.
 */
class AwalDeploySeeder extends Seeder
{
    public function run(): void
    {
        if (Pengguna::query()->exists()) {
            $this->command?->info('Isi awal dilewati: database sudah punya pengguna.');

            return;
        }

        $email = trim((string) getenv('ADMIN_EMAIL'));
        $sandi = (string) getenv('ADMIN_PASSWORD');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('ADMIN_EMAIL belum diisi atau bukan alamat email yang sah.');
        }

        if (mb_strlen($sandi) < 12) {
            throw new RuntimeException('ADMIN_PASSWORD minimal 12 karakter.');
        }

        // Satu transaksi: akun contoh dengan sandi bawaan tidak pernah tersimpan sendirian.
        DB::transaction(function () use ($email, $sandi): void {
            $this->call(DatabaseSeeder::class);

            Pengguna::where('email', 'admin@starterkit.test')->firstOrFail()->forceFill([
                'email' => $email,
                'kata_sandi' => bcrypt($sandi),
                'nomor_telepon' => null,
            ])->save();
        });

        $this->command?->info("Akun admin dibuat: {$email}");
    }
}
