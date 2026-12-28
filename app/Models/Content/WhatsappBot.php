<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappBot extends ModelDasar
{
    protected $table = 'portal_wa_bot';

    public const TIPE_LAPORAN = 'laporan';
    public const TIPE_BERITA = 'berita';
    public const TIPE_SIARAN = 'siaran';
    public const TIPE_MARKETING = 'marketing';

    public const KUNCI_LAPOR = 'lapor';
    public const KUNCI_BERITA = 'berita';
    public const KUNCI_SIARAN = 'siaran';

    protected $casts = [
        'aktif' => 'boolean',
        'maks_riwayat' => 'integer',
        'timeout_jam' => 'integer',
        'urutan' => 'integer',
    ];

    public function chats(): HasMany
    {
        return $this->hasMany(WhatsappChat::class, 'bot_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function adalahBerita(): bool
    {
        return $this->tipe === self::TIPE_BERITA;
    }

    public function adalahLaporan(): bool
    {
        return $this->tipe === self::TIPE_LAPORAN;
    }

    public function adalahSiaran(): bool
    {
        return $this->tipe === self::TIPE_SIARAN;
    }

    public function adalahMarketing(): bool { return $this->tipe === self::TIPE_MARKETING; }

    public function labelTipe(): string
    {
        return match ($this->tipe) {
            self::TIPE_BERITA => 'Berita (5W+1H)',
            self::TIPE_SIARAN => 'Siaran Pers',
            self::TIPE_MARKETING => 'Marketing Publikasi',
            default => 'Laporan Warga',
        };
    }

    /**
     * Daftar tipe bot yang dikenali aplikasi.
     *
     * @return array<int, string>
     */
    public static function daftarTipe(): array
    {
        return [self::TIPE_LAPORAN, self::TIPE_BERITA, self::TIPE_SIARAN, self::TIPE_MARKETING];
    }

    /**
     * Kunci bawaan tiap tipe bot.
     */
    public static function kunciBawaan(string $tipe): string
    {
        return match ($tipe) {
            self::TIPE_BERITA => self::KUNCI_BERITA,
            self::TIPE_SIARAN => self::KUNCI_SIARAN,
            self::TIPE_MARKETING => 'marketing',
            default => self::KUNCI_LAPOR,
        };
    }

    /**
     * Definisi bot bawaan dari config.
     *
     * @return array<string, mixed>
     */
    public static function bawaan(string $tipe = self::TIPE_LAPORAN): array
    {
        $tipe = in_array($tipe, self::daftarTipe(), true) ? $tipe : self::TIPE_LAPORAN;
        $data = config('whatsapp_bot.bawaan.' . $tipe, []);

        return is_array($data) ? $data : [];
    }

    /**
     * Pastikan bot bawaan tersedia (dipakai halaman pengaturan).
     */
    public static function pastikanBawaan(): void
    {
        foreach (self::daftarTipe() as $tipe) {
            $bawaan = static::bawaan($tipe);
            $kunci = trim((string) ($bawaan['kunci'] ?? self::kunciBawaan($tipe)));

            if ($kunci === '') {
                continue;
            }

            static::firstOrCreate(
                ['kunci' => $kunci],
                [
                    'nama' => (string) ($bawaan['nama'] ?? ('Bot ' . ucfirst($tipe))),
                    'tipe' => $tipe,
                    'aktif' => (bool) ($bawaan['aktif'] ?? true),
                    'kata_pemicu' => (string) ($bawaan['kata_pemicu'] ?? $kunci),
                    'sapaan' => (string) ($bawaan['sapaan'] ?? ''),
                    'system_prompt' => (string) ($bawaan['system_prompt'] ?? ''),
                    'model_chat' => null,
                    'model_resume' => null,
                    'maks_riwayat' => 16,
                    'timeout_jam' => 24,
                    'urutan' => (int) ($bawaan['urutan'] ?? 0),
                ]
            );
        }
    }
}
