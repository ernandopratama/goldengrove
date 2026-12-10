<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasUlids;

    protected $fillable = ['code', 'customer_id', 'class_type_id', 'channel', 'pricing_scheme', 'discount_reason_id', 'notes', 'rule_id', 'created_by'];

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<ClassType, $this> */
    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class);
    }

    /** @return HasMany<BookingSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(BookingSession::class);
    }
}
