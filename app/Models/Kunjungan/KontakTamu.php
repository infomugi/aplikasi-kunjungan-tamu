<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class KontakTamu extends ModelDasar
{
    protected $table = 'kunjungan_kontak';

    protected $casts = ['telepon' => 'encrypted', 'email' => 'encrypted'];
    protected $hidden = ['telepon_hash', 'email_hash'];

    protected static function booted(): void
    {
        static::saving(function (self $kontak): void {
            $kontak->telepon_hash = self::hashTelepon($kontak->telepon);
            $kontak->email_hash = self::hashEmail($kontak->email);
        });
    }

    public static function hashTelepon(?string $telepon): ?string
    {
        $angka = preg_replace('/\D/', '', (string) $telepon);

        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        }

        return self::hmac($angka);
    }

    public static function hashEmail(?string $email): ?string
    {
        return self::hmac(mb_strtolower(trim((string) $email)));
    }

    private static function hmac(string $nilai): ?string
    {
        if ($nilai === '') {
            return null;
        }

        return hash_hmac('sha256', $nilai, self::kunciHash());
    }

    public static function kunciHash(): string
    {
        $kunci = (string) config('kunjungan.hash_key');

        if ($kunci === '') {
            if (! app()->environment('local', 'testing')) {
                throw new RuntimeException('KUNJUNGAN_HASH_KEY belum diisi.');
            }

            $kunci = 'lokal|'.config('app.key');
        }

        return $kunci;
    }

    public function kunjungan(): BelongsTo
    {
        return $this->belongsTo(Kunjungan::class, 'kunjungan_id');
    }
}
