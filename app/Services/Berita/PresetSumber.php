<?php

namespace App\Services\Berita;

use App\Models\Content\BeritaSumber;

/**
 * Preset konfigurasi sumber integrasi berita yang sudah terverifikasi.
 * Nilai preset hanya mengisi form; semua field tetap dapat diubah manual.
 */
final class PresetSumber
{
    /**
     * Simanis / Infomugi — sumber publik tanpa token.
     * Endpoint parent: /api/v1/simanis/keywords
     * Endpoint detail: /api/v1/simanis/keywords/{id}/news?month=YYYY-MM&per_page=20
     */
    public const SIMANIS = [
        'jenis' => BeritaSumber::JENIS_JSON,
        'endpoint' => '/api/v1/simanis/keywords',
        'base_url' => null,
        'mode' => BeritaSumber::MODE_KEYWORD_NEWS,
        'parent_path' => '/api/v1/simanis/keywords',
        'parent_items_path' => 'data.items',
        'detail_path' => '/api/v1/simanis/keywords/{id}/news',
        'items_path' => 'data.items',
        'parent_query' => [],
        'detail_query' => ['month' => '{bulan}', 'per_page' => '20'],
        'mode_bulan' => BeritaSumber::MODE_BULAN_BERJALAN,
        'bulan_tetap' => null,
        'batas_keyword' => 5,
        'maks_halaman_per_keyword' => 1,
        'bulan_sumber_halaman' => true,
        'bersihkan_boilerplate' => true,
        'batas_per_run' => 10,
        'format_tanggal' => null,
        'url_artikel_dedup' => true,
        'auto_rewrite' => true,
        'gaya_bahasa' => 'jurnalistik',
        'mapping' => [
            'judul' => 'generated_title|title',
            'isi' => 'content',
            'ringkasan' => 'summary',
            'tanggal' => 'published_at',
            'gambar' => 'image_url',
            'gambar_credit' => 'credit|image_credit',
            'url' => 'source_url',
            'sumber_id' => 'id',
            'sumber_media' => 'source_name',
            'sentimen' => 'sentiment',
            'skor_sentimen' => 'sentiment_score',
            'nama_penerbit' => 'author',
            'tag' => ['keyword', '__parent.category'],
        ],
    ];

    /**
     * @return array<string,mixed>
     */
    public static function simanis(): array
    {
        return self::SIMANIS;
    }
}