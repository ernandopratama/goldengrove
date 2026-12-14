<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\CourtRate;
use App\Models\DeskCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function login(string $code): void
    {
        $this->postJson('/api/desk/session', ['code' => $code])->assertOk();
    }

    public function test_code_login_returns_role_and_logout_ends_session(): void
    {
        $this->postJson('/api/desk/session', ['code' => '222222'])->assertOk()->assertJson(['role' => 'front_office']);
        $this->getJson('/api/staff-contacts')->assertOk();

        $this->deleteJson('/api/desk/session')->assertOk();
        $this->getJson('/api/staff-contacts')->assertUnauthorized();
    }

    public function test_wrong_code_is_rejected_and_attempts_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/desk/session', ['code' => '000000'])->assertStatus(422);
        }

        $this->postJson('/api/desk/session', ['code' => '111111'])->assertStatus(429);
    }

    public function test_disabled_code_cannot_log_in_and_loses_its_session(): void
    {
        $this->login('111111');
        DeskCode::where('name', 'Admin Contoh')->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/staff-contacts')->assertUnauthorized();
        $this->postJson('/api/desk/session', ['code' => '111111'])->assertStatus(422);
    }

    public function test_session_ends_after_twelve_hours(): void
    {
        $this->login('111111');
        $this->travel(13)->hours();

        $this->getJson('/api/staff-contacts')->assertUnauthorized();
    }

    public function test_visitor_sees_no_prices_bank_account_or_phone(): void
    {
        $this->getJson('/api/ref/class_prices')->assertOk()->assertExactJson([]);
        $this->getJson('/api/ref/court_rates')->assertOk()->assertExactJson([]);
        $this->getJson('/api/ref/business_settings')->assertOk()->assertJsonMissing(['key' => 'bank_account']);
        $this->getJson('/api/ref/staff')->assertOk()->assertDontSee('phone')->assertDontSee('flat_session_price');
        $this->getJson('/api/ref/courts')->assertOk()->assertJsonCount(4);
        $this->getJson('/api/ref/desk_codes')->assertNotFound();
    }

    public function test_front_office_cannot_change_master_data(): void
    {
        $this->login('222222');

        $this->putJson('/api/settings', ['p_rows' => [['key' => 'bank_name', 'value' => 'X']]])->assertForbidden();
        $this->putJson('/api/templates/ticket', ['body' => 'X'])->assertForbidden();
        $this->postJson('/api/court-rates', ['p_from' => '2027-01-01', 'p_for' => 'coaching', 'p_rows' => [['price' => 1]]])->assertForbidden();
    }

    public function test_admin_updates_settings_with_known_keys_only(): void
    {
        $this->login('111111');

        $this->putJson('/api/settings', ['p_rows' => [['key' => 'bank_name', 'value' => 'Bank Uji']]])->assertOk();
        $this->assertSame('Bank Uji', BusinessSetting::find('bank_name')->value);
        $this->putJson('/api/settings', ['p_rows' => [['key' => 'lain', 'value' => 'X']]])->assertStatus(422);
    }

    public function test_new_court_rate_closes_the_old_one_the_day_before(): void
    {
        $this->login('111111');

        $this->postJson('/api/court-rates', ['p_from' => '2027-01-01', 'p_for' => 'coaching', 'p_rows' => [['price' => 120000]]])
            ->assertOk()->assertJson(['ok' => true, 'rows' => 1]);

        $this->assertSame('2026-12-31', CourtRate::where('applies_to', 'coaching')->where('price_per_hour', 100000)->value('valid_to'));
        $this->assertSame(120000, CourtRate::where('applies_to', 'coaching')->whereNull('valid_to')->sole()->price_per_hour);
    }

    public function test_overlapping_rental_rates_are_rejected(): void
    {
        $this->login('111111');
        $rows = [['day_type' => 'any', 'start' => '07:00', 'end' => '15:00', 'price' => 1], ['day_type' => 'weekend', 'start' => '14:00', 'end' => '22:00', 'price' => 2]];

        $this->postJson('/api/court-rates', ['p_from' => '2027-01-01', 'p_for' => 'rental', 'p_rows' => $rows])->assertStatus(422);
    }
}
