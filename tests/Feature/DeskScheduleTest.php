<?php

namespace Tests\Feature;

use App\Models\BallboyShift;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\CustomerCredit;
use App\Models\RecurringRule;
use App\Models\ReminderLog;
use App\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo('2027-03-01 08:00'); // Senin
        $this->login();
    }

    private function login(string $code = '111111'): void
    {
        $this->postJson('/api/desk/session', ['code' => $code])->assertOk();
    }

    private function rule(array $override = []): array
    {
        return $this->postJson('/api/recurring-rules', $override + [
            'class_type_id' => 'cls-duo', 'weekday' => 3, 'start' => '09:00', 'end' => '10:00', 'court_id' => 'court-g1',
            'coach_id' => 'stf-nara', 'customer_name' => 'Uji Rutin', 'participant_count' => 2, 'valid_from' => '2027-03-03',
        ])->assertOk()->json();
    }

    public function test_four_weeks_are_created_and_conflicting_dates_are_skipped(): void
    {
        $this->postJson('/api/bookings', [
            'class_type_id' => 'cls-duo', 'date' => '2027-03-10', 'start' => '09:00', 'end' => '10:00',
            'court_ids' => ['court-g1'], 'coach_id' => 'stf-nara', 'customer_name' => 'Uji Lain', 'participant_count' => 2,
        ])->assertOk();

        $result = $this->rule();

        $this->assertSame(3, $result['created']);
        $this->assertSame(['10 Mar'], $result['conflicts']);
        $this->assertSame('2027-03-30', $result['until']);
        $this->assertSame(3, Booking::whereNotNull('rule_id')->count());
    }

    public function test_extend_does_not_repeat_dates_and_stop_cancels_later_sessions(): void
    {
        $this->rule();
        $rule = RecurringRule::sole();

        $this->postJson("/api/recurring-rules/{$rule->id}/actions", ['p_action' => 'extend', 'p_until' => '2027-04-14'])
            ->assertOk()->assertJson(['created' => 3]);

        $first = BookingSession::orderBy('session_date')->first();
        $invoice = $this->postJson("/api/bookings/{$first->booking_id}/invoice")->assertOk()->json();
        $this->postJson("/api/invoices/{$invoice}/payments", ['p_amount' => 450000, 'p_method' => 'cash'])->assertOk();

        $this->postJson("/api/recurring-rules/{$rule->id}/actions", ['p_action' => 'stop', 'p_until' => '2027-03-02'])
            ->assertOk()->assertJson(['cancelled' => 7]);

        $this->assertFalse($rule->refresh()->active);
        $this->assertSame(450000, (int) CustomerCredit::where('kind', 'cancelled_session')->sum('amount'));
    }

    public function test_shift_is_copied_and_ball_boys_are_assigned_without_double_booking(): void
    {
        $ballboy = StaffMember::where('role', 'ballboy')->orderBy('id')->firstOrFail();
        $this->rule(['use_ballboy' => true]);
        $this->rule(['use_ballboy' => true, 'court_id' => 'court-g2', 'coach_id' => null, 'class_type_id' => 'cls-rental', 'customer_name' => 'Uji Sewa']);

        $this->putJson('/api/shifts', ['p_staff' => $ballboy->id, 'p_dates' => ['2027-03-03'], 'p_start' => '07:00', 'p_end' => '15:00'])->assertOk();
        $this->postJson('/api/shifts/copy-week', ['p_from' => '2027-03-01', 'p_to' => '2027-03-08'])->assertOk()->assertJson(['copied' => 1]);
        $this->assertSame(2, BallboyShift::count());

        // Dua sesi bersamaan, satu ball boy: hanya satu yang dapat.
        $this->postJson('/api/shifts/assign', ['p_from' => '2027-03-03', 'p_to' => '2027-03-07'])->assertOk()->assertExactJson([1]);
        $session = BookingSession::whereNotNull('ballboy_id')->sole();
        $this->assertGreaterThan(0, $session->ballboy_commission);

        $this->putJson('/api/shifts', ['p_staff' => $ballboy->id, 'p_dates' => ['2027-03-03'], 'p_start' => null, 'p_end' => null])->assertOk();
        $this->assertSame(1, BallboyShift::count());
    }

    public function test_reports_come_from_the_database(): void
    {
        $this->rule();
        $first = BookingSession::orderBy('session_date')->first();
        $invoice = $this->postJson("/api/bookings/{$first->booking_id}/invoice")->assertOk()->json();
        $this->postJson("/api/invoices/{$invoice}/payments", ['p_amount' => 200000, 'p_method' => 'cash'])->assertOk();
        $this->patchJson("/api/court-sessions/{$first->id}", ['status' => 'done'])->assertOk();

        $this->getJson('/api/reports/income?p_from=2027-03-01&p_to=2027-03-31')
            ->assertOk()->assertJsonPath('0.amount', 200000)->assertJsonPath('0.customer', 'Uji Rutin');
        $this->getJson('/api/reports/coaching?p_from=2027-03-01&p_to=2027-03-31&p_only_done=1')
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.pay_status', 'dp')->assertJsonPath('0.total', 450000);
        $this->getJson('/api/reports/coaching?p_from=2027-03-01&p_to=2027-03-31&p_only_done=0')->assertOk()->assertJsonCount(4);
        $this->getJson('/api/reports/ballboy?p_from=2027-03-01&p_to=2027-03-31&p_only_done=0')->assertOk()->assertJsonCount(0);
    }

    public function test_academy_student_joins_the_chosen_schedule(): void
    {
        $this->rule();
        $rule = RecurringRule::sole();

        $this->postJson('/api/enrollments', ['plan_id' => 'plan-4', 'customer_name' => 'Uji Murid', 'rule_ids' => [$rule->id]])->assertOk();

        $this->assertCount(2, $rule->refresh()->participants);
    }

    public function test_front_office_may_only_log_reminders(): void
    {
        $this->rule();
        $this->login('222222');

        $this->postJson('/api/reminders', ['kind' => 'ticket', 'channel' => 'whatsapp', 'customer_id' => Booking::first()->customer_id])->assertOk();
        $this->assertSame(1, ReminderLog::count());
        $this->postJson('/api/recurring-rules', [])->assertForbidden();
        $this->putJson('/api/shifts', [])->assertForbidden();
        $this->getJson('/api/reports/income?p_from=2027-03-01&p_to=2027-03-31')->assertForbidden();
        $this->getJson('/api/snapshot')->assertOk()->assertJsonPath('recurring_rules', [])->assertJsonPath('ballboy_shifts', []);
    }
}
