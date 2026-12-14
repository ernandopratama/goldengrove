<?php

namespace App\Models;

class ClassType extends MasterRecord
{
    protected $table = 'class_types';

    protected $fillable = ['id', 'name', 'category', 'max_participants', 'default_duration_min', 'uses_coach', 'price_basis', 'allow_coach_flat_price', 'court_included', 'is_active'];

    protected function casts(): array
    {
        return ['max_participants' => 'integer', 'default_duration_min' => 'integer', 'uses_coach' => 'boolean', 'allow_coach_flat_price' => 'boolean', 'court_included' => 'boolean', 'is_active' => 'boolean'];
    }
}
