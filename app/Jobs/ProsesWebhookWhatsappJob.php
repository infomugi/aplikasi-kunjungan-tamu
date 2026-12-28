<?php
namespace App\Jobs;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Services\Marketing\WebhookInboxService;
class ProsesWebhookWhatsappJob implements ShouldQueue
{
    use Queueable;
    public int $tries = 5;

    // Lebih pendek dari retry_after koneksi `marketing` (180 s) dan dari timeout
    // worker di docker/supervisord.conf (60 s) agar event tidak diproses ganda.
    public int $timeout = 60;
    public function backoff(): array { return [30, 120, 300, 600, 900]; }
    public function __construct(public string $inboxId) { $this->onConnection('marketing')->onQueue('wa-webhook'); }
    public function handle(WebhookInboxService $service): void { $service->process($this->inboxId, true); }
}
