<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasUlids;

    protected $fillable = ['code', 'full_name', 'phone', 'pricing_scheme', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
