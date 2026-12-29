<?php

namespace App\Services\Kunjungan;

use App\Exceptions\AlurKunjunganException;
use App\Models\Core\Pengguna;
use App\Models\Kunjungan\Disposisi;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\UnitKerja;
use App\Support\Kunjungan\AksesKunjungan;
use Illuminate\Support\Facades\Gate;

/** Disposisi, penerusan, tanggapan OPD, dan PIC (F-07 sampai F-10). */
class DisposisiService
{
    public function __construct(
        private KunjunganStateMachine $alur,
        private AuditKunjungan $audit,
        private NotifikasiKunjungan $notifikasi,
        private PelaksanaKunjungan $pelaksana,
    ) {}

    /** @param array{koordinator: string, pendukung: array<int, string>, instruksi: string, sifat: string, batas_waktu: ?string} $data */
    public function simpanKonsep(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, array $data): void
    {
        Gate::forUser($pelaku)->authorize('siapkanKonsep', $kunjungan);
        $this->alur->kunci($kunjungan, $versi, fn (Kunjungan $k) => $this->tulisKonsep($k, $pelaku, $data));
    }

    public function kirim(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, array $data): void
    {
        Gate::forUser($pelaku)->authorize('putuskan', $kunjungan);

        $this->alur->kunci($kunjungan, $versi, function (Kunjungan $k) use ($pelaku, $data): void {
            $disposisi = $this->tulisKonsep($k, $pelaku, $data);
            $disposisi->update([
                'dikirim_pada' => now(),
                'pengirim_id' => $pelaku->getKey(),
                'jabatan_pengirim' => AksesKunjungan::jabatan($pelaku, Penugasan::PIMPINAN),
            ]);
            $this->audit->catat('kirim_disposisi', $disposisi, null, ['unit' => $disposisi->penerima()->pluck('unit_kerja_id')->all()]);
            $this->alur->pindah($k, 'DIDISPOSISI', $pelaku);
            $this->beriTahuUnit($k, $disposisi);
        });
    }

    public function tolak(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, string $alasan): void
    {
        Gate::forUser($pelaku)->authorize('putuskan', $kunjungan);
        $this->wajib($alasan);
        $this->alur->kunci($kunjungan, $versi, fn (Kunjungan $k) => $this->alur->pindah($k, 'DITOLAK', $pelaku, $alasan));
    }

    /** Menarik disposisi yang sedang berjalan supaya dapat dikirim ke unit lain. */
    public function alihkan(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, string $alasan): void
    {
        Gate::forUser($pelaku)->authorize('putuskan', $kunjungan);
        $this->wajib($alasan);

        $this->alur->kunci($kunjungan, $versi, function (Kunjungan $k) use ($pelaku, $alasan): void {
            if ($k->status !== 'DIDISPOSISI') {
                throw new AlurKunjunganException('Hanya disposisi yang sedang diproses OPD yang dapat dialihkan.');
            }

            $this->tarikSemua($k);
            $this->alur->pindah($k, 'TERVERIFIKASI', $pelaku, $alasan);
        });
    }

    public function tanggapi(DisposisiPenerima $penerima, Pengguna $pelaku, bool $terima, ?string $alasan = null): void
    {
        $kunjungan = $penerima->disposisi->kunjungan;
        Gate::forUser($pelaku)->authorize('tanggapi', [$kunjungan, $penerima]);

        if (! $terima) {
            $this->wajib((string) $alasan);
        }

        $this->alur->kunci($kunjungan, null, function (Kunjungan $k) use ($penerima, $pelaku, $terima, $alasan): void {
            $baris = DisposisiPenerima::with('disposisi')->lockForUpdate()->findOrFail($penerima->getKey());

            if ($baris->status !== DisposisiPenerima::TERKIRIM || $k->status !== 'DIDISPOSISI') {
                throw new AlurKunjunganException('Disposisi ini sudah ditanggapi atau ditarik.');
            }

            $status = $terima ? DisposisiPenerima::DITERIMA : DisposisiPenerima::DIKEMBALIKAN;
            $baris->update(['status' => $status, 'alasan' => $terima ? null : $alasan, 'dibaca_pada' => $baris->dibaca_pada ?? now(), 'ditanggapi_pada' => now()]);
            $this->audit->catat('tanggapi_disposisi', $baris, ['status' => DisposisiPenerima::TERKIRIM], ['status' => $status, 'alasan' => $alasan]);

            // Pengembalian oleh pendukung atau unit terusan tidak menahan kunjungan.
            if (! $terima && $baris->sebagai === DisposisiPenerima::KOORDINATOR && $baris->disposisi->induk_id === null) {
                $this->tarikSemua($k);
                $this->alur->pindah($k, 'TERVERIFIKASI', $pelaku, $alasan);
                $this->notifikasi->pegawai($k, $this->pelaksana->untuk($k), 'tugas', "v{$k->versi}");
            }
        });
    }

    /**
     * Meneruskan disposisi yang sudah diterima ke unit di bawahnya.
     *
     * @param  array<int, string>  $unitIds
     */
    public function teruskan(DisposisiPenerima $penerima, Pengguna $pelaku, array $unitIds, string $instruksi): void
    {
        $kunjungan = $penerima->disposisi->kunjungan;
        Gate::forUser($pelaku)->authorize('tanggapi', [$kunjungan, $penerima]);
        $this->wajib($instruksi, 'Instruksi wajib diisi.');

        $this->alur->kunci($kunjungan, null, function (Kunjungan $k) use ($penerima, $pelaku, $unitIds, $instruksi): void {
            $baris = DisposisiPenerima::with('disposisi')->findOrFail($penerima->getKey());

            if ($baris->status !== DisposisiPenerima::DITERIMA || in_array($k->status, Kunjungan::STATUS_AKHIR, true)) {
                throw new AlurKunjunganException('Terima disposisi ini dulu sebelum meneruskannya.');
            }

            $bawahan = array_diff(UnitKerja::denganTurunan([$baris->unit_kerja_id]), [$baris->unit_kerja_id]);
            $sudah = DisposisiPenerima::where('status', '!=', DisposisiPenerima::DITARIK)
                ->whereHas('disposisi', fn ($q) => $q->where('induk_id', $baris->disposisi_id))->pluck('unit_kerja_id')->all();
            $unitIds = array_values(array_unique($unitIds));

            if ($unitIds === [] || array_diff($unitIds, $bawahan) !== [] || array_intersect($unitIds, $sudah) !== []
                || UnitKerja::aktif()->whereKey($unitIds)->count() !== count($unitIds)) {
                throw new AlurKunjunganException('Pilih unit aktif di bawah unit Anda yang belum menerima terusan.');
            }

            $disposisi = Disposisi::create([
                'kunjungan_id' => $k->getKey(), 'induk_id' => $baris->disposisi_id, 'pengirim_id' => $pelaku->getKey(),
                'jabatan_pengirim' => AksesKunjungan::jabatan($pelaku, Penugasan::ADMIN_OPD), 'instruksi' => $instruksi,
                'sifat' => $baris->disposisi->sifat, 'batas_waktu' => $baris->disposisi->batas_waktu, 'dikirim_pada' => now(),
            ]);

            foreach ($unitIds as $id) {
                $disposisi->penerima()->create(['unit_kerja_id' => $id, 'sebagai' => DisposisiPenerima::PENDUKUNG]);
            }

            $this->audit->catat('teruskan_disposisi', $disposisi, null, ['unit' => $unitIds]);
            $this->beriTahuUnit($k, $disposisi);
        });
    }

    /** @param array<int, string> $penggunaIds */
    public function tetapkanPic(Kunjungan $kunjungan, int $versi, Pengguna $pelaku, array $penggunaIds): void
    {
        Gate::forUser($pelaku)->authorize('kelolaPic', $kunjungan);

        $this->alur->kunci($kunjungan, $versi, function (Kunjungan $k) use ($penggunaIds): void {
            if (! in_array($k->status, ['DIDISPOSISI', 'DIJADWALKAN'], true)) {
                throw new AlurKunjunganException('PIC tidak dapat diubah pada status ini.');
            }

            $tugas = $this->calonPic($k)->whereIn('pengguna_id', $penggunaIds)->unique('pengguna_id');

            if ($tugas->isEmpty() || $tugas->count() !== count(array_unique($penggunaIds))) {
                throw new AlurKunjunganException('Pilih minimal satu PIC yang bertugas di unit koordinator.');
            }

            $lama = $k->pic()->pluck('pengguna_id')->all();
            $k->pic()->delete();
            $tugas->each(fn (Penugasan $p) => $k->pic()->create(['pengguna_id' => $p->pengguna_id, 'unit_kerja_id' => $p->unit_kerja_id]));
            $k->update(['versi' => $k->versi + 1]);
            $this->audit->catat('tetapkan_pic', $k, ['pic' => $lama], ['pic' => $tugas->pluck('pengguna_id')->all()]);
            $this->notifikasi->pegawai($k, $tugas->pluck('pengguna'), 'pic', "v{$k->versi}");

            if ($k->status === 'DIDISPOSISI') {
                $this->notifikasi->pegawai($k, $this->pelaksana->untuk($k), 'tugas', "jadwal-v{$k->versi}");
            }
        });
    }

    /** PIC yang bertugas di unit koordinator atau unit di bawahnya. */
    public function calonPic(Kunjungan $kunjungan): \Illuminate\Support\Collection
    {
        $koordinator = $kunjungan->koordinator();

        return $koordinator === null ? collect() : Penugasan::berlaku()->with('pengguna', 'unitKerja')
            ->where('peran', Penugasan::PIC_OPD)
            ->whereIn('unit_kerja_id', UnitKerja::denganTurunan([$koordinator->unit_kerja_id]))
            ->whereHas('pengguna', fn ($q) => $q->where('status_aktif', true))->get();
    }

    private function tulisKonsep(Kunjungan $k, Pengguna $pelaku, array $data): Disposisi
    {
        if ($k->status !== 'TERVERIFIKASI') {
            throw new AlurKunjunganException('Kunjungan ini tidak sedang menunggu disposisi.');
        }

        $pendukung = array_values(array_diff(array_unique($data['pendukung']), [$data['koordinator']]));
        $unit = [$data['koordinator'], ...$pendukung];

        if (UnitKerja::aktif()->whereIn('jenis', ['bagian', 'opd', 'kecamatan'])->whereKey($unit)->count() !== count($unit)) {
            throw new AlurKunjunganException('Pilih tepat satu koordinator dari unit yang aktif.');
        }

        $this->wajib($data['instruksi'], 'Instruksi wajib diisi.');
        $disposisi = Disposisi::updateOrCreate(
            ['kunjungan_id' => $k->getKey(), 'induk_id' => null, 'dikirim_pada' => null],
            ['pengirim_id' => $pelaku->getKey(), 'jabatan_pengirim' => AksesKunjungan::jabatan($pelaku, Penugasan::PIMPINAN, Penugasan::STAF_PIMPINAN),
                'instruksi' => $data['instruksi'], 'sifat' => $data['sifat'], 'batas_waktu' => $data['batas_waktu'] ?: null],
        );
        $disposisi->penerima()->delete();

        foreach ($unit as $i => $id) {
            $disposisi->penerima()->create(['unit_kerja_id' => $id, 'sebagai' => $i === 0 ? DisposisiPenerima::KOORDINATOR : DisposisiPenerima::PENDUKUNG]);
        }

        $this->audit->catat('simpan_konsep_disposisi', $disposisi, null, ['instruksi' => $data['instruksi'], 'unit' => $unit]);

        return $disposisi;
    }

    private function tarikSemua(Kunjungan $k): void
    {
        DisposisiPenerima::whereIn('status', [DisposisiPenerima::TERKIRIM, DisposisiPenerima::DITERIMA])
            ->whereHas('disposisi', fn ($q) => $q->where('kunjungan_id', $k->getKey())->whereNotNull('dikirim_pada'))
            ->update(['status' => DisposisiPenerima::DITARIK]);
        $k->pic()->delete();
        $k->usulanJadwal()->where('pengusul', 'opd')->delete();
    }

    private function beriTahuUnit(Kunjungan $k, Disposisi $disposisi): void
    {
        $unit = $disposisi->penerima()->pluck('unit_kerja_id')->all();
        $this->notifikasi->pegawai($k, $this->pelaksana->bertugas(Penugasan::ADMIN_OPD, $unit), 'tugas', 'd-'.substr($disposisi->getKey(), -12));
    }

    private function wajib(string $nilai, string $pesan = 'Alasan wajib diisi.'): void
    {
        if (blank($nilai)) {
            throw new AlurKunjunganException($pesan);
        }
    }
}
