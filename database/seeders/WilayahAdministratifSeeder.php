<?php

namespace Database\Seeders;

use App\Models\Content\WilayahAdministratif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class WilayahAdministratifSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/wilayah-jawa-barat.json');
        if (!file_exists($path)) {
            return;
        }

        $data = json_decode(file_get_contents($path), true) ?? [];

        $rows = [];
        $now = now();

        $push = function (array $item, string $tingkat, ?string $parent, int $urutan) use (&$rows, $now) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'kode' => $item['kode'],
                'nama' => $item['nama'],
                'tingkat' => $tingkat,
                'parent_kode' => $parent,
                'urutan' => $urutan,
                'dibuat_pada' => $now,
                'diperbarui_pada' => $now,
            ];
        };

        if (!empty($data['provinsi'])) {
            $push($data['provinsi'], 'provinsi', null, 0);
        }

        foreach ($data['kabupaten'] ?? [] as $i => $item) {
            $push($item, 'kabupaten', $data['provinsi']['kode'] ?? null, $i);
        }

        foreach ($data['kecamatan'] ?? [] as $i => $item) {
            $push($item, 'kecamatan', $item['parent'] ?? null, $i);
        }

        foreach ($data['desa'] ?? [] as $i => $item) {
            $push($item, 'desa', $item['parent'] ?? null, $i);
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            WilayahAdministratif::upsert(
                $chunk,
                ['kode'],
                ['nama', 'tingkat', 'parent_kode', 'urutan', 'diperbarui_pada']
            );
        }
    }
}
