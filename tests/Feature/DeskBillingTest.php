<?php

namespace Tests\Feature;

use App\Domain\Billing\BillingService;
use App\Models\BookingSession;
use App\Models\CustomerCredit;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeskBillingTest extends TestCase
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

    /** Duo 2 orang 1 jam = 450.000. */
    private function book(string $start = '09:00', string $name = 'Uji Satu', array $override = []): array
    {
        $end = sprintf('%02d:00', (int) substr($start, 0, 2) + 1);

        return $this->postJson('/api/bookings', $override + [
            'class_type_id' => 'cls-duo', 'date' => '2027-03-03', 'start' => $start, 'end' => $end,
            'court_ids' => ['court-g1'], 'coach_id' => 'stf-nara', 'customer_name' => $name, 'participant_count' => 2,
        ])->assertOk()->json();
    }

    private function invoice(array $booking): Invoice
    {
        $id = $this->postJson("/api/bookings/{$booking['booking_id']}/invoice")->assertOk()->json();

        return Invoice::findOrFail($id);
    }

    private function pay(Invoice $invoice, int $amount, array $extra = []): void
    {
        $this->postJson("/api/invoices/{$invoice->id}/payments", $extra + ['p_amount' => $amount, 'p_method' => 'cash'])->assertOk();
    }

    private function outstanding(Invoice $invoice): int
    {
        return app(BillingService::class)->outstanding($invoice->refresh());
    }

    public function test_one_invoice_per_booking_and_overpayment_becomes_credit(): void
    {
        $this->login();
        $booking = $this->book();
        $invoice = $this->invoice($booking);

        $this->assertSame($invoice->id, $this->invoice($booking)->id);
        $this->assertSame('INV/'.today()->format('Ym').'/0001', $invoice->number);

        $this->pay($invoice, 200000);
        $this->assertSame(250000, $this->outstanding($invoice));

        $this->pay($invoice, 300000);
        $this->assertSame(0, $this->outstanding($invoice));
        $this->assertSame(50000, (int) CustomerCredit::where('kind', 'overpayment')->sum('amount'));
        $this->assertSame(450000, (int) PaymentAllocation::sum('amount'));
    }

    public function test_cancelling_a_paid_session_turns_money_into_credit(): void
    {
        $this->login();
        $booking = $this->book();
        $this->pay($this->invoice($booking), 450000);

        $this->patchJson("/api/court-sessions/{$booking['session_ids'][0]}", ['status' => 'cancelled'])->assertOk();

        $this->assertSame(450000, (int) CustomerCredit::sum('amount'));
        $this->assertSame(0, PaymentAllocation::count());
        $this->assertSame(1, Payment::count());
    }

    public function test_deleting_the_only_session_voids_its_invoice_and_returns_credit(): void
    {
        $this->login();
        $booking = $this->book();
        $invoice = $this->invoice($booking);
        $this->pay($invoice, 100000);

        $this->deleteJson('/api/court-sessions', ['p_ids' => $booking['session_ids']])
            ->assertOk()->assertJson(['deleted' => 1, 'credit' => 100000]);

        $this->assertSame('void', $invoice->refresh()->status);
    }

    public function test_combining_invoices_moves_items_and_voids_the_emptied_one(): void
    {
        $this->login();
        $first = $this->book('09:00');
        $second = $this->book('11:00');
        $old = $this->invoice($second);
        $target = $this->invoice($first);

        $this->postJson("/api/invoices/{$target->id}/items", ['p_session_ids' => $second['session_ids']])
            ->assertOk()->assertJson(['added' => 1, 'voided' => [$old->number]]);

        $this->assertSame(900000, $this->outstanding($target));
        $this->assertSame('void', $old->refresh()->status);

        $this->deleteJson("/api/invoices/{$target->id}/items", ['p_session' => $second['session_ids'][0]])->assertOk();
        $this->deleteJson("/api/invoices/{$target->id}/items", ['p_session' => $first['session_ids'][0]])->assertStatus(422);
    }

    public function test_another_customers_session_cannot_be_added(): void
    {
        $this->login();
        $mine = $this->invoice($this->book('09:00'));
        $other = $this->book('11:00', 'Uji Lain');

        $this->postJson("/api/invoices/{$mine->id}/items", ['p_session_ids' => $other['session_ids']])->assertStatus(422);
    }

    public function test_changing_the_session_updates_the_invoice_line(): void
    {
        $this->login();
        $booking = $this->book();
        $invoice = $this->invoice($booking);

        $this->putJson("/api/court-sessions/{$booking['session_ids'][0]}", ['end' => '11:00'])->assertOk();

        $session = BookingSession::findOrFail($booking['session_ids'][0]);
        $this->assertSame(BillingService::sessionTotal($session), $invoice->items()->sole()->amount);
        $this->assertStringContainsString('09:00-11:00', $invoice->items()->sole()->description);
    }

    public function test_void_invoice_cannot_be_paid(): void
    {
        $this->login();
        $invoice = $this->invoice($this->book());
        $this->patchJson("/api/invoices/{$invoice->id}", ['status' => 'void'])->assertOk();

        $this->postJson("/api/invoices/{$invoice->id}/payments", ['p_amount' => 1000, 'p_method' => 'cash'])->assertStatus(422);
    }

    public function test_front_office_settles_ayo_but_cannot_touch_billing(): void
    {
        $this->login('222222');
        $booking = $this->book('09:00', 'Uji Ayo', ['channel' => 'ayo']);

        $this->postJson("/api/bookings/{$booking['booking_id']}/settle-ayo")->assertOk()->assertJson(['paid' => 450000]);
        $this->postJson("/api/bookings/{$booking['booking_id']}/settle-ayo")->assertOk()->assertJson(['paid' => 0]);

        $invoice = Invoice::sole();
        $this->postJson("/api/bookings/{$booking['booking_id']}/invoice")->assertForbidden();
        $this->postJson("/api/invoices/{$invoice->id}/payments", ['p_amount' => 1, 'p_method' => 'cash'])->assertForbidden();
        $this->patchJson("/api/invoices/{$invoice->id}", ['status' => 'void'])->assertForbidden();
        $this->getJson('/api/proofs/2027/03/x.jpg')->assertForbidden();
        $this->getJson('/api/snapshot')->assertOk()->assertJsonPath('payments', [])->assertJsonPath('customer_credits', []);
    }

    public function test_proof_is_stored_privately_and_only_server_paths_are_accepted(): void
    {
        Storage::fake('local');
        $this->login();
        $invoice = $this->invoice($this->book());

        $path = $this->post('/api/proofs', ['file' => UploadedFile::fake()->image('bukti transfer.jpg')], ['Accept' => 'application/json'])->assertOk()->json('path');
        Storage::disk('local')->assertExists('payment-proofs/'.$path);
        $this->get('/api/proofs/'.$path)->assertOk();

        $this->post('/api/proofs', ['file' => UploadedFile::fake()->create('x.php', 1, 'text/x-php')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->postJson("/api/invoices/{$invoice->id}/payments", ['p_amount' => 1000, 'p_method' => 'transfer', 'p_proof_path' => 'payment-proofs/../../.env'])->assertStatus(422);
        $this->pay($invoice, 1000, ['p_method' => 'transfer', 'p_proof_path' => 'payment-proofs/'.$path]);
    }

    public function test_academy_enrollment_creates_an_invoice(): void
    {
        $this->login();

        $id = $this->postJson('/api/enrollments', ['plan_id' => 'plan-4', 'customer_name' => 'Uji Murid', 'make_invoice' => true])
            ->assertOk()->json('invoice_id');

        $this->assertSame(600000, $this->outstanding(Invoice::findOrFail($id)));
    }
}
