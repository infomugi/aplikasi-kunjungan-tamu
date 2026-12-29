<?php

namespace App\Console\Commands;

use App\Models\Core\Pengguna;
use App\Models\Core\Peran;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\Ruang;
use App\Models\Kunjungan\UnitKerja;
use App\Services\Kunjungan\DisposisiService;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\PermohonanService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Data contoh untuk mencoba alur di komputer lokal. Kontaknya tanpa nomor telepon
 * dan memakai domain .test, jadi tidak ada pesan yang sampai ke orang sungguhan.
 */
class KunjunganContoh extends Command
{
    protected $signature = 'kunjungan:contoh';

    protected $description = 'Buat unit, akun, ruang, dan kunjungan contoh (hanya di lokal)';

    public function handle(PermohonanService $permohonan, DisposisiService $disposisi, KalenderKerja $kalender): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('Perintah ini hanya untuk lingkungan lokal.');

            return self::FAILURE;
        }

        $setda = UnitKerja::where('jenis', UnitKerja::SETDA)->firstOrFail();
        $unit = fn (string $nama, string $jenis, UnitKerja $induk) => UnitKerja::firstOrCreate(['nama' => $nama], ['jenis' => $jenis, 'induk_id' => $induk->id, 'aktif' => true]);
        $asisten = $unit('Asisten Pemerintahan (contoh)', 'asisten', $setda);
        $bagian = $unit('Bagian Tata Pemerintahan (contoh)', 'bagian', $asisten);
        $kominfo = $unit('Dinas Kominfo (contoh)', 'opd', $setda);
        $unit('Dinas Pendidikan (contoh)', 'opd', $setda);
        Ruang::firstOrCreate(['nama' => 'Ruang Rapat 1 (contoh)'], ['lokasi' => 'Gedung Setda lantai 2', 'kapasitas' => 20, 'aktif' => true]);

        $sandi = Str::password(12, symbols: false);
        $akun = [];

        foreach ([
            'resepsionis' => [$setda, Penugasan::RESEPSIONIS, 'Resepsionis'],
            'verifikator' => [$setda, Penugasan::VERIFIKATOR, 'Verifikator'],
            'sekda' => [$setda, Penugasan::PIMPINAN, 'Sekretaris Daerah'],
            'asisten' => [$asisten, Penugasan::PIMPINAN, 'Asisten Pemerintahan'],
            'staf' => [$setda, Penugasan::STAF_PIMPINAN, 'Staf Sekretaris Daerah'],
            'admin.kominfo' => [$kominfo, Penugasan::ADMIN_OPD, 'Sekretaris Dinas'],
            'pic.kominfo' => [$kominfo, Penugasan::PIC_OPD, 'Pranata Komputer'],
        ] as $nama => [$tempat, $peran, $jabatan]) {
            $akun[$nama] = Pengguna::updateOrCreate(['email' => $nama.'@contoh.test'], [
                'nama_lengkap' => $jabatan.' (contoh)', 'kata_sandi' => $sandi, 'status_aktif' => true,
                'peran_id' => Peran::where('slug', 'pegawai')->firstOrFail()->id,
            ]);
            Penugasan::firstOrCreate(
                ['pengguna_id' => $akun[$nama]->id, 'unit_kerja_id' => $tempat->id, 'peran' => $peran],
                ['jabatan' => $jabatan, 'mulai' => now(KalenderKerja::ZONA)->toDateString()],
            );
        }

        if (! Kunjungan::whereHas('instansi', fn ($q) => $q->where('nama', 'like', '%(contoh)'))->exists()) {
            $mulai = $kalender->tambah(now(), $kalender->batas('pengajuan') + 2)->setTime(9, 0);
            $buat = fn (string $instansi, string $jenis, string $topik) => $permohonan->ajukan([
                'instansi' => ['nama' => $instansi.' (contoh)', 'jenis' => $jenis],
                'kontak' => ['nama' => 'Tamu Contoh', 'telepon' => null, 'email' => 'tamu@contoh.test'],
                'topik' => $topik, 'tujuan' => 'Permohonan contoh untuk mencoba alur.', 'jumlah' => 8,
            ], [[$mulai, $mulai->addHours(2)]], $this->surat());

            $buat('Universitas Uji Coba', 'pendidikan', 'Kerja sama magang');
            $kedua = $buat('DPRD Kota Uji Coba', 'legislatif', 'Studi tiru layanan digital');
            $permohonan->verifikasi($kedua, $kedua->versi, $akun['verifikator'], 'setuju', null, $bagian->id);
            $ketiga = $buat('Diskominfo Uji Coba', 'pemerintah', 'Pengelolaan pusat data');
            $permohonan->verifikasi($ketiga, $ketiga->versi, $akun['verifikator'], 'setuju', null, null);
            $disposisi->kirim($ketiga->refresh(), $ketiga->versi, $akun['sekda'], [
                'koordinator' => $kominfo->id, 'pendukung' => [], 'instruksi' => 'Dampingi tamu dan siapkan paparan.', 'sifat' => 'biasa', 'batas_waktu' => null,
            ]);
        }

        $this->table(['Email', 'Peran'], collect($akun)->map(fn ($p, $nama) => [$p->email, $p->nama_lengkap])->values()->all());
        $this->info("Kata sandi semua akun contoh: {$sandi}");
        $this->line('Jalankan perintah ini lagi untuk membuat kata sandi baru.');

        return self::SUCCESS;
    }

    private function surat(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'surat');
        file_put_contents($path, "%PDF-1.4\n1 0 obj\n<</Type/Catalog/Pages 2 0 R>>\nendobj\n2 0 obj\n<</Type/Pages/Kids[3 0 R]/Count 1>>\nendobj\n3 0 obj\n<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]>>\nendobj\ntrailer\n<</Root 1 0 R>>\n%%EOF");
        register_shutdown_function(fn () => @unlink($path));

        return new UploadedFile($path, 'surat-contoh.pdf', 'application/pdf', null, true);
    }
}
