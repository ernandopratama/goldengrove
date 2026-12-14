<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class CustomerCredit extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['customer_id', 'amount', 'kind', 'note', 'session_id', 'created_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'created_at' => 'datetime'];
    }
}
