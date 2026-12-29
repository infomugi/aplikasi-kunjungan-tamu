<?php

namespace App\Services\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Models\Core\Pengguna;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Laporan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\TindakLanjut;
use App\Support\Kunjungan\AksesKunjungan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/** Laporan hasil dan tindak lanjut (F-14). */
class LaporanService
{
    public function __construct(
        private KunjunganStateMachine $alur,
        private AuditKunjungan $audit,
        private BerkasKunjunganService $berkas,
    ) {}

    /**
     * @param  array<int, array{uraian: string, unit_kerja_id: string, tenggat: string}>  $tindakLanjut
     * @param  array<int, UploadedFile>  $dokumentasi
     */
    public function simpan(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, string $ringkasan, ?string $peserta, array $tindakLanjut, array $dokumentasi): void
    {
        Gate::forUser($pelaku)->authorize('laporkan', $kunjungan);

        $this->alur->kunci($kunjungan, $versi, function (Kunjungan $k) use ($pelaku, $ringkasan, $peserta, $tindakLanjut, $dokumentasi): void {
            $this->alur->pindah($k, 'SELESAI', $pelaku);

            if (array_diff(array_column($tindakLanjut, 'unit_kerja_id'), self::unitTerlibat($k)->all()) !== []) {
                throw new AlurKunjunganException('Penanggung jawab tindak lanjut harus unit yang terlibat dalam disposisi.');
            }

            $laporan = Laporan::create([
                'kunjungan_id' => $k->getKey(), 'ringkasan' => $ringkasan, 'peserta' => $peserta ?: null, 'dibuat_oleh' => $pelaku->getKey(),
            ]);
            $laporan->tindakLanjut()->createMany($tindakLanjut);
            $this->audit->catat('simpan_laporan', $laporan, null, ['tindak_lanjut' => count($tindakLanjut)]);

            foreach ($dokumentasi as $file) {
                $this->berkas->simpan($k, $file, 'dokumentasi');
            }

            $this->tutupDisposisi($k);
        });
    }

    public function tuntaskan(TindakLanjut $item, Pengguna $pelaku): void
    {
        $kunjungan = $item->laporan->kunjungan;
        $adminUnit = AksesKunjungan::penugasan($pelaku)
            ->contains(fn (Penugasan $p) => $p->peran === Penugasan::ADMIN_OPD && $p->unit_kerja_id === $item->unit_kerja_id);

        if (! $adminUnit) {
            Gate::forUser($pelaku)->authorize('laporkan', $kunjungan);
        }

        $this->alur->kunci($kunjungan, null, function (Kunjungan $k) use ($item): void {
            $baris = TindakLanjut::lockForUpdate()->findOrFail($item->getKey());

            if ($baris->status !== TindakLanjut::TUNTAS) {
                $baris->update(['status' => TindakLanjut::TUNTAS]);
                $this->audit->catat('tuntaskan_tindak_lanjut', $baris, ['status' => TindakLanjut::TERBUKA], ['status' => TindakLanjut::TUNTAS]);
                $this->tutupDisposisi($k);
            }
        });
    }

    public static function unitTerlibat(Kunjungan $kunjungan): \Illuminate\Support\Collection
    {
        return DisposisiPenerima::whereIn('status', [DisposisiPenerima::DITERIMA, DisposisiPenerima::SELESAI])
            ->whereHas('disposisi', fn ($q) => $q->where('kunjungan_id', $kunjungan->getKey()))
            ->pluck('unit_kerja_id')->unique()->values();
    }

    /** Disposisi selesai setelah semua tindak lanjut tuntas. */
    private function tutupDisposisi(Kunjungan $k): void
    {
        if (TindakLanjut::where('status', TindakLanjut::TERBUKA)->whereHas('laporan', fn ($q) => $q->where('kunjungan_id', $k->getKey()))->exists()) {
            return;
        }

        DisposisiPenerima::where('status', DisposisiPenerima::DITERIMA)
            ->whereHas('disposisi', fn ($q) => $q->where('kunjungan_id', $k->getKey()))
            ->update(['status' => DisposisiPenerima::SELESAI]);
    }
}
