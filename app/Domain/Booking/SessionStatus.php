<?php

namespace App\Domain\Booking;

enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case Done = 'done';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';
    case Rescheduled = 'rescheduled';

    /** Hanya status ini yang memakai court dan coach (BR-23, BR-24). */
    public function occupiesSlot(): bool
    {
        return $this === self::Scheduled || $this === self::Done;
    }

    /** @return list<string> */
    public static function occupying(): array
    {
        return [self::Scheduled->value, self::Done->value];
    }
}
