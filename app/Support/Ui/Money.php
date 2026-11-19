<?php

namespace App\Support\Ui;

use Illuminate\Support\Number;

/** Format Rupiah mengikuti locale aktif (NFR-07): id "Rp 1.234.567", en "IDR 1,234,567". Uang = integer (NFR-05). */
final class Money
{
    public static function format(int $rupiah): string
    {
        return Number::currency($rupiah, 'IDR', app()->getLocale(), 0);
    }
}
