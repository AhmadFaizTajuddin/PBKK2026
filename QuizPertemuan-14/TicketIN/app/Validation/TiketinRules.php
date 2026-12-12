<?php

namespace App\Validation;

class TiketinRules
{
    /** Tanggal (Y-m-d) tidak boleh di masa lalu. */
    public function after_today_or_today(?string $str): bool
    {
        return $str !== null && strtotime($str) !== false && date('Y-m-d', strtotime($str)) >= date('Y-m-d');
    }
}
