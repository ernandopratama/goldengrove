<?php

namespace App\Models;

use App\Domain\Staff\Enums\DeskRole;
use Illuminate\Foundation\Auth\User as Authenticatable;

class DeskCode extends Authenticatable
{
    protected $fillable = ['name', 'role', 'code_hash', 'is_active'];

    protected $hidden = ['code_hash'];

    // Tidak ada "ingat saya": sesi staf selalu berakhir.
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['role' => DeskRole::class, 'is_active' => 'boolean'];
    }

    public static function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
