<?php

namespace App\Services\Berita;

use App\Models\Content\Berita;
use App\Models\Content\BeritaSinkronItem;
use App\Models\Content\BeritaSumber;
use App\Models\Core\LogAktivitas;
use App\Services\WhatsappBroadcastService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Satu-satunya jalur transisi draft → published.
 *
 * Invarian:
 * - Transisi memakai UPDATE bersyarat `status_publikasi != 'published'`
 *   sehingga dua pemanggil bersamaan hanya menghasilkan satu transisi.
 * - `tanggal_publikasi` hanya diisi bila kosong; `dipublikasikan_pada`
 *   selalu diisi waktu transaksi berhasil.
 * - Broadcast WhatsApp dijalankan setelah update berhasil dan hanya bila
 *   pemanggil memintanya (service broadcast tetap mengecek sakelar global).
 */
class PublikasiBerita
{
    public function terbitkan(Berita $berita, string $asal = BeritaSumber::SUMBER_PUBLIKASI_MANUAL, bool $kirimBroadcast = true): bool
    {
        $id = (string) $berita->id;

        if ($id === '') {
            return false;
        }

        $lock = Cache::lock('publish:berita:'.$id, 60);

        if (! $lock->get()) {
            Log::info('Publikasi berita dilewati: proses lain sedang menerbitkan.', ['berita_id' => $id]);

            return false;
        }

        try {
            $sekarang = now();
            $perubahan = [
                'status_publikasi' => 'published',
                'sumber_publikasi' => $asal,
                'dipublikasikan_pada' => $sekarang,
                // Jadwal yang sudah terpakai dibersihkan agar tidak diproses ulang.
                'jadwal_publikasi_pada' => null,
                'diperbarui_pada' => $sekarang,
            ];

            if ($berita->tanggal_publikasi === null) {
                $perubahan['tanggal_publikasi'] = $sekarang;
            }

            $baris = Berita::query()
                ->whereKey($id)
                ->where('status_publikasi', '!=', 'published')
                ->update($perubahan);

            if ($baris < 1) {
                // Sudah terbit (double call / race): tidak ada transisi baru.
                return false;
            }

            $berita->forceFill($perubahan)->syncOriginal();

            // Item penampungan yang tertaut ikut berubah status: tanpa ini
            // penampungan menunjukkan `draft` padahal artikel sudah tayang.
            $this->selaraskanItemSinkron($id, BeritaSinkronItem::STATUS_TERBIT, $sekarang);

            try {
                LogAktivitas::catat(
                    jenisAksi: 'ubah',
                    namaTabel: 'media_berita',
                    idEntitas: $id,
                    dataLama: ['status_publikasi' => 'draft'],
                    dataBaru: [
                        'status_publikasi' => 'published',
                        'sumber_publikasi' => $asal,
                        'dipublikasikan_pada' => $sekarang->toDateTimeString(),
                    ]
                );
            } catch (Throwable) {
                // Audit tidak boleh menggagalkan publikasi.
            }

            if ($kirimBroadcast) {
                try {
                    app(WhatsappBroadcastService::class)->kirimOtomatis($berita);
                    Log::info('Broadcast WhatsApp otomatis disiapkan setelah publikasi.', ['berita_id' => $id, 'asal' => $asal]);
                } catch (Throwable $e) {
                    Log::warning('Gagal menyiapkan broadcast WhatsApp: '.$e->getMessage(), ['berita_id' => $id]);
                }
            } else {
                Log::info('Broadcast WhatsApp dilewati untuk publikasi ini.', ['berita_id' => $id, 'asal' => $asal]);
            }

            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * Satu-satunya jalur transisi published → draft (tarik kembali).
     *
     * Penanda publikasi (`dipublikasikan_pada`, `sumber_publikasi`) dan jadwal
     * yang belum terpakai ikut dibersihkan agar artikel tidak bisa "terbit
     * sendiri" oleh cron tanpa keputusan editor. Item penampungan tertaut
     * dikembalikan ke `draft`.
     */
    public function batalkanPublikasi(Berita $berita): bool
    {
        $id = (string) $berita->id;

        if ($id === '') {
            return false;
        }

        $sekarang = now();
        $perubahan = [
            'status_publikasi' => 'draft',
            'sumber_publikasi' => null,
            'dipublikasikan_pada' => null,
            'jadwal_publikasi_pada' => null,
            'diperbarui_pada' => $sekarang,
        ];

        $baris = Berita::query()
            ->whereKey($id)
            ->where(function ($q) {
                $q->where('status_publikasi', '!=', 'draft')
                    ->orWhereNotNull('dipublikasikan_pada');
            })
            ->update($perubahan);

        if ($baris < 1) {
            return false;
        }

        $berita->forceFill($perubahan)->syncOriginal();

        $this->selaraskanItemSinkron($id, BeritaSinkronItem::STATUS_DRAFT, null);

        try {
            LogAktivitas::catat(
                jenisAksi: 'ubah',
                namaTabel: 'media_berita',
                idEntitas: $id,
                dataLama: ['status_publikasi' => 'published'],
                dataBaru: [
                    'status_publikasi' => 'draft',
                    'sumber_publikasi' => null,
                    'dipublikasikan_pada' => null,
                ]
            );
        } catch (Throwable) {
            // Audit tidak boleh menggagalkan perubahan status.
        }

        return true;
    }

    /**
     * Sinkronkan status item penampungan yang tertaut dengan status artikel.
     * Item yang sudah ditolak editor tidak pernah ditimpa.
     */
    private function selaraskanItemSinkron(string $beritaId, string $status, ?\DateTimeInterface $dipublikasikanPada): void
    {
        try {
            BeritaSinkronItem::query()
                ->where('media_berita_id', $beritaId)
                ->where('status', '!=', BeritaSinkronItem::STATUS_DITOLAK)
                ->where(function ($q) use ($status, $dipublikasikanPada) {
                    $q->where('status', '!=', $status);
                    if ($dipublikasikanPada === null) {
                        $q->orWhereNotNull('dipublikasikan_pada');
                    }
                })
                ->update([
                    'status' => $status,
                    'dipublikasikan_pada' => $dipublikasikanPada,
                    'diperbarui_pada' => now(),
                ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Hitung & simpan jadwal publikasi untuk satu artikel draft sesuai
     * konfigurasi sumber. Mengembalikan true bila jadwal diisi.
     */
    public function jadwalkan(Berita $berita, BeritaSumber $sumber): bool
    {
        if ($berita->status_publikasi !== 'draft') {
            return false;
        }

        $jadwal = $sumber->jadwalPublikasiDari();

        try {
            Berita::query()
                ->whereKey($berita->id)
                ->where('status_publikasi', 'draft')
                ->update(['jadwal_publikasi_pada' => $jadwal]);

            $berita->jadwal_publikasi_pada = $jadwal;

            return $jadwal !== null;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Hapus jadwal tanpa mengubah status (dipakai saat sumber tidak lagi auto-publish). */
    public function batalkanJadwal(Berita $berita): void
    {
        try {
            Berita::query()
                ->whereKey($berita->id)
                ->where('status_publikasi', 'draft')
                ->update(['jadwal_publikasi_pada' => null]);

            $berita->jadwal_publikasi_pada = null;
        } catch (Throwable) {
            // Abaikan.
        }
    }
}
