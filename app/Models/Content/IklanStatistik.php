<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Models\Core\PengaturanSitus;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

class IklanStatistik extends ModelDasar
{
    protected $table = 'media_iklan_statistik';

    /** Kunci pengaturan kelompok 'iklan' + zona cadangan. */
    public const KEY_ZONA = 'iklan_tz_pelaporan';

    public const ZONA_BAWAAN = 'Asia/Jakarta';

    protected $casts = [
        'tanggal' => 'date',
        'impresi' => 'integer',
        'klik' => 'integer',
    ];

    /**
     * Zona waktu pelaporan harian.
     *
     * Aplikasi berjalan UTC (.env: APP_TIMEZONE=UTC), jadi tanggal hari-an tanpa
     * konversi membuat permintaan 29-11 00:04 WIB tersimpan sebagai 2026-11-28
     * (bucket bergeser -7 jam). Laporan harus berbucket zona waktu pelaporan.
     */
    public static function zonaPelaporan(): string
    {
        try {
            $zona = (string) PengaturanSitus::ambil(self::KEY_ZONA, self::ZONA_BAWAAN);
        } catch (\Throwable) {
            // Tabel pengaturan belum ada / DB bermasalah: statistik tidak boleh gagal.
            return self::ZONA_BAWAAN;
        }

        return static::zonaSah($zona);
    }

    /** Hanya identifier timezone PHP yang berlaku; selain itu fallback ke bawaan. */
    public static function zonaSah(?string $zona): string
    {
        $zona = trim((string) $zona);
        if ($zona === '') {
            return self::ZONA_BAWAAN;
        }

        try {
            return in_array($zona, DateTimeZone::listIdentifiers(), true) ? $zona : self::ZONA_BAWAAN;
        } catch (\Throwable) {
            return self::ZONA_BAWAAN;
        }
    }

    /**
     * Catat satu impresi/klik secara atomik (naik 1 per hari per iklan per slot)
     * sekaligus memperbarui kolom denormalized di media_iklan.
     */
    public static function catat(?Iklan $iklan, ?IklanSlot $slot = null, string $jenis = 'impresi'): bool
    {
        if (!$iklan) {
            return false;
        }

        $jenis = in_array($jenis, ['impresi', 'klik'], true) ? $jenis : 'impresi';
        $kolomTotal = $jenis === 'klik' ? 'klik_total' : 'impresi_total';
        $tanggal = now(static::zonaPelaporan())->toDateString();
        $slotId = $slot?->id;

        $cariBaris = function () use ($iklan, $slotId, $tanggal) {
            // lockForUpdate: MySQL mengizinkan NULL duplikat pada unique index,
            // jadi kunci baris mencegah dua selisih hari yang sama membuat baris ganda.
            return static::query()
                ->where('iklan_id', $iklan->id)
                ->when($slotId, fn ($q) => $q->where('slot_id', $slotId), fn ($q) => $q->whereNull('slot_id'))
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();
        };

        try {
            DB::transaction(function () use ($iklan, $slotId, $tanggal, $jenis, $kolomTotal, $cariBaris) {
                $baris = $cariBaris();

                if ($baris) {
                    $baris->increment($jenis);
                } else {
                    try {
                        static::query()->create([
                            'iklan_id' => $iklan->id,
                            'slot_id' => $slotId,
                            'tanggal' => $tanggal,
                            $jenis => 1,
                        ]);
                    } catch (\Illuminate\Database\QueryException $tabrakan) {
                        // Dua permintaan serentak membuat baris yang sama: cukup naikkan nilainya.
                        $cariBaris()?->increment($jenis);
                    }
                }

                // Query builder (bukan model) agar observer/cache flush tidak ikut terpicu.
                Iklan::query()->whereKey($iklan->id)->increment($kolomTotal);
            });

            $iklan->{$kolomTotal} = (int) $iklan->{$kolomTotal} + 1;

            return true;
        } catch (\Throwable $e) {
            // Statistik tidak boleh menggagalkan tampilan iklan.
            return false;
        }
    }

    /**
     * Rekap agregat untuk satu iklan (impresi, klik, CTR persen).
     */
    public static function ringkasUntukIklan(Iklan $iklan): array
    {
        $impresi = (int) static::where('iklan_id', $iklan->id)->sum('impresi');
        $klik = (int) static::where('iklan_id', $iklan->id)->sum('klik');

        return [
            'impresi' => $impresi,
            'klik' => $klik,
            'ctr' => $impresi > 0 ? round($klik / $impresi * 100, 2) : 0.0,
        ];
    }
}
