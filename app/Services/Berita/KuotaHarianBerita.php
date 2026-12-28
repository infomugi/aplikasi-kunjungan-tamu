<?php

namespace App\Services\Berita;

use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronBatch;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Core\PengaturanSitus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * FR-19.5 (§25) — kuota harian integrasi otomatis per sumber.
 *
 * Keputusan user yang sudah dikunci:
 * - Batas harian = SATU ANGKA PER SUMBER (kolom `berita_sumber.maks_per_hari`),
 *   bukan per keyword. Kolom sumber menang atas fallback global
 *   `integrasi_berita_maks_per_hari`.
 * - Yang dihitung adalah item yang DIPROMOSIKAN pada hari WIB berjalan
 *   (00:00–23:59 Asia/Jakarta). `APP_TIMEZONE=UTC`, jadi jendela hari selalu
 *   dikonversi eksplisit, tidak pernah memakai "hari ini" versi server.
 * - Angka "otomatis" diukur dari batch `dipicu_oleh = cron`, dengan cross-check
 *   `media_berita.berita_sumber_id` + `sumber_publikasi = cron`.
 * - Kuota TIDAK pernah dihitung mundur oleh aksi editor (hapus/unduh artikel):
 *   `dipromosikan_pada` pada item tetap dihitung meski artikelnya kemudian
 *   dipindahkan ke sampah. Penjelasan ini ada di `laporan()`.
 */
class KuotaHarianBerita
{
    public const KUNCI_BATAS_GLOBAL = 'integrasi_berita_maks_per_hari';

    public const BATAS_BAWAAN = 10;

    public const BATAS_MIN = 1;

    public const BATAS_MAKS = 100;

    public const ZONA_HARI = 'Asia/Jakarta';

    public const PEMANTIK_OTOMATIS = BeritaSinkronBatch::PEMANTIK_CRON;

    /** Batas efektif sumber: kolom (1–100) → fallback global → bawaan. */
    public function batas(BeritaSumber $sumber): int
    {
        $kolom = (int) ($sumber->maks_per_hari ?? 0);

        if ($kolom >= self::BATAS_MIN && $kolom <= self::BATAS_MAKS) {
            return $kolom;
        }

        $global = $this->batasGlobal();

        return $global > 0 ? $global : self::BATAS_BAWAAN;
    }

    /** Fallback global (1–100); 0 = tidak terpasang/pakai bawaan. */
    public function batasGlobal(): int
    {
        try {
            $nilai = (int) trim((string) PengaturanSitus::ambil(self::KUNCI_BATAS_GLOBAL, '0'));
        } catch (Throwable) {
            return 0;
        }

        return ($nilai >= self::BATAS_MIN && $nilai <= self::BATAS_MAKS) ? $nilai : 0;
    }

    /** Awal hari berjalan dalam WIB, dikembalikan sebagai instant UTC. */
    public function awalHariWib(): CarbonImmutable
    {
        return CarbonImmutable::now()->timezone(self::ZONA_HARI)->startOfDay()->utc();
    }

    /** Akhir jendela (awal hari WIB berikutnya, eksklusif). */
    public function akhirHariWib(): CarbonImmutable
    {
        return $this->awalHariWib()->addDay();
    }

    /** Item hasil promosi pemantik otomatis pada hari WIB berjalan. */
    public function terpakai(BeritaSumber $sumber): int
    {
        [$awal, $akhir] = $this->jendela();

        try {
            return BeritaSinkronItem::query()
                ->where('berita_sumber_id', $sumber->id)
                ->whereNotNull('media_berita_id')
                ->whereBetween('dipromosikan_pada', [$awal, $akhir])
                ->where(function ($q) {
                    $q->whereHas('batch', function ($b) {
                        $b->where('dipicu_oleh', self::PEMANTIK_OTOMATIS);
                    })->orWhereHas('berita', function ($n) {
                        $n->where('sumber_publikasi', BeritaSumber::SUMBER_PUBLIKASI_CRON);
                    });
                })
                ->count();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Cross-check independen lewat `media_berita` (promosi cron yang barisnya
     * dibuat hari ini). Dipakai hanya untuk laporan, bukan pembatas, supaya
     * kuota tidak berubah oleh artikel yang dihapus editor.
     */
    public function terpakaiSilang(BeritaSumber $sumber): int
    {
        [$awal, $akhir] = $this->jendela();

        try {
            return Berita::query()
                ->withTrashed()
                ->where('berita_sumber_id', $sumber->id)
                ->where('sumber_publikasi', BeritaSumber::SUMBER_PUBLIKASI_CRON)
                ->whereBetween('dibuat_pada', [$awal, $akhir])
                ->count();
        } catch (Throwable) {
            return 0;
        }
    }

    public function sisa(BeritaSumber $sumber): int
    {
        return max(0, $this->batas($sumber) - $this->terpakai($sumber));
    }

    public function habis(BeritaSumber $sumber): bool
    {
        return $this->sisa($sumber) <= 0;
    }

    /**
     * Ringkasan untuk banner/log UI. `pesan` hanya terisi bila kuota habis.
     *
     * @return array{batas:int,terpakai:int,terpakai_silang:int,sisa:int,habis:bool,pesan:?string,awal_hari:string,akhir_hari:string,awal_wib:string,sumber:string}
     */
    public function laporan(BeritaSumber $sumber): array
    {
        $batas = $this->batas($sumber);
        $terpakai = $this->terpakai($sumber);
        $sisa = max(0, $batas - $terpakai);
        [$awal, $akhir] = $this->jendela();

        return [
            'batas' => $batas,
            'terpakai' => $terpakai,
            'terpakai_silang' => $this->terpakaiSilang($sumber),
            'sisa' => $sisa,
            'habis' => $sisa <= 0,
            'pesan' => $sisa > 0 ? null : sprintf(
                'Kuota harian tercapai (%d/%d) — tambahan besok 00:00 WIB.',
                $terpakai,
                $batas
            ),
            'awal_hari' => $awal->toIso8601String(),
            'akhir_hari' => $akhir->toIso8601String(),
            'awal_wib' => $awal->timezone(self::ZONA_HARI)->format('d/m/Y H.i'),
            'sumber' => (string) $sumber->nama,
        ];
    }

    /**
     * Semua sumber, siap dirender sebagai baris "Terbit hari ini: X dari Y •
     * Sisa: Z" tanpa N+1 query. `hanyaOtomatis` membatasi ke sumber yang benar-benar
     * dijadwalkan (aktif + sinkron otomatis).
     *
     * @return array<string,array{batas:int,terpakai:int,sisa:int,habis:bool,pesan:string}>
     */
    public function laporanSemua(bool $hanyaOtomatis = true): array
    {
        $sumber = BeritaSumber::query()
            ->when($hanyaOtomatis, function ($q): void {
                $q->where('aktif', true)->where('sinkron_otomatis', true);
            })
            ->orderBy('nama')
            ->get();

        if ($sumber->isEmpty()) {
            return [];
        }

        [$awal, $akhir] = $this->jendela();
        $id = $sumber->pluck('id')->all();

        try {
            $baris = DB::table('berita_sinkron_item as i')
                ->leftJoin('berita_sinkron_batch as b', 'b.id', '=', 'i.berita_sinkron_batch_id')
                ->leftJoin('media_berita as m', 'm.id', '=', 'i.media_berita_id')
                ->whereIn('i.berita_sumber_id', $id)
                ->whereNotNull('i.media_berita_id')
                ->whereBetween('i.dipromosikan_pada', [$awal, $akhir])
                ->where(function ($q) {
                    $q->where('b.dipicu_oleh', self::PEMANTIK_OTOMATIS)
                        ->orWhere('m.sumber_publikasi', BeritaSumber::SUMBER_PUBLIKASI_CRON);
                })
                ->groupBy('i.berita_sumber_id')
                ->select('i.berita_sumber_id as sumber_id', DB::raw('count(*) as jumlah'))
                ->get();
        } catch (Throwable) {
            $baris = collect();
        }

        $peta = [];
        foreach ($baris as $r) {
            $peta[(string) $r->sumber_id] = (int) $r->jumlah;
        }

        $hasil = [];
        foreach ($sumber as $s) {
            $b = $this->batas($s);
            $t = $peta[(string) $s->id] ?? 0;
            $hasil[(string) $s->id] = [
                'batas' => $b,
                'terpakai' => $t,
                'sisa' => max(0, $b - $t),
                'habis' => $t >= $b,
                'pesan' => $t >= $b
                    ? sprintf('Kuota harian tercapai (%d/%d) — tambahan besok 00:00 WIB.', $t, $b)
                    : '',
            ];
        }

        return $hasil;
    }

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    private function jendela(): array
    {
        return [$this->awalHariWib(), $this->akhirHariWib()];
    }
}
