<?php

namespace App\Models;

class Court extends MasterRecord
{
    protected $table = 'courts';

    protected $fillable = ['id', 'name', 'color', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }
}
