<?php

namespace Tests\Feature;

use App\Models\BookingSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Penyesuaian dengan PANDUAN v6: akses front office, hitung ulang tarif, WA staf, kotak masuk bukti. */
class DeskParityTest extends TestCase
{
    use RefreshDatabase;

    // PNG 1x1 untuk uji kotak masuk.
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function login(string $code = '111111'): void
    {
        $this->postJson('/api/desk/session', ['code' => $code])->assertOk();
    }

    private function book(string $start = '09:00', string $end = '10:00'): BookingSession
    {
        $id = $this->postJson('/api/bookings', [
            'class_type_id' => 'cls-duo', 'date' => '2027-03-03', 'start' => $start, 'end' => $end, 'court_ids' => ['court-g1'],
            'coach_id' => 'stf-nara', 'customer_name' => 'Uji Sama', 'participant_count' => 2,
        ])->assertOk()->json('session_ids.0');

        return BookingSession::findOrFail($id);
    }

    public function test_front_office_receives_no_money(): void
    {
        $this->login();
        $session = $this->book();
        $this->postJson("/api/bookings/{$session->booking_id}/invoice")->assertOk();

        $this->login('222222');
        $data = $this->getJson('/api/snapshot')->assertOk()->json();

        $this->assertSame([[], [], [], []], [$data['invoices'], $data['invoice_items'], $data['payment_allocations'], $data['payments']]);

        foreach (['court_fee_list', 'court_fee_net', 'coaching_fee_list', 'coaching_fee_net', 'addon_total', 'coach_commission', 'ballboy_commission'] as $column) {
            $this->assertSame(0, $data['sessions'][0][$column], $column);
        }
        $this->putJson("/api/court-sessions/{$session->id}", ['end' => '11:00', 'preview' => true])->assertForbidden();
    }

    public function test_front_office_may_cancel_or_delete_only_unpaid_sessions(): void
    {
        $this->login();
        $paid = $this->book();
        $invoice = $this->postJson("/api/bookings/{$paid->booking_id}/invoice")->assertOk()->json();
        $this->postJson("/api/invoices/{$invoice}/payments", ['p_amount' => 1000, 'p_method' => 'cash'])->assertOk();
        $cancel = $this->book('11:00', '12:00');
        $delete = $this->book('13:00', '14:00');

        $this->login('222222');
        $this->patchJson("/api/court-sessions/{$paid->id}", ['status' => 'cancelled'])->assertForbidden();
        $this->deleteJson('/api/court-sessions', ['p_ids' => [$delete->id, $paid->id]])->assertForbidden();
        $this->assertNull($delete->refresh()->deleted_at);
        $this->patchJson("/api/court-sessions/{$cancel->id}", ['status' => 'cancelled'])->assertOk();
        $this->deleteJson('/api/court-sessions', ['p_ids' => [$delete->id]])->assertOk();
        $this->assertSoftDeleted($delete);
    }

    public function test_new_court_rate_can_requote_unpaid_sessions_only(): void
    {
        $this->login();
        $unpaid = $this->book();
        $paid = $this->book('11:00', '12:00');
        $invoice = $this->postJson("/api/bookings/{$paid->booking_id}/invoice")->assertOk()->json();
        $this->postJson("/api/invoices/{$invoice}/payments", ['p_amount' => 1000, 'p_method' => 'cash'])->assertOk();
        $this->postJson("/api/bookings/{$unpaid->booking_id}/invoice")->assertOk();
        $old = $paid->court_fee_net;

        $this->postJson('/api/court-rates', ['p_from' => '2027-01-01', 'p_for' => 'coaching', 'p_rows' => [['price' => 200000]], 'p_requote' => true])
            ->assertOk()->assertJson(['requoted' => 1]);

        $this->assertSame([200000, $old], [$unpaid->refresh()->court_fee_net, $paid->refresh()->court_fee_net]);
        $this->assertDatabaseHas('invoice_items', ['session_id' => $unpaid->id, 'amount' => $unpaid->court_fee_net + $unpaid->coaching_fee_net + $unpaid->addon_total]);
    }

    public function test_only_full_access_sets_staff_whatsapp(): void
    {
        $this->login('222222');
        $this->putJson('/api/staff/stf-nara/phone', ['phone' => '081200000000'])->assertForbidden();

        $this->login();
        $this->putJson('/api/staff/stf-nara/phone', ['phone' => '0812-0000-0000'])->assertOk();
        $this->getJson('/api/staff-contacts')->assertOk()->assertJsonFragment(['id' => 'stf-nara', 'name' => 'Coach Nara', 'phone' => '6281200000000']);
        $this->assertDatabaseMissing('activity_logs', ['changes' => json_encode(['phone' => '0812-0000-0000'])]);
    }

    public function test_iphone_inbox_accepts_images_with_the_key_only(): void
    {
        Storage::fake('local');
        $this->login();
        $key = $this->getJson('/api/inbox-key')->assertOk()->json('key');
        $this->assertSame($key, $this->getJson('/api/inbox-key')->json('key'));
        $this->deleteJson('/api/desk/session')->assertOk();

        $this->postJson('/api/inbox', ['p_key' => 'salah', 'p_image' => self::PNG])->assertForbidden();
        $this->postJson('/api/inbox', ['p_key' => $key, 'p_image' => base64_encode('<?php echo 1;')])->assertUnprocessable();
        $this->postJson('/api/inbox', ['p_key' => $key, 'p_image' => self::PNG])->assertOk();
        $this->getJson('/api/inbox')->assertUnauthorized();

        $this->login('222222');
        $this->getJson('/api/inbox')->assertForbidden();

        $this->login();
        $this->getJson('/api/inbox?count=1')->assertOk()->assertExactJson(['count' => 1]);
        $item = $this->getJson('/api/inbox')->assertOk()->json('0');
        $this->assertSame(['image/png', self::PNG], [$item['mime'], $item['b64']]);
        $this->deleteJson("/api/inbox/{$item['id']}")->assertOk();
        $this->assertSame([], $this->getJson('/api/inbox')->json());
        $this->assertSame([], Storage::disk('local')->allFiles('proof-inbox'));

        $new = $this->postJson('/api/inbox-key')->assertOk()->json('key');
        $this->assertNotSame($key, $new);
        $this->postJson('/api/inbox', ['p_key' => $key, 'p_image' => self::PNG])->assertForbidden();
    }
}
