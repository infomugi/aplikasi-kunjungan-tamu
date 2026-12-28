<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class StatusSistem extends ModelDasar
{
    protected $table = 'portal_marketing_status';
    protected $casts = ['nilai' => 'array'];
}
