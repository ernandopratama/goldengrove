<?php

namespace App\Support\Ui;

/**
 * Warna court berasal dari master data (FR-07) dan masuk ke atribut style. Hanya hex #RRGGBB yang lolos,
 * selain itu jatuh ke warna netral, agar nilai seperti "red;background:url(...)" tidak menyuntik CSS.
 */
final class CourtColor
{
    public const FALLBACK = '#5B6B60';

    public static function safe(mixed $color): string
    {
        return is_string($color) && preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : self::FALLBACK;
    }
}
