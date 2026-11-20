<?php

namespace App\Domain\MasterData\Models;

use Illuminate\Database\Eloquent\Model;

class CourtRate extends Model
{
    protected $table = 'court_rates';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
