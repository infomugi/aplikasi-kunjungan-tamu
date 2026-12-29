<?php

namespace App\Services\Kunjungan;

use App\Models\Core\LogAktivitas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Audit modul kunjungan. Berbeda dari AktivitasObserver:
 *  - wajib di dalam transaksi, dan kegagalannya membatalkan perubahan datanya;
 *  - data pribadi serta isi disposisi disamarkan, karena log dibaca admin sistem.
 */
class AuditKunjungan
{
    private const SAMARAN = '[disamarkan]';

    private const RAHASIA = [
        'nama_asli', 'telepon', 'email', 'telepon_hash', 'email_hash',
        'instruksi', 'alasan', 'usulan_alasan', 'path', 'sha256',
    ];

    public function catat(string $aksi, Model $objek, ?array $lama = null, ?array $baru = null): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Audit kunjungan harus ditulis di dalam transaksi.');
        }

        LogAktivitas::create([
            'pengguna_id' => auth()->id(),
            'jenis_aksi' => Str::limit($aksi, 50, ''),
            'nama_tabel' => $objek->getTable(),
            'id_entitas' => $objek->getKey(),
            'data_lama' => $this->samarkan($lama, $objek),
            'data_baru' => $this->samarkan($baru, $objek),
            'alamat_ip' => request()->ip(),
            'agen_pengguna' => Str::limit((string) request()->userAgent(), 250, ''),
        ]);
    }

    private function samarkan(?array $data, Model $objek): ?array
    {
        if ($data === null) {
            return null;
        }

        $rahasia = $objek->getTable() === 'kunjungan_kontak' ? [...self::RAHASIA, 'nama'] : self::RAHASIA;

        foreach ($data as $kunci => $nilai) {
            if ($nilai !== null && in_array($kunci, $rahasia, true)) {
                $data[$kunci] = self::SAMARAN;
            }
        }

        return $data;
    }
}
