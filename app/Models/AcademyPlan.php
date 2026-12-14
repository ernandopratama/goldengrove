<?php

namespace App\Models;

class AcademyPlan extends MasterRecord
{
    protected $table = 'academy_plans';

    protected $fillable = ['id', 'name', 'sessions_per_month', 'standard_price', 'duration_months', 'is_active'];

    protected function casts(): array
    {
        return ['sessions_per_month' => 'integer', 'standard_price' => 'integer', 'duration_months' => 'integer', 'is_active' => 'boolean'];
    }
}
