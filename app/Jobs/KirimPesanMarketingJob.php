<?php
namespace App\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Services\Marketing\MarketingState;
use App\Services\WhatsappMarketingService;
class KirimPesanMarketingJob implements ShouldQueue
{
    use Queueable;
    public int $tries = 1;
    public int $timeout = 30;
    public function __construct(public string $pengirimanId) { $this->onConnection('marketing')->onQueue('marketing-send'); }
    public function handle(WhatsappMarketingService $service): void
    {
        MarketingState::tulis(MarketingState::DENYUT_PEKERJA);
        MarketingState::tulis('marketing.worker.send');
        $service->send($this->pengirimanId);
    }
}
