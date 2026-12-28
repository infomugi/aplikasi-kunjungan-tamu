<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class BeritaRingkasResource extends JsonResource
{
    /**
     * Format waktu ke ISO8601 zona WIB (+07:00), null-safe.
     */
    protected function waktuLokal(?Carbon $waktu): ?string
    {
        return $waktu?->copy()->setTimezone('Asia/Jakarta')->toIso8601String();
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'judul' => $this->judul,
            'slug' => $this->slug,
            'ringkasan' => $this->ringkasan,
            'gambar_url' => $this->gambar_url,
            'kategori' => $this->kategori ? [
                'id' => $this->kategori->id,
                'nama_kategori' => $this->kategori->nama_kategori,
                'slug' => $this->kategori->slug,
            ] : null,
            'penulis' => $this->penulis ? [
                'id' => $this->penulis->id,
                'nama_lengkap' => $this->penulis->nama_lengkap,
            ] : null,
            'wilayah' => $this->wilayah,
            'tag' => $this->tag_list,
            'tanggal_publikasi' => $this->waktuLokal($this->tanggal_publikasi),
            'url' => route('berita.detail', $this->slug),
            'jumlah_dilihat' => (int) $this->jumlah_dilihat,
        ];
    }
}