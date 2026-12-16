<?php

namespace App\Support;

/** Gambar kiriman tanpa sesi staf (base64): isi berkasnya yang diperiksa, bukan nama atau header. */
class ImageData
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @return array{0: string, 1: string, 2: string} isi, mime, ekstensi; 422 bila bukan gambar */
    public static function decode(string $base64): array
    {
        $bytes = base64_decode((string) preg_replace('/^data:[^,]*,|\s+/', '', $base64), true);
        $mime = $bytes === false ? null : (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        abort_unless(isset(self::TYPES[$mime]) && strlen($bytes) <= self::MAX_BYTES, 422, __('desk.inbox.not_image'));

        return [$bytes, $mime, self::TYPES[$mime]];
    }
}
