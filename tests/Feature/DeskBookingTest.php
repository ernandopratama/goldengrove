<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\CourtRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskBookingTest extends TestCase
{
    use RefreshDatabase;

    // Rabu dan Sabtu, setelah tarif contoh berlaku.
    private const WEEKDAY = '2027-03-03';

    private const WEEKEND = '2027-03-06';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function login(string $code = '111111'): void
    {
        $this->postJson('/api/desk/session', ['code' => $code])->assertOk();
    }

    /** @param array<string, mixed> $override */
    private function booking(array $override = []): array
    {
        return $override + [
            'class_type_id' => 'cls-duo', 'date' => self::WEEKDAY, 'start' => '09:00', 'end' => '10:00',
            'court_ids' => ['court-g1'], 'coach_id' => 'stf-nara', 'customer_name' => 'Uji Satu', 'participant_count' => 2,
        ];
    }

    private function book(array $override = []): BookingSession
    {
        $response = $this->postJson('/api/bookings', $this->booking($override))->assertOk();

        return BookingSession::findOrFail($response->json('session_ids.0'));
    }

    public function test_price_and_commission_come_from_master_data(): void
    {
        $this->login();
        $session = $this->book();

        // 175.000 x 2 orang x 1 jam + court coaching 100.000; komisi coach 40%.
        $this->assertSame([350000, 100000, 140000], [$session->coaching_fee_net, $session->court_fee_net, $session->coach_commission]);
        $this->assertSame(8, strlen(Booking::sole()->code));
    }

    public function test_rental_is_priced_per_half_hour_across_rate_boundaries(): void
    {
        $this->login();

        $quote = fn (string $date) => $this->postJson('/api/quote', ['p_class' => 'cls-rental', 'p_date' => $date, 'p_start' => '14:00', 'p_end' => '16:00'])
            ->assertOk()->json('0.total');

        $this->assertSame(400000, $quote(self::WEEKDAY));
        $this->assertSame(550000, $quote(self::WEEKEND));
        $this->postJson('/api/quote', ['p_class' => 'cls-rental', 'p_date' => self::WEEKDAY, 'p_start' => '06:00', 'p_end' => '07:00'])->assertStatus(422);
    }

    public function test_owner_scheme_charges_coaching_at_commission(): void
    {
        $this->login();
        $session = $this->book(['scheme' => 'owner']);

        $this->assertSame([0, 140000], [$session->court_fee_net, $session->coaching_fee_net]);
    }

    public function test_court_and_coach_conflicts_are_blocked_for_the_whole_booking(): void
    {
        $this->login();
        $this->book();

        $this->postJson('/api/bookings', $this->booking(['coach_id' => 'stf-sena', 'start' => '09:30', 'end' => '10:30']))->assertStatus(422);
        $this->postJson('/api/bookings', $this->booking(['court_ids' => ['court-g2'], 'start' => '08:30', 'end' => '09:30']))->assertStatus(422);
        // Minggu kedua bentrok: tidak ada satu pun sesi yang tersimpan.
        $this->postJson('/api/bookings', $this->booking(['date' => '2027-02-24', 'repeat_weeks' => 2]))->assertStatus(422);
        $this->assertSame(1, BookingSession::count());

        // Bersebelahan tidak bentrok.
        $this->book(['start' => '10:00', 'end' => '11:00']);
    }

    public function test_cancelled_slot_is_free_and_cannot_be_reactivated_over_a_new_booking(): void
    {
        $this->login();
        $first = $this->book();
        $this->patchJson("/api/court-sessions/{$first->id}", ['status' => 'cancelled'])->assertOk();
        $this->book();

        $this->patchJson("/api/court-sessions/{$first->id}", ['status' => 'scheduled'])->assertStatus(422);
    }

    public function test_front_office_may_book_but_not_discount(): void
    {
        $this->login('222222');
        $session = $this->book();

        $this->postJson('/api/bookings', $this->booking(['start' => '12:00', 'end' => '13:00', 'court_pct' => 100]))->assertForbidden();
        $this->postJson('/api/bookings', $this->booking(['start' => '12:00', 'end' => '13:00', 'scheme' => 'owner']))->assertForbidden();
        $this->patchJson("/api/court-sessions/{$session->id}", ['status' => 'done', 'ballboy_id' => 'stf-dodo'])->assertOk();
        $this->assertSame(30000, $session->refresh()->ballboy_commission);
    }

    public function test_front_office_cannot_turn_paid_money_into_customer_credit(): void
    {
        $this->login('222222');
        $paid = $this->book(['channel' => 'ayo']);
        $unpaid = $this->book(['start' => '11:00', 'end' => '12:00']);
        $this->postJson("/api/bookings/{$paid->booking_id}/settle-ayo")->assertOk();

        foreach (['no_show', 'rescheduled'] as $status) {
            $this->patchJson("/api/court-sessions/{$paid->id}", ['status' => $status])->assertForbidden();
        }
        $this->assertSame('scheduled', $paid->refresh()->status->value);
        $this->assertDatabaseCount('customer_credits', 0);

        // Tanpa uang yang dilepas, front office tetap boleh; sesi terbayar tetap bisa ditandai selesai.
        $this->patchJson("/api/court-sessions/{$unpaid->id}", ['status' => 'no_show'])->assertOk();
        $this->patchJson("/api/court-sessions/{$paid->id}", ['status' => 'done'])->assertOk();

        // Akses penuh tetap bisa, dan uangnya menjadi saldo.
        $this->login('111111');
        $this->patchJson("/api/court-sessions/{$paid->id}", ['status' => 'no_show'])->assertOk();
        $this->assertDatabaseCount('customer_credits', 1);
    }

    public function test_editing_notes_keeps_the_old_price_and_moving_the_session_reprices_it(): void
    {
        $this->login();
        $session = $this->book();
        CourtRate::where('applies_to', 'coaching')->update(['price_per_hour' => 200000]);

        $this->putJson("/api/court-sessions/{$session->id}", ['notes' => 'bawa raket', 'date' => self::WEEKDAY, 'start' => '09:00', 'end' => '10:00', 'court_id' => 'court-g1', 'coach_id' => 'stf-nara', 'participants' => 2])->assertOk();
        $this->assertSame(100000, $session->refresh()->court_fee_net);

        $this->putJson("/api/court-sessions/{$session->id}", ['end' => '11:00', 'preview' => true])->assertOk()->assertJson(['old_total' => 450000, 'total' => 1100000]);
        $this->assertSame('10:00', substr($session->refresh()->end_time, 0, 5));

        $this->putJson("/api/court-sessions/{$session->id}", ['end' => '11:00'])->assertOk();
        $this->assertSame(400000, $session->refresh()->court_fee_net);
    }

    public function test_visitor_sees_first_names_only_and_cannot_read_or_write_bookings(): void
    {
        $this->login();
        $this->book(['customer_name' => 'Uji Dua', 'phone' => '0800000001']);
        $this->deleteJson('/api/desk/session')->assertOk();

        $board = $this->getJson('/api/public-board?from='.self::WEEKDAY.'&to='.self::WEEKDAY)->assertOk();
        $board->assertJsonPath('sessions.0.customer', 'Uji')->assertDontSee('62800000001')->assertDontSee('450000');

        $this->getJson('/api/snapshot')->assertUnauthorized();
        $this->postJson('/api/bookings', $this->booking())->assertUnauthorized();
    }

    public function test_delete_keeps_a_trace_and_frees_the_slot(): void
    {
        $this->login();
        $session = $this->book();

        $this->deleteJson('/api/court-sessions', ['p_ids' => [$session->id]])->assertOk()->assertJson(['deleted' => 1]);
        $this->assertSoftDeleted($session);
        $this->book();
    }
}
