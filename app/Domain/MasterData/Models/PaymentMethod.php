<?php

namespace App\Domain\MasterData\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $table = 'payment_methods';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_channel' => 'boolean', 'is_active' => 'boolean'];
    }
}
