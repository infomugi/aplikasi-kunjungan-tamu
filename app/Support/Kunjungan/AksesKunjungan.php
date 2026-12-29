<?php

namespace App\Support\Kunjungan;

use App\Models\Core\Pengguna;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Models\Kunjungan\UnitKerja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Satu-satunya sumber hak akses data kunjungan.
 *
 * Sengaja tidak memakai CekPeran/punyaHakAkses(): keduanya selalu meloloskan
 * Super Admin, sedangkan admin sistem tidak boleh membaca data disposisi.
 */
final class AksesKunjungan
{
    /**
     * Penugasan yang berlaku. Kosong untuk Super Admin, akun nonaktif, dan sesi
     * impersonasi, sehingga ketiganya tidak pernah mendapat data kunjungan.
     *
     * @return Collection<int, Penugasan>
     */
    public static function penugasan(Pengguna $pengguna): Collection
    {
        if (! $pengguna->status_aktif || $pengguna->isSuperAdmin() || self::sedangImpersonasi($pengguna)) {
            return new Collection;
        }

        return Penugasan::query()->berlaku()->with('unitKerja')
            ->where('pengguna_id', $pengguna->getKey())->get();
    }

    public static function punyaPeran(Pengguna $pengguna, string ...$peran): bool
    {
        return self::penugasan($pengguna)->whereIn('peran', $peran)->isNotEmpty();
    }

    /**
     * Jabatan yang dicatat pada riwayat, misalnya "Plt. Asisten I (mewakili Asisten I)".
     */
    public static function jabatan(Pengguna $pengguna, string ...$peran): ?string
    {
        $tugas = self::penugasan($pengguna)->sortBy(fn (Penugasan $p) => in_array($p->peran, $peran, true) ? 0 : 1)->first();

        if ($tugas === null) {
            return null;
        }

        return $tugas->jabatan.($tugas->mewakili ? ' (mewakili '.$tugas->mewakili->jabatan.')' : '');
    }

    /**
     * @param  Builder<Kunjungan>  $query
     * @param  bool  $denganResepsionis  false untuk isi disposisi dan berkas surat
     * @return Builder<Kunjungan>
     */
    public static function batasi(Builder $query, Pengguna $pengguna, bool $denganResepsionis = true): Builder
    {
        $penugasan = self::penugasan($pengguna);
        $unit = fn (string ...$peran): array => $penugasan->whereIn('peran', $peran)
            ->pluck('unit_kerja_id')->unique()->values()->all();

        $melihatSemua = $penugasan->contains(fn (Penugasan $p) => $p->peran === Penugasan::VERIFIKATOR
            || (in_array($p->peran, [Penugasan::PIMPINAN, Penugasan::STAF_PIMPINAN], true)
                && $p->unitKerja->jenis === UnitKerja::SETDA));

        if ($melihatSemua) {
            return $query;
        }

        $unitBidang = $unit(Penugasan::PIMPINAN, Penugasan::STAF_PIMPINAN);
        $unitBidang = $unitBidang === [] ? [] : UnitKerja::denganTurunan($unitBidang);
        $unitOpd = $unit(Penugasan::ADMIN_OPD);
        $unitPic = $unit(Penugasan::PIC_OPD);
        $resepsionis = $denganResepsionis && $unit(Penugasan::RESEPSIONIS) !== [];

        return $query->where(function (Builder $q) use ($pengguna, $unitBidang, $unitOpd, $unitPic, $resepsionis): void {
            // Tanpa penugasan yang cocok, hasilnya harus kosong, bukan semua baris.
            $q->whereRaw('1 = 0');

            if ($unitBidang !== []) {
                $q->orWhereIn('unit_bidang_id', $unitBidang);
            }

            if (($unitPenerima = array_values(array_unique([...$unitBidang, ...$unitOpd]))) !== []) {
                $q->orWhereHas('disposisi', fn (Builder $d) => $d->whereNotNull('dikirim_pada')
                    ->whereHas('penerima', fn (Builder $p) => $p->whereIn('unit_kerja_id', $unitPenerima)
                        ->whereNotIn('status', [DisposisiPenerima::DITARIK, DisposisiPenerima::DIKEMBALIKAN])));
            }

            if ($unitPic !== []) {
                $q->orWhereHas('pic', fn (Builder $p) => $p->where('pengguna_id', $pengguna->getKey())
                    ->whereIn('unit_kerja_id', $unitPic));
            }

            if ($resepsionis) {
                $awal = today('Asia/Jakarta')->utc();
                $akhir = today('Asia/Jakarta')->addDay()->utc();
                $q->orWhere(fn (Builder $r) => $r->where('jenis', Kunjungan::LANGSUNG)
                    ->where('dibuat_pada', '>=', $awal)->where('dibuat_pada', '<', $akhir))
                    ->orWhereHas('jadwal', fn (Builder $j) => $j->where('aktif', true)
                        ->where('mulai', '>=', $awal)->where('mulai', '<', $akhir))
                    // Tamu yang lupa check-out tetap terlihat sampai ditutup petugas.
                    ->orWhere('status', 'BERLANGSUNG');
            }
        });
    }

    /**
     * Menyaring kunjungan yang menunggu tindakan pengguna ini. Dipakai bersama
     * Kunjungan::terlihatOleh(), bukan sebagai penggantinya.
     *
     * @param  Builder<Kunjungan>  $query
     * @return Builder<Kunjungan>
     */
    public static function perluTindakan(Builder $query, Pengguna $pengguna): Builder
    {
        $penugasan = self::penugasan($pengguna);
        $punya = fn (string ...$peran): bool => $penugasan->whereIn('peran', $peran)->isNotEmpty();
        $adminUnit = $penugasan->where('peran', Penugasan::ADMIN_OPD)->pluck('unit_kerja_id')->all();
        $koordinatorMenerima = fn (?array $unit) => fn (Builder $d) => $d->whereNotNull('dikirim_pada')->whereNull('induk_id')
            ->whereHas('penerima', fn (Builder $p) => $p->where('sebagai', DisposisiPenerima::KOORDINATOR)
                ->where('status', DisposisiPenerima::DITERIMA)
                ->when($unit !== null, fn (Builder $u) => $u->whereIn('unit_kerja_id', $unit)));

        return $query->where(function (Builder $q) use ($pengguna, $punya, $adminUnit, $koordinatorMenerima): void {
            $q->whereRaw('1 = 0');

            if ($punya(Penugasan::VERIFIKATOR)) {
                $q->orWhere('status', 'DIAJUKAN')
                    ->orWhere(fn (Builder $s) => $s->where('status', 'DIDISPOSISI')->has('pic')->whereHas('disposisi', $koordinatorMenerima(null)));
            }

            if ($punya(Penugasan::PIMPINAN, Penugasan::STAF_PIMPINAN)) {
                $q->orWhere('status', 'TERVERIFIKASI');
            }

            if ($adminUnit !== []) {
                $q->orWhere(fn (Builder $s) => $s->where('status', 'DIDISPOSISI')->where(fn (Builder $a) => $a
                    ->whereHas('disposisi', fn (Builder $d) => $d->whereNotNull('dikirim_pada')
                        ->whereHas('penerima', fn (Builder $p) => $p->whereIn('unit_kerja_id', $adminUnit)->where('status', DisposisiPenerima::TERKIRIM)))
                    ->orWhere(fn (Builder $t) => $t->doesntHave('pic')->whereHas('disposisi', $koordinatorMenerima($adminUnit)))));
            }

            if ($punya(Penugasan::PIC_OPD)) {
                $q->orWhere(fn (Builder $s) => $s->where('status', 'MENUNGGU_LAPORAN')
                    ->whereHas('pic', fn (Builder $p) => $p->where('pengguna_id', $pengguna->getKey())));
            }

            if ($punya(Penugasan::RESEPSIONIS)) {
                $q->orWhere('status', 'BERLANGSUNG')
                    ->orWhere(fn (Builder $s) => $s->where('status', 'DIJADWALKAN')->whereHas('jadwal', fn (Builder $j) => $j->where('aktif', true)
                        ->where('mulai', '>=', today('Asia/Jakarta')->utc())->where('mulai', '<', today('Asia/Jakarta')->addDay()->utc())));
            }
        });
    }

    private static function sedangImpersonasi(Pengguna $pengguna): bool
    {
        return auth()->id() === $pengguna->getKey() && session()->has('impersonator_id');
    }
}
