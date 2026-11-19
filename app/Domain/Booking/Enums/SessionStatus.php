<?php

namespace App\Domain\Booking\Enums;

use App\Support\Ui\HasBadge;

enum SessionStatus: string implements HasBadge
{
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rescheduled = 'rescheduled';

    /** Sesi yang masih dihitung (bukan dibatalkan atau dipindah jadwal). */
    public function isActive(): bool
    {
        return ! in_array($this, [self::Cancelled, self::Rescheduled], true);
    }

    public function label(): string
    {
        return __('status.session.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Scheduled => 'info',
            self::Completed => 'success',
            self::Cancelled => 'danger',
            self::Rescheduled => 'neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Scheduled => 'calendar',
            self::Completed => 'circle-check',
            self::Cancelled => 'circle-x',
            self::Rescheduled => 'refresh-cw',
        };
    }
}
