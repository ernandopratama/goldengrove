<?php

namespace App\Support\Ui;

/** Pecahan tersimpan (0.05) <-> persen tampil (5). Maksimal 2 desimal persen = 4 desimal pecahan. */
final class Percent
{
    /** Nilai untuk kolom input persen: "5", "7.5"; kosong bila null. */
    public static function input(mixed $fraction): string
    {
        return $fraction === null ? '' : self::trim((float) $fraction * 100);
    }

    /** Teks tampil: "5%". */
    public static function format(mixed $fraction): string
    {
        return $fraction === null ? '–' : self::trim((float) $fraction * 100).'%';
    }

    private static function trim(float $percent): string
    {
        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.');
    }
}
