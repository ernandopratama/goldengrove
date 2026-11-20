<?php

namespace App\Domain\MasterData\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClassType extends Model
{
    use SoftDeletes;

    protected $table = 'class_types';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['uses_fixed_price' => 'boolean', 'is_active' => 'boolean'];
    }
}
