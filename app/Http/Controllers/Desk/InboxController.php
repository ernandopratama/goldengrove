<?php

namespace App\Http\Controllers\Desk;

use App\Http\Controllers\Controller;
use App\Support\ImageData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Bukti transfer yang dibagikan dari iPhone lewat Pintasan. Pengirimnya tidak punya sesi staf:
 * hanya kunci rahasia, gambar saja, dan jumlah antrean dibatasi. Isinya dibaca akses penuh.
 */
class InboxController extends Controller
{
    private const MAX_PENDING = 50;

    public function receive(Request $request): JsonResponse
    {
        $data = $request->validate(['p_key' => ['required', 'string', 'max:100'], 'p_image' => ['required', 'string', 'max:7000000']]);
        $key = $this->key();
        abort_unless($key !== null && hash_equals($key, $data['p_key']), 403);

        [$bytes, $mime, $extension] = ImageData::decode($data['p_image']);

        $this->prune();
        abort_if(DB::table('proof_inbox')->count() >= self::MAX_PENDING, 429, __('desk.inbox.full'));

        $id = strtolower((string) Str::ulid());
        $path = 'proof-inbox/'.$id.'.'.$extension;
        Storage::disk('local')->put($path, $bytes);
        DB::table('proof_inbox')->insert(['id' => $id, 'path' => $path, 'mime' => $mime, 'created_at' => now()]);

        return response()->json(true);
    }

    public function index(Request $request): JsonResponse
    {
        $this->prune();

        // Lencana di beranda hanya butuh jumlahnya, bukan gambarnya.
        if ($request->boolean('count')) {
            return response()->json(['count' => DB::table('proof_inbox')->count()]);
        }

        return response()->json(DB::table('proof_inbox')->orderByDesc('created_at')->get()->map(fn (object $item) => [
            'id' => $item->id,
            'created_at' => date(DATE_ATOM, strtotime($item->created_at)),
            'mime' => $item->mime,
            'b64' => base64_encode((string) Storage::disk('local')->get($item->path)),
        ]));
    }

    public function destroy(string $id): JsonResponse
    {
        $this->remove(DB::table('proof_inbox')->where('id', $id)->get());

        return response()->json(true);
    }

    /** Kunci yang sedang berlaku; dibuat saat pertama kali diminta. */
    public function show(): JsonResponse
    {
        return response()->json(['key' => $this->key() ?? $this->newKey()]);
    }

    public function renew(): JsonResponse
    {
        return response()->json(['key' => $this->newKey()]);
    }

    private function key(): ?string
    {
        $value = DB::table('desk_secrets')->where('name', 'inbox_key')->value('value');

        return $value === null ? null : Crypt::decryptString($value);
    }

    private function newKey(): string
    {
        $key = Str::random(40);
        DB::table('desk_secrets')->updateOrInsert(['name' => 'inbox_key'], ['value' => Crypt::encryptString($key)]);

        return $key;
    }

    private function prune(): void
    {
        $this->remove(DB::table('proof_inbox')->where('created_at', '<', now()->subDays(14))->get());
    }

    /** @param Collection<int, object> $items */
    private function remove(Collection $items): void
    {
        Storage::disk('local')->delete($items->pluck('path')->all());
        DB::table('proof_inbox')->whereIn('id', $items->pluck('id'))->delete();
    }
}
