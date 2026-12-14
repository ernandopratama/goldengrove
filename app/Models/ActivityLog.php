<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Jejak aksi staf (SR-19). Hanya ditambah, tidak pernah diubah. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    // Isi kunci ini tidak disimpan, hanya ditandai pernah dikirim (SR-20).
    private const HIDDEN = '/phone|whatsapp|message|notes|body|value|code|password|token|bank/i';

    protected $fillable = ['desk_code_id', 'actor', 'action', 'subject_id', 'changes', 'ip'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    /** @param array<array-key, mixed> $changes */
    public static function record(string $action, ?string $subjectId = null, array $changes = [], ?string $actor = null): self
    {
        $staff = Auth::guard('desk')->user();

        return self::create([
            'desk_code_id' => $staff?->getKey(),
            'actor' => $actor ?? $staff?->name,
            'action' => $action,
            'subject_id' => $subjectId,
            'changes' => self::redact($changes) ?: null,
            'ip' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private static function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::HIDDEN, $key) === 1) {
                $data[$key] = true;
            } elseif (is_array($value)) {
                $data[$key] = self::redact($value);
            } elseif (is_string($value)) {
                // Nomor HP yang terselip di isian bebas (nama, referensi).
                $data[$key] = preg_replace('/(?<![\w-])(?:\+?62|0)[\s.-]?8(?:[\s.-]?\d){7,}/', '[nomor]', $value);
            }
        }

        return $data;
    }
}
