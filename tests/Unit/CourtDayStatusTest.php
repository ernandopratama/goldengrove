<?php

namespace Tests\Unit;

use App\Domain\Display\Enums\CourtDayStatus;
use App\Support\Demo\ScheduleFixture;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class CourtDayStatusTest extends TestCase
{
    /** Hari tanpa Perawatan contoh untuk court 1, dicari dari data deterministik agar tes tidak bergantung tanggal. */
    private function plainDay(): CarbonImmutable
    {
        $day = CarbonImmutable::parse('2026-03-02');
        while (ScheduleFixture::dayStatus($day, 1, 0) !== CourtDayStatus::Available) {
            $day = $day->addDay();
        }

        return $day;
    }

    public function test_status_follows_hours_when_day_is_not_closed(): void
    {
        $day = $this->plainDay();

        $this->assertSame(CourtDayStatus::Available, ScheduleFixture::dayStatus($day, 1, 0));
        $this->assertSame(CourtDayStatus::Partial, ScheduleFixture::dayStatus($day, 1, 0.5));
        $this->assertSame(CourtDayStatus::Partial, ScheduleFixture::dayStatus($day, 1, ScheduleFixture::PROTOTYPE_FULL_HOURS - 0.5));
        $this->assertSame(CourtDayStatus::Full, ScheduleFixture::dayStatus($day, 1, ScheduleFixture::PROTOTYPE_FULL_HOURS));
    }

    public function test_holiday_wins_over_everything_for_every_court(): void
    {
        $holiday = CarbonImmutable::parse('2026-12-25');

        foreach ([1, 2, 3, 4] as $courtId) {
            $this->assertSame(CourtDayStatus::Holiday, ScheduleFixture::dayStatus($holiday, $courtId, 16));
        }
    }

    public function test_only_maintenance_and_holiday_are_manual(): void
    {
        $manual = array_filter(CourtDayStatus::cases(), fn (CourtDayStatus $s) => $s->isManual());

        $this->assertEqualsCanonicalizing([CourtDayStatus::Maintenance, CourtDayStatus::Holiday], array_values($manual));
    }
}
