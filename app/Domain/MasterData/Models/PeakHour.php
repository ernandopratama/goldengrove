<?php

namespace App\Domain\MasterData\Models;

use Illuminate\Database\Eloquent\Model;

class PeakHour extends Model
{
    protected $table = 'peak_hours';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
