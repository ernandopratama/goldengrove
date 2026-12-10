<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class RecurringRule extends Model
{
    use HasUlids;

    protected $fillable = ['customer_id', 'class_type_id', 'coach_id', 'court_id', 'weekday', 'start_time', 'end_time', 'participants', 'participant_count', 'use_ballboy', 'valid_from', 'valid_to', 'notes', 'active', 'conflicts', 'created_by'];

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'participants' => 'array', 'participant_count' => 'integer', 'use_ballboy' => 'boolean', 'active' => 'boolean', 'conflicts' => 'integer'];
    }
}
