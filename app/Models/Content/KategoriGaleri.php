<?php

namespace App\Models\Content;

use App\Models\Core\ModelDasar;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriGaleri extends ModelDasar
{
    protected $table = 'media_kategori_galeri';

    public function album(): HasMany
    {
        return $this->hasMany(GaleriAlbum::class, 'kategori_id');
    }
}
