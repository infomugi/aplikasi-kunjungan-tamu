<?php

namespace App\Http\Controllers\Kunjungan;

use App\Http\Controllers\Controller;
use App\Services\Kunjungan\AuditKunjungan;
use App\Services\Kunjungan\KalenderKerja;
use App\Services\Kunjungan\RekapService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class RekapUnduhController extends Controller
{
    /** DomPDF menahan seluruh tabel di memori. */
    private const MAKS_PDF = 1000;

    private const MAKS_XLSX = 20000;

    public function __invoke(Request $request, string $format, RekapService $rekap, AuditKunjungan $audit): Response
    {
        abort_unless(RekapService::boleh($request->user()), 404);
        $saring = $request->validate(RekapService::aturan());
        $kueri = $rekap->kueri($request->user(), $saring);
        $jumlah = (clone $kueri)->count();
        $maks = $format === 'pdf' ? self::MAKS_PDF : self::MAKS_XLSX;
        abort_if($jumlah > $maks, 422, "Rekap memuat {$jumlah} baris, melebihi batas {$maks}. Persempit periodenya.");

        $baris = $rekap->baris($kueri);
        DB::transaction(fn () => $audit->catat('unduh_rekap', $request->user(), null, [...$saring, 'format' => $format, 'jumlah' => $jumlah]));
        $nama = "rekap-kunjungan-{$saring['dari']}-{$saring['sampai']}.{$format}";

        if ($format === 'pdf') {
            return Pdf::loadView('pdf.kunjungan-rekap', [
                'kolom' => RekapService::KOLOM, 'baris' => $baris, 'saring' => $saring, 'dicetak' => now(KalenderKerja::ZONA),
            ])->setPaper('a4', 'landscape')->download($nama);
        }

        return response()->streamDownload(function () use ($baris): void {
            $buku = new Spreadsheet;
            $lembar = $buku->getActiveSheet()->setTitle('Rekap');

            foreach ([RekapService::KOLOM, ...$baris] as $b => $isi) {
                foreach ($isi as $k => $nilai) {
                    // Teks dari tamu ditulis sebagai teks supaya "=..." tidak dijalankan sebagai rumus.
                    $lembar->setCellValueExplicit([$k + 1, $b + 1], $nilai, is_int($nilai) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
            }

            $lembar->getStyle('A1:J1')->getFont()->setBold(true);
            $lembar->freezePane('A2');

            foreach (range('A', 'J') as $kolom) {
                $lembar->getColumnDimension($kolom)->setAutoSize(true);
            }

            (new Xlsx($buku))->save('php://output');
            $buku->disconnectWorksheets();
        }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }
}
