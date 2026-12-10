<?php

namespace App\Models;

class StaffMember extends MasterRecord
{
    protected $table = 'staff';

    protected $fillable = ['id', 'name', 'role', 'phone', 'flat_session_price', 'is_active'];

    protected function casts(): array
    {
        return ['flat_session_price' => 'integer', 'is_active' => 'boolean'];
    }
}
