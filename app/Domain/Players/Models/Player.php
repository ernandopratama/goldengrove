<?php

namespace App\Domain\Players\Models;

use App\Domain\MasterData\Models\Coach;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Player extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    public function aliases(): HasMany
    {
        return $this->hasMany(PlayerAlias::class);
    }

    public function mainCoach(): BelongsTo
    {
        return $this->belongsTo(Coach::class, 'main_coach_id')->withTrashed();
    }
}
