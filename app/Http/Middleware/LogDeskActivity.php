<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Catat setiap aksi tulis staf yang berhasil (SR-19), satu tempat untuk semua rute `desk`.
 * shortcut: menyimpan isian permintaan, bukan nilai lama/baru; tambah diff per model bila layar log membutuhkannya.
 */
class LogDeskActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Hitung harga dan pratinjau tidak mengubah apa pun.
        if ($request->isMethodSafe() || ! $response->isSuccessful()
            || $request->routeIs('desk.quote') || $request->boolean('preview')) {
            return $response;
        }

        $subject = collect($request->route()->parameters())->first();
        $body = json_decode((string) $response->getContent(), true);
        $created = is_array($body) ? array_intersect_key($body, array_flip(['booking_id', 'invoice_id', 'session_ids'])) : [];

        // Aksinya sudah tersimpan: galat log dilaporkan, bukan dikirim ke staf agar tidak diulang.
        rescue(fn () => ActivityLog::record(
            str($request->route()->getName())->after('desk.')->value(),
            $subject === null ? null : (string) ($subject instanceof Model ? $subject->getKey() : $subject),
            $request->except('_token', '_method') + $created,
        ));

        return $response;
    }
}
