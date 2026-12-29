<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Kunjungan\BerkasKunjungan;
use App\Services\Kunjungan\AuditKunjungan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UnduhBerkasKunjunganController extends Controller
{
    public function __invoke(string $berkas, AuditKunjungan $audit): StreamedResponse
    {
        $data = BerkasKunjungan::with('kunjungan')->findOrFail($berkas);

        Gate::authorize('lihatIsi', $data->kunjungan);
        abort_unless($data->status_pindai === BerkasKunjungan::BERSIH, 404);

        $disk = Storage::disk(config('kunjungan.disk'));
        abort_unless($disk->exists($data->path), 404);

        DB::transaction(fn () => $audit->catat('unduh_berkas', $data));

        return $disk->download($data->path, $data->jenis.'-'.$data->kunjungan->nomor.'.'.pathinfo($data->path, PATHINFO_EXTENSION), [
            'Content-Type' => $data->mime,
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
