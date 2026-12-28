<?php

namespace App\Services\Marketing;

use App\Models\Core\PengaturanSitus;
use Carbon\Carbon;

class MarketingSettings
{
    public const DEFAULTS = [
        'dispatch_aktif' => false, 'ai_aktif' => true, 'jam_mulai' => '09:00', 'jam_selesai' => '16:00',
        'kuota' => 50, 'interval' => 60, 'followup_1' => 3, 'followup_2' => 7,
        'cooldown' => 30, 'konteks_hari' => 14, 'batas_ai' => 20, 'faq' => '',
    ];

    public static function all(): array
    {
        return array_replace(self::DEFAULTS, json_decode(PengaturanSitus::ambil('marketing_config', '{}'), true) ?: []);
    }

    public static function slot($date): Carbon
    {
        $s = self::all();
        $time = Carbon::parse($date)->timezone('Asia/Jakarta');
        for ($i = 0; $i < 8; $i++) {
            $start = $time->copy()->setTimeFromTimeString($s['jam_mulai']);
            $end = $time->copy()->setTimeFromTimeString($s['jam_selesai']);
            if ($time->isWeekday() && $time->lt($end)) {
                return $time->max($start)->utc();
            }
            $time->addDay()->startOfDay();
        }

        return $time->utc();
    }
}
