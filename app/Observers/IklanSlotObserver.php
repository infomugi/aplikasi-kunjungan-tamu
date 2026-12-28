<?php

namespace App\Observers;

use App\Models\Content\IklanSlot;
use App\Services\IklanService;
use Illuminate\Database\Eloquent\Model;

/**
 * Invalidate cache saat konfigurasi slot/placement key berubah.
 */
class IklanSlotObserver
{
    protected ?IklanService $layanan = null;

    public function created(Model $model): void
    {
        $this->flush($model);
    }

    public function updated(Model $model): void
    {
        $this->flush($model);
    }

    public function deleted(Model $model): void
    {
        $this->flush($model);
    }

    public function restored(Model $model): void
    {
        $this->flush($model);
    }

    protected function flush(Model $model): void
    {
        if (!$model instanceof IklanSlot) {
            return;
        }

        try {
            $this->layanan ??= app(IklanService::class);
            $this->layanan->flushCache($model->kunci);
        } catch (\Throwable $e) {
            // Silence
        }
    }
}
