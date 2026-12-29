<?php

namespace App\Services\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Models\Core\Pengguna;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Jadwal;
use App\Models\Kunjungan\Kehadiran;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Ruang;
use App\Models\Kunjungan\UnitKerja;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Jadwal, ruang, undangan QR, dan kehadiran (F-11 sampai F-13). */
class JadwalService
{
    public function __construct(
        private KunjunganStateMachine $alur,
        private AuditKunjungan $audit,
        private TokenQrService $token,
        private NotifikasiKunjungan $notifikasi,
        private PelaksanaKunjungan $pelaksana,
    ) {}

    /** Satu usulan jadwal dari OPD koordinator; usulan baru mengganti yang lama. */
    public function usulkan(Kunjungan $kunjungan, Pengguna $pelaku, CarbonImmutable $mulai, CarbonImmutable $selesai): void
    {
        Gate::forUser($pelaku)->authorize('kelolaPic', $kunjungan);
        $this->periksaWaktu($mulai, $selesai);

        $this->alur->kunci($kunjungan, null, function (Kunjungan $k) use ($mulai, $selesai): void {
            if ($k->status !== 'DIDISPOSISI') {
                throw new AlurKunjunganException('Jadwal tidak dapat diusulkan pada status ini.');
            }

            $k->usulanJadwal()->updateOrCreate(['pengusul' => 'opd', 'urutan' => 1], ['mulai' => $mulai->utc(), 'selesai' => $selesai->utc()]);
            $this->audit->catat('usulkan_jadwal', $k, null, ['mulai' => (string) $mulai, 'selesai' => (string) $selesai]);
        });
    }

    public function tetapkan(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, string $ruangId, CarbonImmutable $mulai, CarbonImmutable $selesai): Jadwal
    {
        Gate::forUser($pelaku)->authorize('jadwalkan', $kunjungan);
        $this->periksaWaktu($mulai, $selesai);

        return $this->alur->kunci($kunjungan, $versi, function (Kunjungan $k) use ($pelaku, $ruangId, $mulai, $selesai): Jadwal {
            $koordinator = $k->koordinator();

            if ($koordinator?->status !== DisposisiPenerima::DITERIMA
                || ! $k->pic()->whereIn('unit_kerja_id', UnitKerja::denganTurunan([$koordinator->unit_kerja_id]))->exists()) {
                throw new AlurKunjunganException('Jadwal baru dapat ditetapkan setelah OPD koordinator menerima dan menunjuk PIC.');
            }

            // Baris ruang dikunci supaya dua petugas tidak memesan waktu yang sama bersamaan.
            $ruang = Ruang::whereKey($ruangId)->where('aktif', true)->lockForUpdate()->first()
                ?? throw new AlurKunjunganException('Ruang tidak tersedia.');

            $bentrok = Jadwal::where('ruang_id', $ruang->getKey())->where('aktif', true)
                ->where('mulai', '<', $selesai->utc())->where('selesai', '>', $mulai->utc())->lockForUpdate()->exists();

            if ($bentrok) {
                throw new AlurKunjunganException("{$ruang->nama} sudah dipakai pada waktu tersebut. Pilih ruang atau jam lain.");
            }

            $id = (string) Str::uuid7();
            $jadwal = new Jadwal([
                'kunjungan_id' => $k->getKey(), 'ruang_id' => $ruang->getKey(), 'mulai' => $mulai->utc(), 'selesai' => $selesai->utc(),
                'token_qr_hash' => $this->token->hash($this->token->token($id)), 'aktif' => true,
            ]);
            $jadwal->id = $id;
            $jadwal->save();
            $this->audit->catat('tetapkan_jadwal', $jadwal, null, ['ruang' => $ruang->nama, 'mulai' => (string) $mulai, 'selesai' => (string) $selesai]);
            $this->alur->pindah($k, 'DIJADWALKAN', $pelaku);

            return $jadwal;
        });
    }

    /** Mencabut jadwal beserta QR-nya; jadwal baru ditetapkan sesudahnya. */
    public function ubah(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, string $alasan): void
    {
        Gate::forUser($pelaku)->authorize('jadwalkan', $kunjungan);

        if (blank($alasan)) {
            throw new AlurKunjunganException('Alasan wajib diisi.');
        }

        $this->alur->kunci($kunjungan, $versi, function (Kunjungan $k) use ($pelaku, $alasan): void {
            $this->alur->pindah($k, 'DIDISPOSISI', $pelaku, $alasan);
            $k->jadwal()->where('aktif', true)->update(['aktif' => false]);
        });
    }

    /** Aman dipanggil berulang: pemindaian kedua mengembalikan kehadiran yang sama. */
    public function checkIn(Jadwal $jadwal, Pengguna $petugas, int $jumlah): Kehadiran
    {
        Gate::forUser($petugas)->authorize('layani', $jadwal->kunjungan);

        return $this->alur->kunci($jadwal->kunjungan, null, function (Kunjungan $k) use ($jadwal, $petugas, $jumlah): Kehadiran {
            $jadwal = Jadwal::whereKey($jadwal->getKey())->lockForUpdate()->firstOrFail();

            if ($ada = $jadwal->kehadiran) {
                return $ada;
            }

            if (! $jadwal->aktif || ! $jadwal->mulai->timezone(KalenderKerja::ZONA)->isSameDay(now(KalenderKerja::ZONA))) {
                throw new AlurKunjunganException('Undangan ini tidak berlaku untuk hari ini.');
            }

            if ($jumlah < 1) {
                throw new AlurKunjunganException('Jumlah tamu yang hadir minimal 1.');
            }

            $kehadiran = $jadwal->kehadiran()->create(['masuk' => now(), 'petugas_id' => $petugas->getKey()]);
            $this->alur->pindah($k, 'BERLANGSUNG', $petugas, ubah: ['jumlah_hadir' => $jumlah]);

            return $kehadiran;
        });
    }

    public function checkOut(Kunjungan $kunjungan, Pengguna $petugas, ?string $alasan = null): void
    {
        Gate::forUser($petugas)->authorize('layani', $kunjungan);

        $this->alur->kunci($kunjungan, null, function (Kunjungan $k) use ($petugas, $alasan): void {
            $jadwal = $k->jadwalAktif()->with('kehadiran')->first();
            $terlewat = $jadwal?->kehadiran && ! $jadwal->kehadiran->masuk->timezone(KalenderKerja::ZONA)->isSameDay(now(KalenderKerja::ZONA));

            if ($terlewat && blank($alasan)) {
                throw new AlurKunjunganException('Tamu ini belum check-out sejak hari sebelumnya. Isi alasannya.');
            }

            $this->alur->pindah($k, 'MENUNGGU_LAPORAN', $petugas, $alasan);
            $jadwal->kehadiran->update(['keluar' => now()]);
            // QR dicabut setelah check-out.
            $jadwal->update(['aktif' => false]);
            $this->notifikasi->pegawai($k, $this->pelaksana->untuk($k), 'tugas', "v{$k->versi}");
        });
    }

    /** $petugas kosong bila dijalankan sistem pada akhir hari. */
    public function tidakHadir(Kunjungan $kunjungan, ?Pengguna $petugas = null): void
    {
        if ($petugas) {
            Gate::forUser($petugas)->authorize('layani', $kunjungan);
        }

        $this->alur->kunci($kunjungan, null, function (Kunjungan $k) use ($petugas): void {
            $jadwal = $k->jadwalAktif;

            if ($jadwal === null || $jadwal->selesai->isFuture()) {
                throw new AlurKunjunganException('Tamu baru dapat ditandai tidak hadir setelah jadwalnya lewat.');
            }

            $this->alur->pindah($k, 'TIDAK_HADIR', $petugas);
            $jadwal->update(['aktif' => false]);
        });
    }

    private function periksaWaktu(CarbonImmutable $mulai, CarbonImmutable $selesai): void
    {
        if ($selesai <= $mulai) {
            throw new AlurKunjunganException('Jam selesai harus setelah jam mulai.');
        }

        if ($selesai->isPast()) {
            throw new AlurKunjunganException('Jadwal tidak boleh di waktu yang sudah lewat.');
        }
    }
}
