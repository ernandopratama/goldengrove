<?php

namespace App\Support\Demo;

/**
 * Prototipe /dev tidak memakai session, jadi pilihan bahasa dan tema dibawa lewat query di setiap tautan.
 */
final class PrototypeQuery
{
    /** @return array<string, string> hanya lang/theme yang berupa string */
    public static function keep(): array
    {
        return array_filter(request()->only(['lang', 'theme']), 'is_string');
    }
}
