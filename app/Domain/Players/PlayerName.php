<?php

namespace App\Domain\Players;

/** Normalisasi nama pemain (BR-61): trim, spasi tunggal, Title Case. */
final class PlayerName
{
    public static function normalize(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name));

        return mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');
    }

    /** Kunci pembanding tanpa memandang huruf besar/kecil dan spasi ganda. */
    public static function key(string $name): string
    {
        return mb_strtolower(self::normalize($name), 'UTF-8');
    }
}
