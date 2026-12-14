<?php

namespace App\Domain\Staff\Enums;

enum DeskRole: string
{
    case Admin = 'admin';
    case Finance = 'finance';
    case FrontOffice = 'front_office';
    case Owner = 'owner';
    case Manager = 'manager';

    /** Akses penuh: semua peran selain front office (mengikuti fn_desk_full di v6). */
    public function hasFullAccess(): bool
    {
        return $this !== self::FrontOffice;
    }
}
