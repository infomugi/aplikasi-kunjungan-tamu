<?php

namespace Database\Seeders;

use App\Models\Core\Peran;
use App\Models\Core\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun dummy instansi mitra: PPATK, OJK, dan POLRI (Kapolresta Bandung).
 *
 * Dipakai untuk menguji dashboard admin, daftar pengguna, dan alur impersonate.
 * Pola mengikuti akun instansi yang sudah ada di sys_pengguna
 * (contoh: "Admin KORCAM Kab. Bandung" / admin.korcam@kormibdg.id).
 *
 * Idempoten: email menjadi kunci, dijalankan ulang tidak akan menduplikasi baris.
 * Akun yang pernah di-soft-delete akan dipulihkan lalu ditimpa ulang.
 *
 * PENTING: khusus database lokal. Jangan ditanam ke production — akun Super Admin
 * dengan kata sandi seragam adalah lubang akses. Lihat catatan di laporan eksekusi.
 */
class PenggunaInstansiDummySeeder extends Seeder
{
    /** Kata sandi seragam untuk seluruh akun dummy. */
    public const KATA_SANDI = 'password123';

    /**
     * @return array<int, array<string, string>>
     */
    private function daftarInstansi(): array
    {
        return [
            [
                'nama_lengkap' => 'Admin PPATK',
                'email' => 'admin.ppatk@kormibdg.id',
                'nomor_telepon' => '081234500001',
                'instansi' => 'PPATK (Pusat Pelaporan dan Analisis Transaksi Keuangan)',
            ],
            [
                'nama_lengkap' => 'Admin OJK',
                'email' => 'admin.ojk@kormibdg.id',
                'nomor_telepon' => '081234500002',
                'instansi' => 'OJK (Otoritas Jasa Keuangan)',
            ],
            [
                'nama_lengkap' => 'Kapolresta Bandung',
                'email' => 'kapolresta.bandung@kormibdg.id',
                'nomor_telepon' => '081234500003',
                'instansi' => 'POLRI (Kepolisian Resor Kota Bandung)',
            ],
        ];
    }

    public function run(): void
    {
        $peranSuperAdmin = Peran::query()->where('slug', 'super-admin')->firstOrFail();

        foreach ($this->daftarInstansi() as $data) {
            $sudahAda = Pengguna::query()->where('email', $data['email'])->exists();

            $pengguna = Pengguna::withTrashed()->firstOrNew(['email' => $data['email']]);

            // restore() wajib sebelum save(): update pada baris trashed terkena
            // soft-delete scope sehingga perubahannya hilang tanpa error.
            if ($pengguna->exists && $pengguna->trashed()) {
                $pengguna->restore();
            }

            $pengguna->peran_id = $peranSuperAdmin->id;
            $pengguna->nama_lengkap = $data['nama_lengkap'];
            $pengguna->kata_sandi = Hash::make(self::KATA_SANDI);
            $pengguna->nomor_telepon = $data['nomor_telepon'];
            $pengguna->status_aktif = true;
            $pengguna->disetujui_pada = now();
            $pengguna->save();

            $this->command?->info(
                ($sudahAda ? 'Diperbarui  ' : 'Dibuat     ')
                . str_pad($data['nama_lengkap'], 22, ' ', STR_PAD_RIGHT)
                . ' <' . $data['email'] . '> — ' . $data['instansi']
            );
        }
    }
}
