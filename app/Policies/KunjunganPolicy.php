<?php

namespace App\Policies;

use App\Models\Core\Pengguna;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\UnitKerja;
use App\Support\Kunjungan\AksesKunjungan;
use Illuminate\Auth\Access\Response;

/**
 * Siapa boleh melakukan apa. Urutan status dijaga KunjunganStateMachine.
 * Penolakan dijawab 404 supaya keberadaan data unit lain tidak terungkap.
 */
class KunjunganPolicy
{
    public function viewAny(Pengguna $pengguna): bool
    {
        return AksesKunjungan::penugasan($pengguna)->isNotEmpty();
    }

    public function view(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        return $this->jawab(AksesKunjungan::batasi(Kunjungan::query(), $pengguna)->whereKey($kunjungan->getKey())->exists());
    }

    /** Isi disposisi dan berkas surat: resepsionis tidak termasuk. */
    public function lihatIsi(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        return $this->jawab(AksesKunjungan::batasi(Kunjungan::query(), $pengguna, denganResepsionis: false)
            ->whereKey($kunjungan->getKey())->exists());
    }

    public function verifikasi(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        return $this->jawab(AksesKunjungan::punyaPeran($pengguna, Penugasan::VERIFIKATOR));
    }

    /** Mengirim, mengalihkan, dan menolak: Sekda, atau Asisten pada bidangnya. */
    public function putuskan(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        return $this->jawab($this->membawahi($pengguna, $kunjungan, Penugasan::PIMPINAN));
    }

    /** Menyiapkan konsep disposisi tanpa mengirimnya. */
    public function siapkanKonsep(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        return $this->jawab($this->membawahi($pengguna, $kunjungan, Penugasan::PIMPINAN, Penugasan::STAF_PIMPINAN));
    }

    /** Admin OPD pada unit koordinator yang sudah menerima disposisi. */
    public function kelolaPic(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        $koordinator = $kunjungan->koordinator();

        return $this->jawab($koordinator?->status === DisposisiPenerima::DITERIMA
            && $this->adminUnit($pengguna, $koordinator->unit_kerja_id));
    }

    public function tanggapi(Pengguna $pengguna, Kunjungan $kunjungan, DisposisiPenerima $penerima): Response
    {
        return $this->jawab($penerima->disposisi->kunjungan_id === $kunjungan->getKey()
            && $penerima->disposisi->dikirim_pada !== null
            && $this->adminUnit($pengguna, $penerima->unit_kerja_id));
    }

    public function jadwalkan(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        return $this->verifikasi($pengguna, $kunjungan);
    }

    public function layani(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        return $this->jawab(AksesKunjungan::punyaPeran($pengguna, Penugasan::RESEPSIONIS)
            && $this->view($pengguna, $kunjungan)->allowed());
    }

    public function laporkan(Pengguna $pengguna, Kunjungan $kunjungan): Response
    {
        $unit = AksesKunjungan::penugasan($pengguna)->where('peran', Penugasan::PIC_OPD)->pluck('unit_kerja_id');

        return $this->jawab($kunjungan->pic()->where('pengguna_id', $pengguna->getKey())->whereIn('unit_kerja_id', $unit)->exists());
    }

    private function adminUnit(Pengguna $pengguna, string $unitId): bool
    {
        return AksesKunjungan::penugasan($pengguna)
            ->contains(fn (Penugasan $p) => $p->peran === Penugasan::ADMIN_OPD && $p->unit_kerja_id === $unitId);
    }

    private function membawahi(Pengguna $pengguna, Kunjungan $kunjungan, string ...$peran): bool
    {
        $tugas = AksesKunjungan::penugasan($pengguna)->whereIn('peran', $peran);

        if ($tugas->contains(fn (Penugasan $p) => $p->unitKerja->jenis === UnitKerja::SETDA)) {
            return true;
        }

        $asisten = $tugas->filter(fn (Penugasan $p) => $p->unitKerja->jenis === 'asisten')->pluck('unit_kerja_id')->all();

        return $asisten !== [] && $kunjungan->unit_bidang_id !== null
            && in_array($kunjungan->unit_bidang_id, UnitKerja::denganTurunan($asisten), true);
    }

    private function jawab(bool $boleh): Response
    {
        return $boleh ? Response::allow() : Response::denyAsNotFound();
    }
}
