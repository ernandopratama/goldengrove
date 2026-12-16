<?php

namespace App\Models;

use App\Domain\Booking\SessionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/** Paket sesi coaching. `expires_on` sengaja tetap string (YYYY-MM-DD), seperti tanggal sesi. */
class Package extends Model
{
    use HasUlids;

    protected $fillable = ['customer_id', 'name', 'total_sessions', 'expires_on', 'created_by'];

    protected function casts(): array
    {
        return ['total_sessions' => 'integer'];
    }

    /** Sesi yang memotong kuota: batal dan reschedule mengembalikannya, no show tidak (D-050). */
    public static function consumes(SessionStatus $status): bool
    {
        return ! in_array($status, [SessionStatus::Cancelled, SessionStatus::Rescheduled], true);
    }

    /** @return Builder<BookingSession> */
    public static function usingSessions(): Builder
    {
        return BookingSession::whereNotNull('package_id')
            ->whereNotIn('status', [SessionStatus::Cancelled->value, SessionStatus::Rescheduled->value]);
    }

    public function remaining(): int
    {
        return $this->total_sessions - self::usingSessions()->where('package_id', $this->id)->count();
    }
}
