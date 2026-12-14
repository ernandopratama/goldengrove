<?php

namespace App\Domain\Booking;

use App\Models\BallboyShift;
use App\Models\BookingSession;
use App\Models\StaffMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Shift ball boy: satu shift per orang per hari. */
class ShiftService
{
    public function __construct(private BookingService $bookings) {}

    /** @param list<string> $dates  tanpa $start berarti libur */
    public function set(string $staffId, array $dates, ?string $start, ?string $end): void
    {
        DB::transaction(function () use ($staffId, $dates, $start, $end) {
            BallboyShift::where('staff_id', $staffId)->whereIn('shift_date', $dates)->delete();

            if ($start !== null) {
                foreach (array_unique($dates) as $date) {
                    BallboyShift::create(['staff_id' => $staffId, 'shift_date' => $date, 'start_time' => $start.':00', 'end_time' => $end.':00']);
                }
            }
        });
    }

    /** Salin seminggu; hari yang sudah punya shift tidak ditimpa. */
    public function copyWeek(string $from, string $to): int
    {
        return DB::transaction(function () use ($from, $to) {
            $copied = 0;

            for ($i = 0; $i < 7; $i++) {
                $target = Carbon::parse($to)->addDays($i)->toDateString();

                foreach (BallboyShift::where('shift_date', Carbon::parse($from)->addDays($i)->toDateString())->get() as $shift) {
                    if (! BallboyShift::where('staff_id', $shift->staff_id)->where('shift_date', $target)->exists()) {
                        BallboyShift::create(['shift_date' => $target] + $shift->only(['staff_id', 'start_time', 'end_time']));
                        $copied++;
                    }
                }
            }

            return $copied;
        });
    }

    /** Bagikan ball boy yang shiftnya mencakup sesi dan belum dipakai di jam itu. */
    public function assign(string $from, string $to): int
    {
        return DB::transaction(function () use ($from, $to) {
            StaffMember::where('role', 'ballboy')->orderBy('id')->lockForUpdate()->get();
            $sessions = BookingSession::whereBetween('session_date', [$from, $to])
                ->where('status', SessionStatus::Scheduled)->where('needs_ballboy', true)->whereNull('ballboy_id')
                ->orderBy('session_date')->orderBy('start_time')->get();
            $assigned = 0;

            foreach ($sessions as $session) {
                $busy = BookingSession::where('session_date', $session->session_date)
                    ->whereIn('status', SessionStatus::occupying())->whereNotNull('ballboy_id')
                    ->where('start_time', '<', $session->end_time)->where('end_time', '>', $session->start_time)
                    ->pluck('ballboy_id');
                $shift = BallboyShift::where('shift_date', $session->session_date)
                    ->where('start_time', '<=', $session->start_time)->where('end_time', '>=', $session->end_time)
                    ->whereNotIn('staff_id', $busy)
                    ->orderBy('start_time')->orderBy('staff_id')->first();

                if ($shift !== null) {
                    $this->bookings->setBallboy($session, $shift->staff_id);
                    $assigned++;
                }
            }

            return $assigned;
        });
    }
}
