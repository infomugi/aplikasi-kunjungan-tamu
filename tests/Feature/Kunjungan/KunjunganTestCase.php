<?php

namespace Tests\Feature\Kunjungan;

use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\UnitKerja;
use App\Services\Kunjungan\DisposisiService;
use App\Services\Kunjungan\PermohonanService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class KunjunganTestCase extends TestCase
{
    protected function pengguna(string $peran = 'pegawai'): Pengguna
    {
        return Pengguna::create([
            'nama_lengkap' => 'Uji '.Str::random(5),
            'email' => Str::lower(Str::random(10)).'@uji.test',
            'kata_sandi' => 'rahasia-uji-1',
            'peran_id' => Peran::where('slug', $peran)->firstOrFail()->id,
            'status_aktif' => true,
        ]);
    }

    protected function setda(): UnitKerja
    {
        return UnitKerja::where('jenis', UnitKerja::SETDA)->firstOrFail();
    }

    protected function unit(string $nama, string $jenis = 'opd', ?UnitKerja $induk = null): UnitKerja
    {
        return UnitKerja::create(['nama' => $nama, 'jenis' => $jenis, 'induk_id' => ($induk ?? $this->setda())->id, 'aktif' => true]);
    }

    protected function tugaskan(Pengguna $pengguna, UnitKerja $unit, string $peran, array $ubah = []): Penugasan
    {
        return Penugasan::create([
            'pengguna_id' => $pengguna->id, 'unit_kerja_id' => $unit->id, 'jabatan' => 'Uji', 'peran' => $peran,
            'mulai' => today('Asia/Jakarta')->subDay()->toDateString(), ...$ubah,
        ]);
    }

    protected function kunjungan(array $ubah = []): Kunjungan
    {
        return Kunjungan::create([
            'nomor' => 'KJ-'.Str::upper(Str::random(8)), 'topik' => 'Studi tiru', 'tujuan' => 'Uji',
            'status' => 'DIDISPOSISI', 'jenis' => Kunjungan::TERJADWAL, ...$ubah,
        ]);
    }

    protected function disposisikan(Kunjungan $kunjungan, UnitKerja $unit, bool $terkirim = true, string $status = 'TERKIRIM')
    {
        $disposisi = $kunjungan->disposisi()->create([
            'pengirim_id' => $this->pengguna()->id, 'instruksi' => 'Isi rahasia', 'dikirim_pada' => $terkirim ? now() : null,
        ]);
        $disposisi->penerima()->create(['unit_kerja_id' => $unit->id, 'sebagai' => 'koordinator', 'status' => $status]);

        return $disposisi;
    }

    /** Permohonan lewat layanan (setelah OTP), dengan usulan jadwal WIB. */
    protected function permohonan(CarbonImmutable $mulai): Kunjungan
    {
        return app(PermohonanService::class)->ajukan([
            'instansi' => ['nama' => 'DPRD Kota Uji', 'jenis' => 'legislatif'],
            'kontak' => ['nama' => 'Budi', 'telepon' => '081277788899', 'email' => 'tamu@uji.test'],
            'topik' => 'Studi tiru', 'tujuan' => 'Belajar layanan digital', 'jumlah' => 5,
        ], [[$mulai, $mulai->addHours(2)]], $this->pdf());
    }

    protected function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
    }

    /** Dari DIAJUKAN sampai OPD menerima dan menunjuk PIC. */
    protected function siapDijadwalkan(Kunjungan $kunjungan, UnitKerja $unit, array $petugas): Kunjungan
    {
        $layanan = app(DisposisiService::class);
        app(PermohonanService::class)->verifikasi($kunjungan, $kunjungan->versi, $petugas['verifikator'], 'setuju', null, null);
        $this->disposisi($kunjungan->refresh(), $unit, $petugas['pimpinan']);
        $layanan->tanggapi($kunjungan->koordinator(), $petugas['admin_opd'], true);
        $layanan->tetapkanPic($kunjungan->refresh(), $kunjungan->versi, $petugas['admin_opd'], [$petugas['pic_opd']->id]);

        return $kunjungan->refresh();
    }

    protected function disposisi(Kunjungan $kunjungan, UnitKerja $unit, Pengguna $pimpinan): void
    {
        app(DisposisiService::class)->kirim($kunjungan, $kunjungan->versi, $pimpinan, [
            'koordinator' => $unit->id, 'pendukung' => [], 'instruksi' => 'Dampingi tamu', 'sifat' => 'biasa', 'batas_waktu' => null,
        ]);
        $kunjungan->refresh();
    }

    /** @return array<string, Pengguna> */
    protected function petugas(UnitKerja $unit): array
    {
        $hasil = [];

        foreach (['verifikator' => $this->setda(), 'pimpinan' => $this->setda(), 'resepsionis' => $this->setda(), 'admin_opd' => $unit, 'pic_opd' => $unit] as $peran => $tempat) {
            $this->tugaskan($hasil[$peran] = $this->pengguna(), $tempat, $peran);
        }

        return $hasil;
    }

    protected function siapkanLingkungan(): void
    {
        Storage::fake(config('kunjungan.disk'));
        config(['kunjungan.pemindai' => 'lewati']);
        // Senin, 28 Desember 2026.
        $this->travelTo(CarbonImmutable::parse('2026-12-28 09:00', 'Asia/Jakarta')->utc());
    }
}
