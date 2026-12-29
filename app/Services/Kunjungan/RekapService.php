<?php

namespace App\Services\Kunjungan;

use App\Models\Core\Pengguna;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Support\Kunjungan\AksesKunjungan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Rekap menurut periode masuk, asal, OPD koordinator, dan status (F-17). Tanpa data kontak. */
class RekapService
{
    public const KOLOM = ['Nomor', 'Tanggal masuk', 'Instansi', 'Asal', 'Topik', 'OPD koordinator', 'Status', 'Jadwal', 'Rencana', 'Hadir'];

    public function __construct(private KalenderKerja $kalender) {}

    public static function boleh(?Pengguna $pengguna): bool
    {
        return $pengguna !== null && AksesKunjungan::punyaPeran($pengguna, Penugasan::VERIFIKATOR, Penugasan::PIMPINAN);
    }

    public static function aturan(): array
    {
        return [
            'dari' => 'required|date_format:Y-m-d',
            'sampai' => 'required|date_format:Y-m-d|after_or_equal:dari',
            'status' => 'nullable|in:'.implode(',', array_keys(Kunjungan::STATUS)),
            'asal' => 'nullable|string|max:100',
            'unit' => 'nullable|uuid',
        ];
    }

    /** @param array{dari: string, sampai: string, status?: ?string, asal?: ?string, unit?: ?string} $saring */
    public function kueri(Pengguna $pengguna, array $saring): Builder
    {
        $asal = trim((string) ($saring['asal'] ?? ''));

        return Kunjungan::terlihatOleh($pengguna)
            ->where('kunjungan.dibuat_pada', '>=', KalenderKerja::waktu($saring['dari'], '00:00')->utc())
            ->where('kunjungan.dibuat_pada', '<', KalenderKerja::waktu($saring['sampai'], '00:00')->addDay()->utc())
            ->when($saring['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($asal !== '', fn ($q) => $q->whereHas('instansi', fn ($i) => $i->where('nama', 'like', "%{$asal}%")
                ->orWhere('kabupaten_kota', 'like', "%{$asal}%")->orWhere('provinsi', 'like', "%{$asal}%")))
            ->when($saring['unit'] ?? null, fn ($q, $u) => $q->whereHas('disposisi.penerima', fn ($p) => $p->where('unit_kerja_id', $u)
                ->where('sebagai', DisposisiPenerima::KOORDINATOR)->whereNotIn('status', [DisposisiPenerima::DITARIK, DisposisiPenerima::DIKEMBALIKAN])));
    }

    /**
     * Ketepatan tanggapan OPD koordinator terhadap batas "tanggapan". Disposisi yang
     * masih dalam batas waktu atau ditarik sebelum ditanggapi tidak dinilai.
     *
     * @return array{unit: Collection<int, array{unit: string, dinilai: int, tepat: int, menunggu: int, dikembalikan: int, persen: ?int}>, dinilai: int, tepat: int, persen: ?int}
     */
    public function ketepatan(Builder $kueri): array
    {
        $batas = $this->kalender->batas('tanggapan');
        $persen = fn (int $tepat, int $dinilai): ?int => $dinilai > 0 ? (int) floor($tepat / $dinilai * 100) : null;

        $unit = DisposisiPenerima::with('unitKerja', 'disposisi')->where('sebagai', DisposisiPenerima::KOORDINATOR)
            ->whereHas('disposisi', fn ($q) => $q->whereNull('induk_id')->whereNotNull('dikirim_pada')
                ->whereIn('kunjungan_id', (clone $kueri)->reorder()->select('kunjungan.id')))
            ->get()->groupBy('unit_kerja_id')->map(function (Collection $daftar) use ($batas, $persen): array {
                $hitung = ['unit' => $daftar[0]->unitKerja->nama, 'dinilai' => 0, 'tepat' => 0, 'menunggu' => 0, 'dikembalikan' => 0];

                foreach ($daftar as $p) {
                    $tenggat = $this->kalender->tambah($p->disposisi->dikirim_pada, $batas);
                    $menunggu = $p->status === DisposisiPenerima::TERKIRIM;
                    $hitung['menunggu'] += $menunggu ? 1 : 0;
                    $hitung['dikembalikan'] += $p->status === DisposisiPenerima::DIKEMBALIKAN ? 1 : 0;

                    if ($p->ditanggapi_pada !== null) {
                        $hitung['dinilai']++;
                        $hitung['tepat'] += $p->ditanggapi_pada <= $tenggat ? 1 : 0;
                    } elseif ($menunggu && $tenggat->isPast()) {
                        $hitung['dinilai']++;
                    }
                }

                return [...$hitung, 'persen' => $persen($hitung['tepat'], $hitung['dinilai'])];
            })->sortBy([['persen', 'asc'], ['unit', 'asc']])->values();

        return ['unit' => $unit, 'dinilai' => $unit->sum('dinilai'), 'tepat' => $unit->sum('tepat'), 'persen' => $persen($unit->sum('tepat'), $unit->sum('dinilai'))];
    }

    /** @return array<int, array<int, string|int>> */
    public function baris(Builder $kueri): array
    {
        return $kueri->with(['instansi', 'disposisi.penerima.unitKerja', 'jadwal' => fn ($q) => $q->orderBy('mulai')])
            ->orderBy('kunjungan.dibuat_pada')->get()->map(function (Kunjungan $k): array {
                $koordinator = $k->disposisi->whereNotNull('dikirim_pada')->flatMap->penerima
                    ->where('sebagai', DisposisiPenerima::KOORDINATOR)
                    ->whereNotIn('status', [DisposisiPenerima::DITARIK, DisposisiPenerima::DIKEMBALIKAN])->first();
                $wib = fn ($t, $f) => $t?->timezone(KalenderKerja::ZONA)->format($f) ?? '';

                return [
                    $k->nomor, $wib($k->dibuat_pada, 'd-m-Y'), (string) $k->instansi?->nama,
                    implode(', ', array_filter([$k->instansi?->kabupaten_kota, $k->instansi?->provinsi])), $k->topik,
                    (string) $koordinator?->unitKerja->nama, Kunjungan::STATUS[$k->status] ?? $k->status,
                    $wib($k->jadwal->last()?->mulai, 'd-m-Y H:i'), $k->jumlah_rencana, $k->jumlah_hadir ?? '',
                ];
            })->all();
    }
}
