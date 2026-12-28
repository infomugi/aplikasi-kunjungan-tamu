<?php

namespace App\Jobs;

use App\Models\Content\WaBroadcast;
use App\Services\WhatsappBroadcastService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class KirimBroadcastWhatsappJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public string $broadcastId)
    {
    }

    public function handle(WhatsappBroadcastService $service): void
    {
        $broadcast = WaBroadcast::find($this->broadcastId);

        if ($broadcast) {
            $service->proses($broadcast);
        }
    }
}