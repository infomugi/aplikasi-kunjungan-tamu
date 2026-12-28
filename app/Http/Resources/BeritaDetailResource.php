<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class BeritaDetailResource extends BeritaRingkasResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'isi_konten' => $this->isi_konten,
            'isi_konten_html' => $this->isi_konten_html,
            'kutipan' => $this->kutipan,
            'keterangan_gambar' => $this->keterangan_gambar,
            'estimasi_menit_baca' => $this->estimasi_menit_baca,
            'sumber_media' => $this->sumber_media,
            'url_sumber' => $this->url_sumber,
            'diperbarui_pada' => $this->waktuLokal($this->diperbarui_pada),
        ]);
    }
}