<?php

namespace App\Models\Kunjungan;

use App\Models\Core\ModelDasar;
use App\Models\Core\Pengguna;
use App\Support\Kunjungan\AksesKunjungan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kunjungan extends ModelDasar
{
    protected $table = 'kunjungan';

    public const STATUS = [
        'DIAJUKAN' => 'Diajukan',
        'PERLU_PERBAIKAN' => 'Perlu perbaikan',
        'TERVERIFIKASI' => 'Menunggu disposisi',
        'DIDISPOSISI' => 'Diproses OPD',
        'DIJADWALKAN' => 'Dijadwalkan',
        'BERLANGSUNG' => 'Berlangsung',
        'MENUNGGU_LAPORAN' => 'Menunggu laporan',
        'SELESAI' => 'Selesai',
        'DITOLAK' => 'Ditolak',
        'DIBATALKAN' => 'Dibatalkan',
        'TIDAK_HADIR' => 'Tidak hadir',
    ];

    public const STATUS_AKHIR = ['SELESAI', 'DITOLAK', 'DIBATALKAN', 'TIDAK_HADIR'];

    public const TERJADWAL = 'terjadwal';
    public const LANGSUNG = 'langsung';

    protected $casts = [
        'jumlah_rencana' => 'integer',
        'jumlah_hadir' => 'integer',
        'versi' => 'integer',
        'disetujui_pada' => 'datetime',
        'status_sejak' => 'datetime',
    ];

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(InstansiAsal::class, 'instansi_id');
    }

    public function unitBidang(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_bidang_id');
    }

    public function kontak(): HasMany
    {
        return $this->hasMany(KontakTamu::class, 'kunjungan_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(BerkasKunjungan::class, 'kunjungan_id');
    }

    public function disposisi(): HasMany
    {
        return $this->hasMany(Disposisi::class, 'kunjungan_id');
    }

    public function usulanJadwal(): HasMany
    {
        return $this->hasMany(UsulanJadwal::class, 'kunjungan_id')->orderBy('pengusul', 'desc')->orderBy('urutan');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'kunjungan_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'kunjungan_id')->orderBy('dibuat_pada');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'kunjungan_id');
    }

    public function jadwalAktif(): HasOne
    {
        return $this->hasOne(Jadwal::class, 'kunjungan_id')->where('aktif', true);
    }

    public function laporan(): HasOne
    {
        return $this->hasOne(Laporan::class, 'kunjungan_id');
    }

    public function pic(): HasMany
    {
        return $this->hasMany(PicKunjungan::class, 'kunjungan_id');
    }

    /**
     * Penerima koordinator pada disposisi awal yang masih berlaku.
     */
    public function koordinator(): ?DisposisiPenerima
    {
        return DisposisiPenerima::with('unitKerja', 'disposisi')
            ->where('sebagai', DisposisiPenerima::KOORDINATOR)
            ->whereIn('status', [DisposisiPenerima::TERKIRIM, DisposisiPenerima::DITERIMA, DisposisiPenerima::SELESAI])
            ->whereHas('disposisi', fn (Builder $q) => $q->where('kunjungan_id', $this->getKey())
                ->whereNull('induk_id')->whereNotNull('dikirim_pada'))
            ->first();
    }

    public function scopePerluTindakan(Builder $query, Pengguna $pengguna): Builder
    {
        return AksesKunjungan::perluTindakan($query, $pengguna);
    }

    /**
     * Wajib dipakai di setiap query kunjungan pada panel.
     */
    public function scopeTerlihatOleh(Builder $query, Pengguna $pengguna): Builder
    {
        return AksesKunjungan::batasi($query, $pengguna);
    }
}
