<?php

namespace App\Domain\Booking\Enums;

use App\Support\Ui\HasBadge;

enum ApprovalStatus: string implements HasBadge
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('status.approval.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::PendingApproval => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Expired => 'neutral',
            self::Cancelled => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Draft => 'file-text',
            self::PendingApproval => 'clock',
            self::Approved => 'circle-check',
            self::Rejected => 'circle-x',
            self::Expired => 'clock',
            self::Cancelled => 'circle-x',
        };
    }
}
