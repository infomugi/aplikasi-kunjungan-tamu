<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu artikel hasil sinkron yang masih berada di tabel penampungan.
 *
 * Naskah asli (`judul_asli`/`isi_asli`) tidak pernah ditimpa. Hasil rewrite
 * AI disimpan terpisah di `judul_hasil`/`isi_hasil` beserta snapshot
 * `sebelum_rewrite`/`sesudah_rewrite`.
 */
class BeritaSinkronItem extends ModelDasar
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DRAFT = 'draft';
    public const STATUS_TERBIT = 'terbit';
    public const STATUS_DITOLAK = 'ditolak';

    public const REWRITE_NONAKTIF = 'nonaktif';
    public const REWRITE_DIJADWALKAN = 'dijadwalkan';
    public const REWRITE_DILEWATI = 'dilewati';
    public const REWRITE_BERHASIL = 'berhasil';
    public const REWRITE_GAGAL = 'gagal';

    protected $table = 'berita_sinkron_item';

    protected $casts = [
        'sebelum_rewrite' => 'array',
        'sesudah_rewrite' => 'array',
        'tag' => 'array',
        'bersih' => 'boolean',
        'char_sebelum_bersih' => 'integer',
        'char_sesudah_bersih' => 'integer',
        'skor_sentimen' => 'float',
        'tanggal_sumber' => 'datetime',
        'dipromosikan_pada' => 'datetime',
        'dipublikasikan_pada' => 'datetime',
        'dibuat_pada' => 'datetime',
        'diperbarui_pada' => 'datetime',
    ];

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(BeritaSumber::class, 'berita_sumber_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(BeritaSinkronBatch::class, 'berita_sinkron_batch_id');
    }

    public function berita(): BelongsTo
    {
        return $this->belongsTo(Berita::class, 'media_berita_id')->withTrashed();
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status && $status !== 'Semua' ? $query->where('status', $status) : $query;
    }

    public function scopeUntukSumber(Builder $query, ?string $sumberId): Builder
    {
        return $sumberId && $sumberId !== 'Semua' ? $query->where('berita_sumber_id', $sumberId) : $query;
    }

    /** Filter bulan pembuatan penampungan berdasarkan format `YYYY-MM` (WIB). */
    public function scopeBulan(Builder $query, ?string $bulan): Builder
    {
        if ($bulan === null || preg_match('/^\d{4}-\d{2}$/', $bulan) !== 1) {
            return $query;
        }

        $mulai = \Illuminate\Support\Carbon::createFromFormat('Y-m-d H:i:s', $bulan . '-01 00:00:00', 'Asia/Jakarta')
            ->utc();

        return $query->whereBetween('dibuat_pada', [$mulai, $mulai->copy()->endOfMonth()]);
    }

    public function sudahDipromosikan(): bool
    {
        return trim((string) ($this->media_berita_id ?? '')) !== '';
    }

    public function bisaDipromosikan(): bool
    {
        return $this->status === self::STATUS_MENUNGGU && ! $this->sudahDipromosikan();
    }

    public function rewriteBerhasil(): bool
    {
        return $this->status_rewrite === self::REWRITE_BERHASIL;
    }

    /** Judul final: hasil rewrite bila berhasil, selain itu naskah asli. */
    public function getJudulTampilAttribute(): string
    {
        $hasil = trim((string) ($this->judul_hasil ?? ''));

        if ($this->rewriteBerhasil() && $hasil !== '') {
            return $hasil;
        }

        return (string) $this->judul_asli;
    }

    /** Isi final: hasil rewrite bila berhasil, selain itu naskah asli. */
    public function getIsiTampilAttribute(): string
    {
        $hasil = trim((string) ($this->isi_hasil ?? ''));

        if ($this->rewriteBerhasil() && $hasil !== '') {
            return $hasil;
        }

        return (string) $this->isi_asli;
    }

    /**
     * Bahan penyaring jejak media: nama/hostname sumber ini dipakai untuk
     * membuang merek portal asal dari hasil rewrite.
     *
     * @return list<string>
     */
    public function jejakMediaKonteks(): array
    {
        $sumber = $this->sumber;

        return array_values(array_filter([
            trim((string) ($this->sumber_nama ?? '')),
            trim((string) ($this->nama_penerbit ?? '')),
            trim((string) ($this->url_sumber ?? '')),
            trim((string) ($sumber?->nama ?? '')),
            trim((string) ($sumber?->nama_penerbit ?? '')),
            $sumber !== null ? $sumber->baseUrlEfektif() : '',
        ], fn (string $nilai): bool => $nilai !== ''));
    }

    /** @return Attribute<string,never> */
    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn (): string => match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_TERBIT => 'Terbit',
            self::STATUS_DITOLAK => 'Ditolak',
            default => 'Menunggu',
        });
    }
}