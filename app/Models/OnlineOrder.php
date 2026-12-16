<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Status: pending (menunggu bayar Midtrans), review (bukti transfer menunggu admin), paid, rejected, expired, refund_needed. */
class OnlineOrder extends Model
{
    use HasUlids;

    public const ACTIVE = ['pending', 'review'];

    protected $fillable = ['token', 'booking_id', 'method', 'status', 'amount', 'proof_path', 'payment_url', 'expires_at', 'decided_by', 'decided_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'expires_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
