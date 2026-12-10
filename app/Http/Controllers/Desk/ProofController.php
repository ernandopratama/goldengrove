<?php

namespace App\Http\Controllers\Desk;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bukti transfer: disimpan di luar `public`, nama dibuat server, hanya dibaca akses penuh (SR-18). */
class ProofController extends Controller
{
    public const PATH_PATTERN = '#^payment-proofs/\d{4}/\d{2}/[0-9a-z]{26}\.(jpg|png|webp)$#';

    public function store(Request $request): JsonResponse
    {
        $file = $request->validate(['file' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120']])['file'];
        $extension = ['image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()] ?? 'jpg';
        $path = $file->storeAs('payment-proofs/'.today()->format('Y/m'), strtolower((string) Str::ulid()).'.'.$extension, 'local');

        return response()->json(['path' => Str::after($path, 'payment-proofs/')]);
    }

    public function show(string $path): StreamedResponse
    {
        $full = 'payment-proofs/'.$path;
        abort_unless(preg_match(self::PATH_PATTERN, $full) === 1 && Storage::disk('local')->exists($full), 404);

        return Storage::disk('local')->response($full, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
