<?php

namespace App\Livewire\Concerns;

use App\Support\Kunjungan\AturanIsian;
use App\Support\Kunjungan\WilayahIndonesia;
use Illuminate\Validation\Rule;

trait IsianTamu
{
    /** Kelompok => [kode => label]. Kode tersimpan di ref_instansi_asal.jenis, jadi jangan diubah. */
    public const JENIS_INSTANSI = [
        'Pemerintahan' => [
            'kementerian' => 'Kementerian atau lembaga pusat',
            'pemprov' => 'Pemerintah provinsi',
            'pemkab' => 'Pemerintah kabupaten/kota',
            'kecamatan' => 'Kecamatan',
            'desa' => 'Desa atau kelurahan',
            'vertikal' => 'Instansi vertikal di daerah',
            'legislatif' => 'DPRD atau lembaga legislatif',
            'peradilan' => 'Pengadilan atau kejaksaan',
            'tni_polri' => 'TNI atau Polri',
            'pemerintah' => 'Instansi pemerintah lainnya',
        ],
        'Pendidikan dan kesehatan' => [
            'sekolah' => 'Sekolah',
            'perguruan_tinggi' => 'Perguruan tinggi',
            'pesantren' => 'Pesantren atau madrasah',
            'penelitian' => 'Lembaga penelitian',
            'pendidikan' => 'Lembaga pendidikan lainnya',
            'kesehatan' => 'Rumah sakit, puskesmas, atau klinik',
        ],
        'Usaha dan media' => [
            'bumn' => 'BUMN',
            'bumd' => 'BUMD',
            'swasta' => 'Perusahaan swasta',
            'perbankan' => 'Bank atau lembaga keuangan',
            'umkm' => 'UMKM atau koperasi',
            'media' => 'Media massa',
        ],
        'Masyarakat dan lainnya' => [
            'asosiasi' => 'Asosiasi profesi atau usaha',
            'yayasan' => 'Yayasan atau LSM',
            'keagamaan' => 'Organisasi keagamaan',
            'organisasi' => 'Organisasi atau komunitas',
            'internasional' => 'Kedutaan atau lembaga internasional',
            'lainnya' => 'Lainnya',
        ],
    ];

    public string $instansi = '';
    public string $jenis_instansi = '';
    public string $provinsi = '';
    public string $kabupaten_kota = '';
    public string $nama = '';
    public string $jabatan = '';
    public string $telepon = '';
    public string $email = '';
    public bool $setuju = false;

    /** Kabupaten/kota mengikuti provinsi, jadi pilihan lama dikosongkan. */
    public function updatedProvinsi(): void
    {
        $this->kabupaten_kota = '';
        $this->resetErrorBag(['provinsi', 'kabupaten_kota']);
    }

    public function updatedIsianTamu(string $nama): void
    {
        $this->periksaSatu($nama, $this->aturanTamu());
    }

    protected function aturanTamu(): array
    {
        return [
            'instansi' => ['required', 'string', 'min:3', 'max:200', AturanIsian::TEKS],
            'jenis_instansi' => ['required', Rule::in(array_keys(array_merge(...array_values(self::JENIS_INSTANSI))))],
            'provinsi' => ['nullable', Rule::in(WilayahIndonesia::provinsi())],
            'kabupaten_kota' => ['nullable', Rule::in(WilayahIndonesia::kabupatenKota($this->provinsi))],
            'nama' => ['required', 'string', 'min:3', 'max:150', AturanIsian::NAMA],
            'jabatan' => ['nullable', 'string', 'min:2', 'max:150', AturanIsian::TEKS],
            'telepon' => ['required', AturanIsian::WHATSAPP],
            'email' => 'nullable|email:rfc,filter|max:150',
            'setuju' => 'accepted',
        ];
    }

    protected function dataTamu(): array
    {
        return [
            'instansi' => ['nama' => $this->instansi, 'jenis' => $this->jenis_instansi, 'kabupaten_kota' => $this->kabupaten_kota ?: null, 'provinsi' => $this->provinsi ?: null],
            'kontak' => ['nama' => trim($this->nama), 'jabatan' => trim($this->jabatan) ?: null, 'telepon' => AturanIsian::digit($this->telepon), 'email' => mb_strtolower(trim($this->email)) ?: null],
        ];
    }
}
