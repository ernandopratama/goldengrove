<?php

namespace App\Models;

class ClassPrice extends MasterRecord
{
    protected $table = 'class_prices';

    protected $fillable = ['id', 'class_type_id', 'coach_id', 'price_per_participant', 'valid_from', 'valid_to'];

    protected function casts(): array
    {
        return ['price_per_participant' => 'integer'];
    }
}
