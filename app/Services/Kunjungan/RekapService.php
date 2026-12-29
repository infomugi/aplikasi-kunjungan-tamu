<?php

namespace App\Services\Kunjungan;

use App\Models\Core\Pengguna;
use App\Models\Kunjungan\DisposisiPenerima;
use App\Models\Kunjungan\Kunjungan;
use App\Models\Kunjungan\Penugasan;
use App\Support\Kunjungan\AksesKunjungan;
use Illuminate\Database\Eloquent\Builder;

/** Rekap menurut periode masuk, asal, OPD koordinator, dan status (F-17). Tanpa data kontak. */
class RekapService
{
    public const KOLOM = ['Nomor', 'Tanggal masuk', 'Instansi', 'Asal', 'Topik', 'OPD koordinator', 'Status', 'Jadwal', 'Rencana', 'Hadir'];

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
