<?php

namespace App\Domain\Billing\Enums;

use App\Support\Ui\HasBadge;

enum PaymentStatus: string implements HasBadge
{
    case Paid = 'paid';
    case Partial = 'partial';
    case Unpaid = 'unpaid';

    public function label(): string
    {
        return __('status.payment.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::Partial => 'warning',
            self::Unpaid => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Paid => 'circle-check',
            self::Partial => 'wallet',
            self::Unpaid => 'circle-alert',
        };
    }
}
