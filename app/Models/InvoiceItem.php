<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['invoice_id', 'session_id', 'enrollment_id', 'description', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
