<?php

namespace App\Services\Kunjungan;

use App\Jobs\PindaiBerkasKunjunganJob;
use App\Models\Kunjungan\BerkasKunjungan;
use App\Models\Kunjungan\Kunjungan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Berkas tamu: PDF/JPG/PNG, disk privat, dipindai sebelum dapat diunduh.
 * Jangan memakai StorageService untuk berkas ini; layanan itu menyimpan sebagai publik.
 */
class BerkasKunjunganService
{
    private const MIME = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function __construct(private AuditKunjungan $audit) {}

    public function simpan(Kunjungan $kunjungan, UploadedFile $file, string $jenis): BerkasKunjungan
    {
        $sumber = $file->getRealPath();

        if (! $sumber || ! is_file($sumber)) {
            throw new InvalidArgumentException('Berkas gagal diunggah.');
        }

        $ukuran = (int) filesize($sumber);

        if ($ukuran === 0 || $ukuran > config('kunjungan.maks_berkas_kb') * 1024) {
            throw new InvalidArgumentException('Ukuran berkas maksimal 10 MB dan tidak boleh kosong.');
        }

        // Jenis ditentukan dari isi, bukan dari nama atau header kiriman pengunggah.
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($sumber);

        if (! isset(self::MIME[$mime])) {
            throw new InvalidArgumentException('Berkas harus berupa PDF, JPG, atau PNG.');
        }

        if ($mime !== 'application/pdf' && @getimagesize($sumber) === false) {
            throw new InvalidArgumentException('Gambar rusak atau tidak dapat dibaca.');
        }

        $disk = Storage::disk(config('kunjungan.disk'));
        $path = 'kunjungan/'.$kunjungan->getKey().'/'.Str::uuid().'.'.self::MIME[$mime];
        $aliran = fopen($sumber, 'rb');

        try {
            if (! $disk->put($path, $aliran, 'private')) {
                throw new RuntimeException('Berkas gagal disimpan.');
            }
        } finally {
            if (is_resource($aliran)) {
                fclose($aliran);
            }
        }

        try {
            return DB::transaction(function () use ($kunjungan, $file, $jenis, $path, $mime, $ukuran, $sumber): BerkasKunjungan {
                $berkas = BerkasKunjungan::create([
                    'kunjungan_id' => $kunjungan->getKey(),
                    'jenis' => $jenis,
                    'nama_asli' => Str::limit(basename($file->getClientOriginalName()), 190, ''),
                    'path' => $path,
                    'mime' => $mime,
                    'ukuran' => $ukuran,
                    'sha256' => hash_file('sha256', $sumber),
                    'status_pindai' => BerkasKunjungan::MENUNGGU,
                ]);

                $this->audit->catat('unggah_berkas', $berkas, null, $berkas->getAttributes());
                PindaiBerkasKunjunganJob::dispatch($berkas->getKey())->onQueue('kunjungan-notifikasi')->afterCommit();

                return $berkas;
            });
        } catch (Throwable $e) {
            $disk->delete($path);

            throw $e;
        }
    }

    /** Tautan unduh sementara. Login, Policy, dan audit tetap diperiksa saat dibuka. */
    public function tautan(BerkasKunjungan $berkas): string
    {
        return URL::temporarySignedRoute(
            'admin.kunjungan.berkas',
            now()->addMinutes(config('kunjungan.tautan_menit')),
            ['berkas' => $berkas->getKey()]
        );
    }
}
