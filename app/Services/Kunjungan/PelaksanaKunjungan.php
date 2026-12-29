<?php

namespace App\Services\Kunjungan;

use App\Models\Core\Pengguna;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\UnitKerja;
use Illuminate\Support\Collection;

/** Siapa yang harus bertindak pada status sekarang; dipakai notifikasi dan pengingat. */
class PelaksanaKunjungan
{
    /** @return Collection<int, Pengguna> */
    public function untuk(Kunjungan $kunjungan): Collection
    {
        return match ($kunjungan->status) {
            'DIAJUKAN' => $this->bertugas(Penugasan::VERIFIKATOR),
            'TERVERIFIKASI' => $this->pimpinan($kunjungan),
            'DIDISPOSISI' => $this->tahapOpd($kunjungan),
            'MENUNGGU_LAPORAN' => $kunjungan->pic()->with('pengguna')->get()->pluck('pengguna')->filter()->values(),
            default => collect(),
        };
    }

    /**
     * @param  array<int, string>|null  $unit
     * @return Collection<int, Pengguna>
     */
    public function bertugas(string $peran, ?array $unit = null): Collection
    {
        return Penugasan::berlaku()->with('pengguna.peran')->where('peran', $peran)
            ->when($unit !== null, fn ($q) => $q->whereIn('unit_kerja_id', $unit))
            ->get()->pluck('pengguna')
            ->filter(fn (?Pengguna $p) => $p !== null && $p->status_aktif && ! $p->isSuperAdmin())
            ->unique('id')->values();
    }

    /** @return Collection<int, Pengguna> */
    private function pimpinan(Kunjungan $kunjungan): Collection
    {
        // Asisten bidang lebih dulu; tanpa bidang atau tanpa petugas, ke Sekretaris Daerah.
        $unit = $kunjungan->unitBidang;

        while ($unit !== null && $unit->jenis !== 'asisten') {
            $unit = $unit->induk;
        }

        $asisten = $unit ? $this->bertugas(Penugasan::PIMPINAN, [$unit->id]) : collect();

        return $asisten->isNotEmpty() ? $asisten
            : $this->bertugas(Penugasan::PIMPINAN, UnitKerja::where('jenis', UnitKerja::SETDA)->pluck('id')->all());
    }

    /** @return Collection<int, Pengguna> */
    private function tahapOpd(Kunjungan $kunjungan): Collection
    {
        $koordinator = $kunjungan->koordinator();

        if ($koordinator === null) {
            return collect();
        }

        // Sudah diterima dan sudah punya PIC: tinggal penetapan jadwal oleh verifikator.
        return $koordinator->status === DisposisiPenerima::DITERIMA && $kunjungan->pic()->exists()
            ? $this->bertugas(Penugasan::VERIFIKATOR)
            : $this->bertugas(Penugasan::ADMIN_OPD, [$koordinator->unit_kerja_id]);
    }
}
