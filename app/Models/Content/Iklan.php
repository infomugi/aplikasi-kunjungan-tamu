<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use App\Services\StorageService;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Iklan extends ModelDasar
{
    use SoftDeletes;

    const DELETED_AT = 'dihapus_pada';

    protected $table = 'media_iklan';

    // Sumber materi iklan: banner internal milik admin atau kode jaringan.
    const SUMBER_BANNER = 'banner';
    const SUMBER_KODE = 'kode';

    protected $casts = [
        'status_aktif' => 'boolean',
        'prioritas' => 'integer',
        'bobot' => 'integer',
        'batas_impresi' => 'integer',
        'impresi_total' => 'integer',
        'klik_total' => 'integer',
        'tanggal_mulai' => 'datetime',
        'tanggal_selesai' => 'datetime',
    ];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(IklanSlot::class, 'slot_id');
    }

    public function statistik(): HasMany
    {
        return $this->hasMany(IklanStatistik::class, 'iklan_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', true);
    }

    /**
     * Kandidat yang layak tayang sekarang: aktif, masuk jadwal, belum kena cap impresi.
     */
    public function scopeSiapTayang($query)
    {
        $sekarang = now();

        return $query->aktif()
            ->where(function ($q) use ($sekarang) {
                $q->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', $sekarang);
            })
            ->where(function ($q) use ($sekarang) {
                $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $sekarang);
            })
            ->where(function ($q) {
                $q->whereNull('batas_impresi')->orWhereColumn('impresi_total', '<', 'batas_impresi');
            });
    }

    /**
     * Iklan untuk satu placement key: slot khusus + iklan tanpa slot (berlaku semua slot).
     */
    public function scopeUntukSlot($query, string $kunci)
    {
        $slotId = IklanSlot::where('kunci', trim($kunci))->value('id');

        return $query->where(function ($q) use ($slotId) {
            $q->whereNull('slot_id');
            if ($slotId) {
                $q->orWhere('slot_id', $slotId);
            }
        });
    }

    /**
     * URL publik gambar banner (signed URL / URL aset statis).
     */
    public function urlGambar(): ?string
    {
        if (empty($this->gambar)) {
            return null;
        }

        if (str_starts_with($this->gambar, 'http://') || str_starts_with($this->gambar, 'https://')) {
            return $this->gambar;
        }

        /** @var StorageService $storage */
        $storage = app(StorageService::class);

        return $storage->getTemporaryUrl($this->gambar, 525600) ?? $storage->getUrl($this->gambar);
    }

    /**
     * Accessor alias: $iklan->url_gambar.
     */
    public function getUrlGambarAttribute(): ?string
    {
        return $this->urlGambar();
    }

    /**
     * Material iklan siap dipakai (banner punya gambar, kode punya snippet).
     */
    public function punyaMateri(): bool
    {
        if ($this->sumber === self::SUMBER_KODE) {
            return trim((string) $this->kode_iklan) !== '';
        }

        return !empty($this->gambar);
    }

    /**
     * Rasio klik-impresi dalam persen (dibulatkan 2 desimal).
     */
    public function ctr(): float
    {
        $impresi = (int) $this->impresi_total;
        if ($impresi <= 0) {
            return 0.0;
        }

        return round(((int) $this->klik_total / $impresi) * 100, 2);
    }

    /**
     * Status jadwal tayang untuk badge UI.
     */
    public function statusJadwal(): string
    {
        $sekarang = now();

        if ($this->tanggal_mulai && $this->tanggal_mulai->gt($sekarang)) {
            return 'terjadwal';
        }

        if ($this->tanggal_selesai && $this->tanggal_selesai->lt($sekarang)) {
            return 'berakhir';
        }

        if ($this->batas_impresi && (int) $this->impresi_total >= (int) $this->batas_impresi) {
            return 'batas_tercapai';
        }

        return 'tayang';
    }
}
