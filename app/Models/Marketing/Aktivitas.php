<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class Aktivitas extends ModelDasar
{
    protected $table = 'portal_marketing_aktivitas';
    protected $casts = ['data'=>'array'];
    
}
