<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\Settings\Settings;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $role): static
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('name', $role)->first());

        return $this->actingAs($u);
    }

    public function test_page_groups_fields_in_cards_with_a_sticky_save_bar(): void
    {
        $html = $this->as('superadmin')->get('/app/admin/settings')->assertOk()
            ->assertSee('Jam operasional')
            ->assertSee('Pembayaran')
            ->getContent();

        $this->assertSame(5, substr_count($html, '<fieldset'));
        $this->assertStringContainsString('sticky bottom-', $html);
        $this->assertStringContainsString('name="business_name"', $html);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'business_name' => 'Golden Grove Society', 'operating_open' => '06:00', 'operating_close' => '22:00',
            'payment_bank_account' => '', 'ball_boy_fee_per_hour' => '', 'crm_active_days' => '30', 'crm_returning_days' => '90',
        ], $over);
    }

    public function test_seed_has_known_values_only_and_is_idempotent(): void
    {
        $this->assertSame('06:00', Settings::get('operating.open'));
        $this->assertSame('22:00', Settings::get('operating.close'));
        $this->assertNull(Settings::get('payment.bank_account'));
        $this->assertNull(Settings::get('ball_boy.fee_per_hour'));
        // Ambang keaktifan pemain di-seed sesuai D-049 (Active ≤ 30, Returning ≤ 90); kategori Inactive tidak ada.
        $this->assertSame(30, Settings::get('crm.active_days'));
        $this->assertSame(90, Settings::get('crm.returning_days'));
        $this->assertArrayNotHasKey('crm.inactive_days', Settings::definitions());

        Settings::put('operating.open', '07:00');
        $this->seed(DatabaseSeeder::class);
        $this->assertSame('07:00', Settings::get('operating.open'));
    }

    public function test_access_requires_settings_manage(): void
    {
        $this->get('/app/admin/settings')->assertRedirect('/login');
        $this->as('admin_1')->get('/app/admin/settings')->assertForbidden();
        $this->as('admin_1')->put('/app/admin/settings', $this->payload())->assertForbidden();
        $this->as('superadmin')->get('/app/admin/settings')->assertOk()->assertSee('Jam buka');
        $this->as('superadmin')->get('/app/admin/settings?lang=en')->assertSee('Opening time');
    }

    public function test_update_saves_values_and_blank_clears_them(): void
    {
        $su = $this->as('superadmin');
        $su->put('/app/admin/settings', $this->payload(['ball_boy_fee_per_hour' => '25000', 'crm_active_days' => '45']))->assertRedirect();
        $this->assertSame(25000, Settings::get('ball_boy.fee_per_hour'));
        $this->assertSame(45, Settings::get('crm.active_days'));

        $su->put('/app/admin/settings', $this->payload(['ball_boy_fee_per_hour' => '', 'crm_active_days' => '']))->assertRedirect();
        $this->assertNull(Settings::get('ball_boy.fee_per_hour'));
        $this->assertNull(Settings::get('crm.active_days'));
    }

    public function test_validation(): void
    {
        $su = $this->as('superadmin');
        $su->put('/app/admin/settings', $this->payload(['operating_open' => '25:00']))->assertSessionHasErrors('operating_open');
        $su->put('/app/admin/settings', $this->payload(['operating_open' => '22:00', 'operating_close' => '06:00']))->assertSessionHasErrors('operating_close');
        $su->put('/app/admin/settings', $this->payload(['crm_active_days' => '0']))->assertSessionHasErrors('crm_active_days');
        $su->put('/app/admin/settings', $this->payload(['ball_boy_fee_per_hour' => '-1']))->assertSessionHasErrors('ball_boy_fee_per_hour');
        $su->put('/app/admin/settings', $this->payload(['business_name' => '']))->assertSessionHasErrors('business_name');
        $this->assertSame('06:00', Settings::get('operating.open'));
    }

    public function test_changes_are_logged_and_bank_account_value_is_not(): void
    {
        $this->as('superadmin')->put('/app/admin/settings', $this->payload([
            'operating_open' => '07:00', 'payment_bank_account' => 'BANK 1234567890 a.n. Contoh',
        ]));

        $log = ActivityLog::where('action', 'settings.updated')->firstOrFail();
        $this->assertSame(['from' => '06:00', 'to' => '07:00'], $log->changes['operating.open']);
        $this->assertTrue($log->changes['payment.bank_account']);
        $this->assertStringNotContainsString('1234567890', json_encode(ActivityLog::all()->toArray()));
    }

    public function test_unchanged_save_writes_no_log(): void
    {
        $this->as('superadmin')->put('/app/admin/settings', $this->payload());

        $this->assertSame(0, ActivityLog::where('action', 'settings.updated')->count());
    }
}
