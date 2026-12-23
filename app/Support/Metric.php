<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Indikator pilot (PRD bab 11). Penolakan yang benar, gangguan jaringan, dan kegagalan sistem dicatat terpisah. */
class Metric
{
    public static function log(string $name, string $outcome, ?string $reason = null): void
    {
        DB::table('metric_events')->insert([
            'name' => $name, 'outcome' => $outcome, 'reason' => $reason ? mb_substr($reason, 0, 60) : null, 'created_at' => now(),
        ]);
    }
}
