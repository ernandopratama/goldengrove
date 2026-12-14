<?php

namespace App\Support;

/** Normalisasi nomor WhatsApp ke 62xxxxxxxxxx (BR-60). */
final class PhoneNumber
{
    /** Tampil ringkas di daftar (SR-13): "62••••7890". */
    public static function mask(string $number): string
    {
        return strlen($number) <= 6 ? $number : substr($number, 0, 2).str_repeat('•', 4).substr($number, -4);
    }

    /** Kembalikan null bila kosong atau panjangnya tidak 10–15 digit. */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 15 ? $digits : null;
    }
}
