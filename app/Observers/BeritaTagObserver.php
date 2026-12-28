<?php

namespace App\Observers;

use App\Models\Content\Berita;
use App\Support\PortalData;
use Illuminate\Database\Eloquent\Model;

/**
 * Invalidate cache daftar tag portal setiap artikel terbit atau tag berubah.
 */
class BeritaTagObserver
{
    /**
     * Kolom yang menentukan isi cache: tag artikel dan status terbitnya.
     */
    private const KOLOM_TERKAIT = ['tag', 'status_publikasi'];

    public function created(Model $model): void
    {
        $this->lupa($model);
    }

    public function updated(Model $model): void
    {
        if ($model->wasChanged(self::KOLOM_TERKAIT)) {
            $this->lupa($model);
        }
    }

    public function deleted(Model $model): void
    {
        $this->lupa($model);
    }

    public function restored(Model $model): void
    {
        $this->lupa($model);
    }

    protected function lupa(Model $model): void
    {
        if (!$model instanceof Berita) {
            return;
        }

        try {
            PortalData::lupaTag();
        } catch (\Throwable) {
            // Cache yang gagal dibuang tidak boleh membatalkan penyimpanan artikel.
        }
    }
}
