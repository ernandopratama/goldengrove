<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\OnlineOrder;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Booking online pelanggan (D-052): slot, transfer manual dengan persetujuan, dan Midtrans. */
class OnlineBookingTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private const KEY = 'SB-Mid-server-uji';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        $this->travelTo('2027-03-01 08:00');
        config(['services.midtrans.server_key' => self::KEY]);
        Http::preventStrayRequests();
    }

    /** @param array<string, mixed> $override */
    private function order(array $override = []): array
    {
        return $override + [
            'class' => 'cls-duo', 'coach' => 'stf-nara', 'date' => '2027-03-03', 'start' => '09:00', 'minutes' => 60, 'court' => 'court-g1',
            'participants' => 2, 'name' => 'Uji Online', 'phone' => '0812-0000-0001', 'method' => 'transfer', 'proof' => self::PNG,
        ];
    }

    private function courtsAt(string $start): array
    {
        $slots = $this->getJson('/api/online/slots?class=cls-duo&date=2027-03-03&minutes=60&coach=stf-nara')->assertOk()->json('slots');

        return collect($slots)->firstWhere('start', $start)['courts'] ?? [];
    }

    private function fakeSnap(string $status = 'pending', int $amount = 450000): void
    {
        Http::fake([
            '*/snap/v1/transactions' => Http::response(['token' => 't', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/t'], 201),
            '*/status' => Http::response(['status_code' => '200', 'transaction_status' => $status, 'gross_amount' => $amount.'.00']),
        ]);
    }

    private function notify(string $orderId, string $status, int $amount, ?string $key = null): TestResponse
    {
        $gross = $amount.'.00';

        return $this->postJson('/api/online/midtrans', [
            'order_id' => $orderId, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => $status,
            'signature_key' => hash('sha512', $orderId.'200'.$gross.($key ?? self::KEY)),
        ]);
    }

    public function test_slots_show_free_courts_with_price_and_hide_taken_coach(): void
    {
        $this->assertContains('court-g1', $this->courtsAt('09:00'));
        $this->getJson('/api/online/options')->assertOk()->assertJsonPath('midtrans', true)->assertJsonMissingPath('coaches.0.phone');

        $this->postJson('/api/online/orders', $this->order())->assertOk();

        // Coach yang sama sedang dipakai: tidak ada court yang bisa dipilih di jam itu.
        $this->assertSame([], $this->courtsAt('09:00'));
        $this->assertNotEmpty($this->courtsAt('10:00'));
    }

    public function test_manual_transfer_holds_the_slot_until_an_admin_approves(): void
    {
        $this->postJson('/api/online/orders', $this->order(['proof' => null]))->assertUnprocessable();
        $token = $this->postJson('/api/online/orders', $this->order())->assertOk()->json('token');
        $this->postJson('/api/online/orders', $this->order(['name' => 'Orang Lain', 'phone' => '081200000002']))->assertUnprocessable();
        $this->getJson("/api/online/orders/{$token}")->assertOk()->assertJsonPath('status', 'review')->assertJsonMissingPath('phone');

        $id = OnlineOrder::sole()->id;
        $this->postJson("/api/online-orders/{$id}/approve")->assertUnauthorized();
        $this->postJson('/api/desk/session', ['code' => '222222'])->assertOk();
        $this->postJson("/api/online-orders/{$id}/approve")->assertForbidden();
        $this->postJson('/api/desk/session', ['code' => '111111'])->assertOk();
        $this->getJson('/api/online-orders')->assertOk()->assertJsonPath('0.phone', '6281200000001');
        $this->postJson("/api/online-orders/{$id}/approve")->assertOk();

        $this->getJson("/api/online/orders/{$token}")->assertJsonPath('status', 'paid');
        $payment = Payment::sole();
        $this->assertSame(['transfer', OnlineOrder::sole()->amount], [$payment->method, $payment->amount]);
        $this->assertNotNull($payment->proof_path);
    }

    public function test_reject_and_expiry_free_the_slot_again(): void
    {
        $this->postJson('/api/online/orders', $this->order())->assertOk();
        $this->postJson('/api/desk/session', ['code' => '111111'])->assertOk();
        $this->postJson('/api/online-orders/'.OnlineOrder::sole()->id.'/reject')->assertOk();
        $this->assertNotEmpty($this->courtsAt('09:00'));

        $this->postJson('/api/online/orders', $this->order())->assertOk();
        $this->travel(25)->hours();
        $this->assertNotEmpty($this->courtsAt('09:00'));
        // Sudah transfer tetapi tidak diputuskan: admin harus mengembalikan uang.
        $this->assertSame(1, OnlineOrder::where('status', 'refund_needed')->count());
    }

    public function test_midtrans_payment_confirms_the_booking_without_approval(): void
    {
        $this->fakeSnap();
        $response = $this->postJson('/api/online/orders', $this->order(['method' => 'midtrans', 'proof' => null]))->assertOk();
        $this->assertStringContainsString('midtrans.com', $response->json('payment_url'));
        $order = OnlineOrder::sole();

        $this->notify($order->id, 'settlement', $order->amount, 'kunci-palsu')->assertForbidden();
        $this->notify($order->id, 'settlement', 1000)->assertUnprocessable();
        $this->assertSame('pending', $order->refresh()->status);

        $this->notify($order->id, 'settlement', $order->amount)->assertOk();
        $this->notify($order->id, 'settlement', $order->amount)->assertOk();
        $this->assertSame('paid', $order->refresh()->status);
        $this->assertSame(['midtrans', $order->amount], [Payment::sole()->method, Payment::sole()->amount]);
    }

    public function test_status_page_asks_midtrans_when_the_notification_never_arrives(): void
    {
        $this->fakeSnap('settlement', 0);
        $token = $this->postJson('/api/online/orders', $this->order(['method' => 'midtrans', 'proof' => null]))->assertOk()->json('token');
        $amount = OnlineOrder::sole()->amount;
        Http::swap(new Factory);
        $this->fakeSnap('settlement', $amount);

        $this->getJson("/api/online/orders/{$token}")->assertOk()->assertJsonPath('status', 'paid');
    }

    public function test_midtrans_is_hidden_without_a_key(): void
    {
        config(['services.midtrans.server_key' => null]);
        $this->getJson('/api/online/options')->assertJsonPath('midtrans', false);
        $this->postJson('/api/online/orders', $this->order(['method' => 'midtrans', 'proof' => null]))->assertUnprocessable();
    }

    public function test_limits_and_identity_of_anonymous_orders(): void
    {
        $existing = Customer::create(['code' => 'C90000', 'full_name' => 'Uji Online', 'phone' => '6281299999999']);
        $this->postJson('/api/online/orders', $this->order(['start' => '06:00']))->assertUnprocessable();
        $this->postJson('/api/online/orders', $this->order(['date' => '2027-02-28']))->assertUnprocessable();
        $this->postJson('/api/online/orders', $this->order(['date' => '2027-05-01']))->assertUnprocessable();
        $this->postJson('/api/online/orders', $this->order(['class' => 'cls-duo', 'participants' => 5]))->assertUnprocessable();

        $this->postJson('/api/online/orders', $this->order())->assertOk();
        // Nama sama dengan customer lama tetapi nomor beda: tidak ditempelkan ke data orang lain.
        $this->assertSame(0, $existing->fresh()->hasMany(Booking::class)->count());
        $this->postJson('/api/online/orders', $this->order(['start' => '11:00']))->assertOk();
        $this->postJson('/api/online/orders', $this->order(['start' => '13:00']))->assertUnprocessable();

        $code = OnlineOrder::first()->booking->code;
        $this->postJson('/api/online/status', ['code' => $code, 'phone' => '081200000009'])->assertNotFound();
        $this->postJson('/api/online/status', ['code' => strtolower($code), 'phone' => '081200000001'])->assertOk()->assertJsonStructure(['token']);
    }
}
