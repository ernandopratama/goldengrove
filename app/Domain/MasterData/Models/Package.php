<?php

namespace App\Domain\MasterData\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use SoftDeletes;

    protected $table = 'packages';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'discount_rate' => 'decimal:4'];
    }
}
