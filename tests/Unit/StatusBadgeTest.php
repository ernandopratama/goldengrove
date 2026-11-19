<?php

namespace Tests\Unit;

use App\Domain\Billing\Enums\PaymentStatus;
use App\Domain\Booking\Enums\ApprovalStatus;
use App\Domain\Booking\Enums\SessionStatus;
use App\Domain\Display\Enums\CourtLiveStatus;
use App\Domain\Players\Enums\PlayerActivityStatus;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class StatusBadgeTest extends TestCase
{
    private const ENUMS = [
        SessionStatus::class,
        PaymentStatus::class,
        ApprovalStatus::class,
        PlayerActivityStatus::class,
        CourtLiveStatus::class,
    ];

    public function test_every_status_has_label_in_both_languages_tone_and_icon(): void
    {
        foreach (['id', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach (self::ENUMS as $enum) {
                foreach ($enum::cases() as $case) {
                    $this->assertStringNotContainsString('status.', $case->label(), "$enum::{$case->name} belum punya label $locale.");
                    $this->assertContains($case->tone(), ['success', 'warning', 'danger', 'info', 'neutral']);
                    $this->assertFileExists(resource_path("svg/lucide/{$case->icon()}.svg"));
                }
            }
        }
    }

    public function test_badge_always_shows_text_next_to_colour(): void
    {
        app()->setLocale('id');

        $html = Blade::render('<x-ui.status-badge :status="$s" />', ['s' => PaymentStatus::Unpaid]);

        $this->assertStringContainsString('Belum Bayar', $html);
        $this->assertStringContainsString('text-danger', $html);
        $this->assertStringContainsString('<svg', $html);
    }

    public function test_icon_component_rejects_unknown_or_unsafe_names(): void
    {
        $this->assertStringContainsString('<svg', Blade::render('<x-ui.icon name="check" />'));
        $this->assertStringContainsString('aria-hidden="true"', Blade::render('<x-ui.icon name="check" />'));
        $this->assertSame('', trim(Blade::render('<x-ui.icon name="../../.env" />')));
        $this->assertSame('', trim(Blade::render('<x-ui.icon name="does-not-exist" />')));
    }

    public function test_session_block_rejects_invalid_court_colour(): void
    {
        $html = Blade::render(
            '<x-schedule.session-block participant="A" class-label="B" end="10.00" court-color="red;background:url(x)" />',
        );

        $this->assertStringContainsString('--court: #5B6B60', $html);
        $this->assertStringNotContainsString('url(x)', $html);
    }

    public function test_user_text_is_escaped(): void
    {
        $html = Blade::render(
            '<x-schedule.session-block :participant="$n" class-label="B" end="10.00" />',
            ['n' => '<script>alert(1)</script>'],
        );

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
