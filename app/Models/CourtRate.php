<?php

namespace App\Models;

class CourtRate extends MasterRecord
{
    protected $table = 'court_rates';

    protected $fillable = ['id', 'applies_to', 'day_type', 'band', 'start_time', 'end_time', 'price_per_hour', 'valid_from', 'valid_to', 'note'];

    protected function casts(): array
    {
        return ['price_per_hour' => 'integer'];
    }
}
