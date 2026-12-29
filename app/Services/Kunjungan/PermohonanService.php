<?php

namespace App\Services\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Models\Core\Pengguna;
use App\Models\Kunjungan\InstansiAsal;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Support\Kunjungan\AksesKunjungan;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Permohonan tamu sampai terverifikasi (F-01 sampai F-06). */
class PermohonanService
{
    public const VERSI_PERSETUJUAN = '2026-12';

    public function __construct(
        private KunjunganStateMachine $alur,
        private AuditKunjungan $audit,
        private BerkasKunjunganService $berkas,
        private KalenderKerja $kalender,
        private NotifikasiKunjungan $notifikasi,
        private PelaksanaKunjungan $pelaksana,
    ) {}

    /**
     * @param  array{instansi: array, kontak: array, topik: string, tujuan: string, jumlah: int}  $data
     * @param  array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>  $usulan
     */
    public function ajukan(array $data, array $usulan, UploadedFile $surat): Kunjungan
    {
        $this->periksaUsulan($usulan);

        return DB::transaction(function () use ($data, $usulan, $surat): Kunjungan {
            $kunjungan = $this->buat($data, Kunjungan::TERJADWAL, 'DIAJUKAN');
            $this->simpanUsulan($kunjungan, $usulan);
            $this->berkas->simpan($kunjungan, $surat, 'surat');
            $this->alur->catat($kunjungan, null, null);
            $this->beriTahu($kunjungan);

            return $kunjungan;
        });
    }

    /** Tamu tanpa janji: langsung masuk antrean pimpinan. */
    public function daftarLangsung(Pengguna $petugas, array $data, ?UploadedFile $surat): Kunjungan
    {
        abort_unless(AksesKunjungan::punyaPeran($petugas, Penugasan::RESEPSIONIS), 404);

        return DB::transaction(function () use ($petugas, $data, $surat): Kunjungan {
            $kunjungan = $this->buat($data, Kunjungan::LANGSUNG, 'TERVERIFIKASI');

            if ($surat) {
                $this->berkas->simpan($kunjungan, $surat, 'surat');
            }

            $this->alur->catat($kunjungan, null, $petugas);
            $this->beriTahu($kunjungan);

            return $kunjungan;
        });
    }

    /** Dipanggil setelah tamu membuka kunjungannya di halaman lacak. */
    public function perbaiki(Kunjungan $kunjungan, array $data, array $usulan, ?UploadedFile $surat): void
    {
        $this->periksaUsulan($usulan);

        $this->alur->kunci($kunjungan, null, function (Kunjungan $k) use ($data, $usulan, $surat): void {
            if ($k->status !== 'PERLU_PERBAIKAN') {
                throw new AlurKunjunganException('Permohonan hanya dapat diubah saat diminta untuk diperbaiki.');
            }

            $baru = ['topik' => $data['topik'], 'tujuan' => $data['tujuan'], 'jumlah_rencana' => $data['jumlah']];
            $this->audit->catat('perbaiki_permohonan', $k, $k->only(array_keys($baru)), $baru);
            $k->usulanJadwal()->where('pengusul', 'tamu')->delete();
            $this->simpanUsulan($k, $usulan);

            if ($surat) {
                $this->berkas->simpan($k, $surat, 'surat');
            }

            $this->alur->pindah($k, 'DIAJUKAN', ubah: $baru);
            $this->beriTahu($k);
        });
    }

    public function batalkan(Kunjungan $kunjungan, string $alasan): void
    {
        $this->alur->kunci($kunjungan, null, function (Kunjungan $k) use ($alasan): void {
            $this->alur->pindah($k, 'DIBATALKAN', alasan: $alasan);
            $k->jadwal()->where('aktif', true)->update(['aktif' => false]);
        });
    }

    /** @param 'setuju'|'perbaiki'|'usul_tolak' $keputusan */
    public function verifikasi(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, string $keputusan, ?string $alasan, ?string $bidangId): void
    {
        Gate::forUser($pelaku)->authorize('verifikasi', $kunjungan);

        if ($keputusan !== 'setuju' && blank($alasan)) {
            throw new AlurKunjunganException('Alasan wajib diisi.');
        }

        $this->alur->kunci($kunjungan, $versi, function (Kunjungan $k) use ($pelaku, $keputusan, $alasan, $bidangId): void {
            if ($k->status !== 'DIAJUKAN') {
                throw new AlurKunjunganException('Permohonan ini tidak sedang menunggu verifikasi.');
            }

            if ($keputusan === 'perbaiki') {
                $this->alur->pindah($k, 'PERLU_PERBAIKAN', $pelaku, $alasan);

                return;
            }

            $this->alur->pindah($k, 'TERVERIFIKASI', $pelaku, null, [
                'unit_bidang_id' => $bidangId ?: null,
                'usulan_keputusan' => $keputusan === 'usul_tolak' ? 'tolak' : 'terima',
                'usulan_alasan' => $keputusan === 'usul_tolak' ? $alasan : null,
            ]);
            $this->beriTahu($k);
        });
    }

    /**
     * Permohonan aktif lain dari instansi dan tanggal yang sama (F-06).
     *
     * @return Collection<int, Kunjungan>
     */
    public function ganda(Kunjungan $kunjungan): Collection
    {
        if ($kunjungan->instansi_id === null || $kunjungan->usulanJadwal->isEmpty()) {
            return collect();
        }

        return Kunjungan::whereKeyNot($kunjungan->getKey())
            ->where('instansi_id', $kunjungan->instansi_id)
            ->whereNotIn('status', Kunjungan::STATUS_AKHIR)
            ->whereHas('usulanJadwal', fn ($q) => $q->where(function ($w) use ($kunjungan): void {
                foreach ($kunjungan->usulanJadwal as $usulan) {
                    $hari = CarbonImmutable::instance($usulan->mulai)->setTimezone(KalenderKerja::ZONA)->startOfDay();
                    $w->orWhere(fn ($x) => $x->where('mulai', '>=', $hari->utc())->where('mulai', '<', $hari->addDay()->utc()));
                }
            }))->get(['id', 'nomor', 'topik', 'status']);
    }

    private function buat(array $data, string $jenis, string $status): Kunjungan
    {
        $kunjungan = Kunjungan::create([
            'nomor' => $this->nomorBaru(),
            'jenis' => $jenis,
            'instansi_id' => $this->instansi($data['instansi'])->getKey(),
            'topik' => $data['topik'],
            'tujuan' => $data['tujuan'],
            'jumlah_rencana' => $data['jumlah'],
            'status' => $status,
            'versi' => 1,
            'status_sejak' => now(),
            'disetujui_pada' => now(),
            'versi_persetujuan' => self::VERSI_PERSETUJUAN,
        ]);
        $kunjungan->kontak()->create($data['kontak']);
        $this->audit->catat('buat_kunjungan', $kunjungan, null, $kunjungan->only(['nomor', 'jenis', 'status', 'topik', 'jumlah_rencana']));

        return $kunjungan;
    }

    private function nomorBaru(): string
    {
        $tahun = now(KalenderKerja::ZONA)->year;
        // Satu perintah, supaya permohonan yang masuk bersamaan mengantre dan tidak saling mengunci.
        DB::table('kunjungan_penomoran')->upsert(
            [['tahun' => $tahun, 'terakhir' => 1]], ['tahun'], ['terakhir' => DB::raw('kunjungan_penomoran.terakhir + 1')],
        );
        $terakhir = (int) DB::table('kunjungan_penomoran')->where('tahun', $tahun)->value('terakhir');

        return sprintf('KJ-%d-%06d', $tahun, $terakhir);
    }

    /** Nama yang sama di wilayah berbeda adalah instansi berbeda. Tanpa wilayah, cukup cocokkan nama. */
    private function instansi(array $data): InstansiAsal
    {
        $nama = Str::squish($data['nama']);

        return InstansiAsal::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->when($data['provinsi'] ?? null, fn ($q, $provinsi) => $q->where('provinsi', $provinsi)->where('kabupaten_kota', $data['kabupaten_kota'] ?? null))
            ->first()
            ?? InstansiAsal::create([...$data, 'nama' => $nama]);
    }

    /**
     * @param  array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>  $usulan
     */
    private function periksaUsulan(array $usulan): void
    {
        $batas = $this->kalender->batas('pengajuan');
        $paling = $this->kalender->tambah(now(), $batas)->startOfDay();

        if ($usulan === [] || count($usulan) > 2) {
            throw new AlurKunjunganException('Isi satu atau dua pilihan jadwal.');
        }

        foreach ($usulan as [$mulai, $selesai]) {
            if ($selesai <= $mulai || ! $mulai->setTimezone(KalenderKerja::ZONA)->isSameDay($selesai->setTimezone(KalenderKerja::ZONA))) {
                throw new AlurKunjunganException('Jam selesai harus setelah jam mulai pada hari yang sama.');
            }

            if ($mulai < $paling || ! $this->kalender->hariKerja($mulai)) {
                throw new AlurKunjunganException("Pilih hari kerja paling cepat {$paling->locale('id')->isoFormat('D MMMM Y')} (minimal {$batas} hari kerja sebelumnya).");
            }
        }
    }

    private function simpanUsulan(Kunjungan $kunjungan, array $usulan): void
    {
        foreach (array_values($usulan) as $i => [$mulai, $selesai]) {
            $kunjungan->usulanJadwal()->create(['mulai' => $mulai->utc(), 'selesai' => $selesai->utc(), 'urutan' => $i + 1, 'pengusul' => 'tamu']);
        }

        $kunjungan->unsetRelation('usulanJadwal');
    }

    private function beriTahu(Kunjungan $kunjungan): void
    {
        $this->notifikasi->pegawai($kunjungan, $this->pelaksana->untuk($kunjungan), 'tugas', "v{$kunjungan->versi}");
    }
}
