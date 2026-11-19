<?php

namespace App\Domain\Display;

/**
 * Nama pemain untuk layar TV publik (D-029): nama depan + inisial kata terakhir, mis. "Budi S.".
 * Format ini asumsi A-014 (belum dikonfirmasi pemilik); ubah di satu tempat ini bila keputusannya lain.
 */
final class TvName
{
    public static function format(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);

        if (! $words) {
            return '';
        }
        if (count($words) === 1) {
            return $words[0];
        }

        return $words[0].' '.mb_strtoupper(mb_substr(end($words), 0, 1)).'.';
    }
}
