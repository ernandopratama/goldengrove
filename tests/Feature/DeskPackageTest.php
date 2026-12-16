<?php

namespace Tests\Feature;

use App\Models\BookingSession;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Paket sesi coaching: coaching gratis, kuota dihitung dari sesi yang memakainya. */
class DeskPackageTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2027-03-03';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function login(string $code = '111111'): void
    {
        $this->postJson('/api/desk/session', ['code' => $code])->assertOk();
    }

    private function customer(string $name = 'Uji Paket'): Customer
    {
        return Customer::create(['code' => 'T-'.random_int(1000, 9999), 'full_name' => $name]);
    }

    private function package(Customer $customer, int $total = 2, ?string $expires = null): string
    {
        return $this->postJson("/api/customers/{$customer->id}/packages", ['name' => 'Paket Uji', 'total_sessions' => $total, 'expires_on' => $expires])
            ->assertOk()->json('package_id');
    }

    /** @param array<string, mixed> $override */
    private function booking(Customer $customer, string $package, array $override = []): array
    {
        return $override + [
            'class_type_id' => 'cls-duo', 'date' => self::DATE, 'start' => '09:00', 'end' => '10:00', 'court_ids' => ['court-g1'],
            'coach_id' => 'stf-nara', 'customer_id' => $customer->id, 'participant_count' => 2, 'package_id' => $package,
        ];
    }

    private function used(string $package): int
    {
        return collect($this->getJson('/api/snapshot')->assertOk()->json('packages'))->firstWhere('id', $package)['used_sessions'];
    }

    public function test_package_makes_coaching_free_but_court_is_still_charged(): void
    {
        $this->login();
        $customer = $this->customer();
        $package = $this->package($customer);

        $id = $this->postJson('/api/bookings', $this->booking($customer, $package))->assertOk()->json('session_ids.0');
        $session = BookingSession::findOrFail($id);

        $this->assertSame([0, 100000, 140000], [$session->coaching_fee_net, $session->court_fee_net, $session->coach_commission]);
        $this->assertSame(1, $this->used($package));
        $this->postJson('/api/quote', ['p_class' => 'cls-duo', 'p_date' => self::DATE, 'p_start' => '09:00', 'p_end' => '10:00', 'p_participants' => 2, 'p_coach' => 'stf-nara', 'p_package' => $package])
            ->assertOk()->assertJsonPath('0.total', 100000);
    }

    public function test_quota_returns_on_cancel_but_not_on_no_show_and_cannot_be_overspent(): void
    {
        $this->login();
        $customer = $this->customer();
        $package = $this->package($customer);
        $first = $this->postJson('/api/bookings', $this->booking($customer, $package))->assertOk()->json('session_ids.0');
        $second = $this->postJson('/api/bookings', $this->booking($customer, $package, ['start' => '10:00', 'end' => '11:00']))->assertOk()->json('session_ids.0');
        $third = $this->booking($customer, $package, ['start' => '11:00', 'end' => '12:00']);

        $this->postJson('/api/bookings', $third)->assertStatus(422);
        $this->patchJson("/api/court-sessions/{$first}", ['status' => 'no_show'])->assertOk();
        $this->assertSame(2, $this->used($package));
        $this->patchJson("/api/court-sessions/{$second}", ['status' => 'cancelled'])->assertOk();
        $this->assertSame(1, $this->used($package));
        $this->postJson('/api/bookings', $third)->assertOk();
        // Sesi batal tidak bisa diaktifkan lagi kalau kuotanya sudah dipakai sesi lain.
        $this->patchJson("/api/court-sessions/{$second}", ['status' => 'scheduled'])->assertStatus(422);
    }

    public function test_only_the_owner_can_use_an_unexpired_package_for_coaching(): void
    {
        $this->login();
        $customer = $this->customer();
        $package = $this->package($customer, 5, self::DATE);

        $this->postJson('/api/bookings', $this->booking($this->customer('Orang Lain'), $package))->assertStatus(422);
        $this->postJson('/api/bookings', $this->booking($customer, $package, ['date' => '2027-03-04']))->assertStatus(422);
        $this->postJson('/api/bookings', $this->booking($customer, $package, ['repeat_weeks' => 2]))->assertStatus(422);
        $this->postJson('/api/bookings', $this->booking($customer, $package, ['class_type_id' => 'cls-rental', 'coach_id' => null]))->assertStatus(422);
        $this->assertDatabaseCount('booking_sessions', 0);
    }

    public function test_only_full_access_creates_packages_but_front_office_can_use_them(): void
    {
        $this->login();
        $customer = $this->customer();
        $package = $this->package($customer);

        $this->login('222222');
        $this->postJson("/api/customers/{$customer->id}/packages", ['name' => 'X', 'total_sessions' => 5])->assertForbidden();
        $this->postJson('/api/bookings', $this->booking($customer, $package))->assertOk();
        $this->assertSame(1, $this->used($package));
    }
}
