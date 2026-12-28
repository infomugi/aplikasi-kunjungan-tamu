<?php
namespace App\Services;

use App\Models\Marketing\Penerima;
use Illuminate\Support\Facades\{DB, Cache};

class WhatsappMarketingPublicationService
{
    public function preview(Penerima $p): array
    {
        if (!$p->kesepakatan || !$p->chat || $p->berita_id) WhatsappMarketingService::fail('Konfirmasi kesepakatan dan kumpulkan bahan sebelum membuat draf.');
        foreach (['apa','siapa','kapan','di_mana','mengapa','bagaimana'] as $field) {
            if (empty($p->chat->data_terkumpul[$field])) WhatsappMarketingService::fail('Bahan belum lengkap: '.$field);
        }
        $result = app(BeritaGeneratorService::class)->pratinjauDariChat($p->chat);
        if (!($result['success'] ?? false)) WhatsappMarketingService::fail('Pratinjau berita belum dapat dibuat.');
        return $result['pratinjau'];
    }

    public function save(string $id, array $preview): string
    {
        return DB::transaction(function () use ($id,$preview) {
            $p = Penerima::lockForUpdate()->findOrFail($id);
            if ($p->berita_id) return $p->berita_id;
            if (!$p->kesepakatan || !$p->chat) WhatsappMarketingService::fail('Kesepakatan belum dikonfirmasi.');
            $result = app(BeritaGeneratorService::class)->simpanDrafDariChat($p->chat,$preview);
            if (!($result['success'] ?? false)) WhatsappMarketingService::fail('Gagal menyimpan draf berita.');
            $berita = $result['berita'];
            $berita->update(['status_publikasi'=>'draft','jadwal_publikasi_pada'=>null]);
            $p->update(['berita_id'=>$berita->id,'tahap'=>'draf','followup_aktif'=>false]);
            $p->chat->update(['berita_id'=>$berita->id]);
            app(WhatsappMarketingService::class)->handover($p->id,false,'Draf menunggu review redaksi.');
            app(WhatsappMarketingService::class)->audit('draf_dibuat',['berita_id'=>$berita->id],penerima:$p);
            return $berita->id;
        });
    }
}
