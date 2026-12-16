<?php

namespace App\Models;

use App\Domain\Booking\SessionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** `session_date`, `start_time`, `end_time` sengaja tetap string (YYYY-MM-DD, HH:MM:SS). */
class BookingSession extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'booking_id', 'session_date', 'start_time', 'end_time', 'court_id', 'coach_id', 'ballboy_id', 'package_id', 'needs_ballboy', 'status',
        'participant_count', 'court_fee_list', 'coaching_fee_list', 'court_discount_pct', 'coaching_discount_pct',
        'court_fee_net', 'coaching_fee_net', 'addon_total', 'coach_commission', 'ballboy_commission', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => SessionStatus::class,
            'needs_ballboy' => 'boolean',
            'participant_count' => 'integer',
            'court_discount_pct' => 'float',
            'coaching_discount_pct' => 'float',
            'court_fee_list' => 'integer',
            'coaching_fee_list' => 'integer',
            'court_fee_net' => 'integer',
            'coaching_fee_net' => 'integer',
            'addon_total' => 'integer',
            'coach_commission' => 'integer',
            'ballboy_commission' => 'integer',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsToMany<Customer, $this> */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'booking_session_customer');
    }
}
