<?php

namespace App\Observers;

use App\Models\Content\Iklan;
use App\Services\IklanService;
use Illuminate\Database\Eloquent\Model;

/**
 * Invalidate cache resolusi iklan setiap data iklan berubah.
 */
class IklanObserver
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

    /**
     * Flush prefix iklan:* (dan kandidat milik slot terkait).
     */
    protected function flush(Model $model): void
    {
        if (!$model instanceof Iklan) {
            return;
        }

        try {
            $this->layanan ??= app(IklanService::class);
            $this->layanan->flushCache($model->slot?->kunci);
        } catch (\Throwable $e) {
            // Kegagalan cache tidak boleh membatalkan penyimpanan data.
        }
    }
}
