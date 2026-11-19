<?php

namespace App\Domain\Players\Enums;

use App\Support\Ui\HasBadge;

enum PlayerActivityStatus: string implements HasBadge
{
    case Active = 'active';
    case Returning = 'returning';
    case Inactive = 'inactive';
    case Dormant = 'dormant';

    public function label(): string
    {
        return __('status.player.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Returning => 'warning',
            self::Inactive => 'danger',
            self::Dormant => 'neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Active => 'circle-check',
            self::Returning => 'refresh-cw',
            self::Inactive => 'circle-alert',
            self::Dormant => 'clock',
        };
    }
}
