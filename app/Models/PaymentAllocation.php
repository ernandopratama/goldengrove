<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PaymentAllocation extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['payment_id', 'session_id', 'enrollment_id', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
