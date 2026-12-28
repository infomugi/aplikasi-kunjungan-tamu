<?php
namespace App\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Services\Marketing\MarketingState;
use App\Services\WhatsappMarketingAiService;
class BalasMarketingAiJob implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;

    // Dibuat lebih pendek dari retry_after koneksi `marketing` (180 s) dan sama
    // dengan `--timeout` worker (60 s): pemrosesan AI maksimal satu percobaan
    // HTTP (OpenRouter 12–30 s), jadi job tidak pernah di-kill saat permintaan
    // masih berjalan dan ditugaskan ulang (bayaran ganda).
    public int $timeout = 60;
    public function __construct(public string $pesanMasukId, public int $versiKonteks) { $this->onConnection('marketing')->onQueue('marketing-ai'); }
    public function handle(WhatsappMarketingAiService $service): void
    {
        MarketingState::tulis(MarketingState::DENYUT_PEKERJA);
        MarketingState::tulis('marketing.worker.ai');
        $service->reply($this->pesanMasukId, $this->versiKonteks);
    }
    public function failed(?\Throwable $e): void
    {
        $message = \App\Models\Content\WhatsappPesan::find($this->pesanMasukId);
        $p = $message ? \App\Models\Marketing\Penerima::where('chat_id',$message->chat_id)->first() : null;
        if ($p && $p->versi_konteks === $this->versiKonteks) app(\App\Services\WhatsappMarketingService::class)->handover($p->id,false,'Pemrosesan AI terhenti; perlu admin.');
    }
}
