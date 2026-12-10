<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasUlids;

    protected $fillable = ['seq', 'number', 'customer_id', 'issued_on', 'due_on', 'status', 'wa_sent_at', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['seq' => 'integer', 'wa_sent_at' => 'datetime'];
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
