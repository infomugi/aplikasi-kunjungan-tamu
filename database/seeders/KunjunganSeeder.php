<?php

namespace Database\Seeders;

use App\Models\Core\Peran;
use App\Models\Kunjungan\UnitKerja;
use Illuminate\Database\Seeder;

class KunjunganSeeder extends Seeder
{
    public function run(): void
    {
        // sys_pengguna.peran_id wajib diisi; pegawai tanpa tugas CMS memakai peran ini.
        Peran::firstOrCreate(['slug' => 'pegawai'], [
            'nama_peran' => 'Pegawai',
            'deskripsi' => 'Tanpa akses CMS. Hak modul kunjungan diatur lewat penugasan.',
            'hak_akses' => [],
        ]);

        UnitKerja::firstOrCreate(['jenis' => UnitKerja::SETDA], [
            'nama' => 'Sekretariat Daerah', 'singkatan' => 'Setda', 'aktif' => true,
        ]);
    }
}
