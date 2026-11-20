<?php

namespace App\Domain\MasterData\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Court extends Model
{
    use SoftDeletes;

    protected $table = 'courts';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_off_court' => 'boolean', 'is_active' => 'boolean'];
    }
}
