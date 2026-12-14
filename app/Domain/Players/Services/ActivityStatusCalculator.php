<?php

namespace App\Domain\Players\Services;

use App\Domain\Players\Enums\PlayerActivityStatus;
use Carbon\CarbonInterface;

/**
 * Status keaktifan dari hari sejak kunjungan terakhir (BR-64, FR-31, D-049): Active ≤ ambang pertama,
 * Returning ≤ ambang kedua, di atasnya Dormant; pemain tanpa sesi = Baru; kategori Inactive tidak dipakai.
 * Ambang berasal dari Settings (`crm.active_days`, `crm.returning_days`), bukan konstanta.
 * Ambang belum diisi: null (belum dapat ditentukan), kecuali pemain tanpa sesi yang selalu Baru.
 */
final class ActivityStatusCalculator
{
    public function __construct(private readonly ?int $activeDays, private readonly ?int $returningDays) {}

    public function for(?CarbonInterface $lastVisit, CarbonInterface $today): ?PlayerActivityStatus
    {
        if ($lastVisit === null) {
            return PlayerActivityStatus::New;
        }

        if ($this->activeDays === null || $this->returningDays === null) {
            return null;
        }

        $days = (int) $lastVisit->copy()->startOfDay()->diffInDays($today->copy()->startOfDay());

        return match (true) {
            $days <= $this->activeDays => PlayerActivityStatus::Active,
            $days <= $this->returningDays => PlayerActivityStatus::Returning,
            default => PlayerActivityStatus::Dormant,
        };
    }
}
