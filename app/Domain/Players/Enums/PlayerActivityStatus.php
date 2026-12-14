<?php

namespace App\Domain\Players\Enums;

use App\Support\Ui\HasBadge;

enum PlayerActivityStatus: string implements HasBadge
{
    // D-049, BR-64: Baru (belum ada sesi), Active, Returning, Dormant. Kategori Inactive tidak dipakai.
    case New = 'new';
    case Active = 'active';
    case Returning = 'returning';
    case Dormant = 'dormant';

    public function label(): string
    {
        return __('status.player.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Active => 'success',
            self::Returning => 'warning',
            self::Dormant => 'neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::New => 'user',
            self::Active => 'circle-check',
            self::Returning => 'refresh-cw',
            self::Dormant => 'clock',
        };
    }
}
