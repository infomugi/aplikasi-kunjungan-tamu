<?php

namespace App\Models\Marketing;

use App\Models\Core\ModelDasar;

class WebhookInbox extends ModelDasar
{
    protected $table = 'portal_wa_webhook_inbox';
    protected $casts = ['payload'=>'array', 'lease_sampai'=>'datetime', 'diproses_pada'=>'datetime'];
    
}
