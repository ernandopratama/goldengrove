<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function login(string $code = '111111'): void
    {
        $this->postJson('/api/desk/session', ['code' => $code])->assertOk();
    }

    private function booking(array $override = []): array
    {
        return $override + [
            'class_type_id' => 'cls-duo', 'date' => '2027-03-03', 'start' => '09:00', 'end' => '10:00',
            'court_ids' => ['court-g1'], 'coach_id' => 'stf-nara', 'customer_name' => 'Uji Satu', 'participant_count' => 2,
        ];
    }

    public function test_successful_write_is_logged_with_actor_and_without_phone(): void
    {
        $this->login();
        $id = $this->postJson('/api/bookings', $this->booking(['phone' => '081200000001', 'customer_name' => 'Uji 0812-0000-0002']))
            ->assertOk()->json('booking_id');

        $log = ActivityLog::sole();
        $this->assertSame('bookings.store', $log->action);
        $this->assertNotNull($log->actor);
        $this->assertNotNull($log->desk_code_id);
        $this->assertSame($id, $log->changes['booking_id']);
        $this->assertSame('2027-03-03', $log->changes['date']);
        $this->assertTrue($log->changes['phone']);
        $this->assertStringNotContainsString('0000-0002', json_encode($log->changes));
    }

    public function test_setting_values_are_not_stored(): void
    {
        $this->login();
        $this->putJson('/api/settings', ['p_rows' => [['key' => 'bank_account', 'value' => '000-TEST']]])->assertOk();

        $log = ActivityLog::sole();
        $this->assertSame('settings.update', $log->action);
        $this->assertSame('bank_account', $log->changes['p_rows'][0]['key']);
        $this->assertStringNotContainsString('000-TEST', json_encode($log->changes));
    }

    public function test_reads_quotes_and_rejected_requests_are_not_logged(): void
    {
        $this->login();
        $this->getJson('/api/snapshot')->assertOk();
        $this->postJson('/api/quote', ['p_class' => 'cls-duo', 'p_date' => '2027-03-03', 'p_start' => '09:00', 'p_end' => '10:00'])->assertOk();
        $this->postJson('/api/bookings', [])->assertUnprocessable();

        $this->assertSame(0, ActivityLog::count());
    }

    public function test_failed_login_is_logged_without_the_code(): void
    {
        $this->postJson('/api/desk/session', ['code' => '999999'])->assertStatus(422);

        $log = ActivityLog::sole();
        $this->assertSame('session.failed', $log->action);
        $this->assertNull($log->actor);
        $this->assertNull($log->changes);
    }

    public function test_staff_code_changes_are_logged(): void
    {
        $this->artisan('desk:code', ['name' => 'Uji Staf', 'role' => 'finance'])
            ->expectsQuestion('Kode 6 angka', '345678')->assertSuccessful();
        $this->artisan('desk:code', ['name' => 'Uji Staf', '--disable' => true])->assertSuccessful();

        $this->assertSame(['staff-code.saved', 'staff-code.disabled'], ActivityLog::orderBy('id')->pluck('action')->all());
        $this->assertStringNotContainsString('345678', ActivityLog::all()->toJson());
    }
}
