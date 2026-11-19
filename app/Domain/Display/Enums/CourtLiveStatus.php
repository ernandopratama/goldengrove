<?php

namespace App\Domain\Display\Enums;

use App\Support\Ui\HasBadge;

enum CourtLiveStatus: string implements HasBadge
{
    case Available = 'available';
    case Booked = 'booked';
    case Closed = 'closed';

    public function label(): string
    {
        return __('status.court.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Booked => 'info',
            self::Closed => 'neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Available => 'circle-check',
            self::Booked => 'calendar',
            self::Closed => 'lock',
        };
    }
}
