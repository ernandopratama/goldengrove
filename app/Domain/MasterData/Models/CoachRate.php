<?php

namespace App\Domain\MasterData\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachRate extends Model
{
    protected $table = 'coach_rates';

    protected $guarded = [];

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class)->withTrashed();
    }
}
