<?php

namespace App\Livewire\Concerns;

trait IsianTamu
{
    public const JENIS_INSTANSI = [
        'pemerintah' => 'Instansi pemerintah',
        'legislatif' => 'DPRD atau lembaga legislatif',
        'pendidikan' => 'Sekolah atau perguruan tinggi',
        'swasta' => 'Perusahaan',
        'organisasi' => 'Organisasi atau komunitas',
        'lainnya' => 'Lainnya',
    ];

    public string $instansi = '';
    public string $jenis_instansi = '';
    public string $kabupaten_kota = '';
    public string $provinsi = '';
    public string $nama = '';
    public string $jabatan = '';
    public string $telepon = '';
    public string $email = '';
    public bool $setuju = false;

    protected function aturanTamu(): array
    {
        return [
            'instansi' => 'required|string|min:3|max:200',
            'jenis_instansi' => 'required|in:'.implode(',', array_keys(self::JENIS_INSTANSI)),
            'kabupaten_kota' => 'nullable|string|max:100',
            'provinsi' => 'nullable|string|max:100',
            'nama' => 'required|string|min:3|max:150',
            'jabatan' => 'nullable|string|max:150',
            'telepon' => ['required', 'regex:/^(\+?62|0)8[0-9\s-]{7,14}$/'],
            'email' => 'nullable|email|max:150',
            'setuju' => 'accepted',
        ];
    }

    protected function dataTamu(): array
    {
        return [
            'instansi' => ['nama' => $this->instansi, 'jenis' => $this->jenis_instansi, 'kabupaten_kota' => trim($this->kabupaten_kota) ?: null, 'provinsi' => trim($this->provinsi) ?: null],
            'kontak' => ['nama' => trim($this->nama), 'jabatan' => trim($this->jabatan) ?: null, 'telepon' => trim($this->telepon), 'email' => mb_strtolower(trim($this->email)) ?: null],
        ];
    }
}
