<?php
namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Marketing\{Kontak, Kampanye};
use App\Services\Marketing\ContactImportService;
use App\Support\MarketingAccess;
use App\Support\TautanPublik;
use Illuminate\Http\Request;

/**
 * Unduhan CSV marketing lewat endpoint admin terautentikasi (PRD §3.5).
 * Otorisasi memakai rule yang sama dengan modul Laporan; ID dari browser
 * selalu diperiksa ulang di dalam query.
 */
class MarketingDownloadController extends Controller
{
    public function __invoke(Request $request, string $jenis)
    {
        MarketingAccess::authorize();
        $rows=[];
        if ($jenis === 'template') {
            $headers=ContactImportService::FIELDS;
        } elseif ($jenis === 'errors') {
            $headers=['baris','alasan'];
            $rows=app(ContactImportService::class)->get((string)$request->query('token'))['errors'] ?? [];
        } elseif ($jenis === 'kontak') {
            $headers=ContactImportService::FIELDS;
            $rows=Kontak::orderBy('nama')->get()->map(fn ($c)=>$c->only($headers))->all();
        } elseif ($jenis === 'kampanye') {
            $headers=['nama','nomor_whatsapp','instansi','tahap','kesepakatan_rupiah','tautan_artikel'];
            $c=Kampanye::findOrFail((string) $request->query('kampanye'));
            $rows=$c->penerima()->with('berita')->get()->map(fn ($p)=>[
                'nama'=>$p->identitas['nama'] ?? '', 'nomor_whatsapp'=>$p->identitas['nomor_whatsapp'] ?? '',
                'instansi'=>$p->identitas['instansi'] ?? '', 'tahap'=>$p->tahap,
                'kesepakatan_rupiah'=>isset($p->kesepakatan['harga_rupiah']) ? (int) $p->kesepakatan['harga_rupiah'] : '',
                'tautan_artikel'=>$p->berita ? TautanPublik::artikel($p->berita) : '',
            ])->all();
        } else abort(404);
        return response()->streamDownload(function () use ($headers,$rows) {
            $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,$headers,',','"','');
            foreach ($rows as $row) {
                $values=[];
                foreach ($headers as $key) {
                    $value=$row[$key] ?? ''; $value=is_array($value) ? implode(', ',$value) : (string)$value;
                    if (preg_match('/^[\s]*[=+\-@\t\r]/u',$value)) $value="'".$value;
                    $values[]=$value;
                }
                fputcsv($out,$values,',','"','');
            }
            fclose($out);
        },'marketing-'.$jenis.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
