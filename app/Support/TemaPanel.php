<?php

namespace App\Support;

use App\Models\Core\PengaturanSitus;

/**
 * Penanda tema panel admin untuk varian komponen form.
 */
class TemaPanel
{
    public static function hostinger(): bool
    {
        return PengaturanSitus::temaLayout() === 'hostinger';
    }
}
