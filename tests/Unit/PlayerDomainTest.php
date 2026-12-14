<?php

namespace Tests\Unit;

use App\Domain\Players\Enums\PlayerActivityStatus;
use App\Domain\Players\PlayerName;
use App\Domain\Players\Services\ActivityStatusCalculator;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class PlayerDomainTest extends TestCase
{
    public function test_name_normalization(): void
    {
        $this->assertSame('Pak Arie', PlayerName::normalize('pak  ARIE'));
        $this->assertSame('Pak Arie', PlayerName::normalize("  Pak\tArie  "));
        $this->assertSame(PlayerName::key('Pak Arie'), PlayerName::key('pak  arie'));
        $this->assertSame('Éric Nguyễn', PlayerName::normalize('éric NGUYỄN'));
    }

    public function test_phone_mask(): void
    {
        $this->assertSame('62••••7890', PhoneNumber::mask('6281234567890'));
        $this->assertSame('6281', PhoneNumber::mask('6281'));
    }

    public function test_activity_status_uses_configured_thresholds(): void
    {
        $today = CarbonImmutable::parse('2026-11-20');
        $calc = new ActivityStatusCalculator(30, 90);
        $visit = fn (int $daysAgo) => $today->subDays($daysAgo);

        $this->assertSame(PlayerActivityStatus::Active, $calc->for($visit(0), $today));
        $this->assertSame(PlayerActivityStatus::Active, $calc->for($visit(30), $today));
        $this->assertSame(PlayerActivityStatus::Returning, $calc->for($visit(31), $today));
        $this->assertSame(PlayerActivityStatus::Returning, $calc->for($visit(90), $today));
        // Di atas 90 hari = Dormant; tidak ada kategori Inactive (D-049).
        $this->assertSame(PlayerActivityStatus::Dormant, $calc->for($visit(91), $today));
        $this->assertNotContains('inactive', array_column(PlayerActivityStatus::cases(), 'value'));
    }

    public function test_activity_status_is_unknown_without_thresholds_or_visit(): void
    {
        $today = CarbonImmutable::parse('2026-11-20');

        // Ambang belum diisi: belum dapat ditentukan. Tanpa kunjungan: selalu Baru (D-049).
        $this->assertNull((new ActivityStatusCalculator(null, 90))->for($today, $today));
        $this->assertNull((new ActivityStatusCalculator(30, null))->for($today, $today));
        $this->assertSame(PlayerActivityStatus::New, (new ActivityStatusCalculator(30, 90))->for(null, $today));
        $this->assertSame(PlayerActivityStatus::New, (new ActivityStatusCalculator(null, null))->for(null, $today));
    }
}
