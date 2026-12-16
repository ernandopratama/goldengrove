<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Booking\OnlineBookingService;
use App\Domain\Booking\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademyEnrollment;
use App\Models\BallboyShift;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\Court;
use App\Models\Customer;
use App\Models\CustomerCredit;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\RecurringRule;
use App\Models\ReminderLog;
use App\Models\StaffMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ScheduleController extends Controller
{
    private const MAX_DAYS = 62;

    /** Jadwal untuk pengunjung: nama depan saja, tanpa uang dan nomor WA (fn_public_board). */
    public function public(Request $request): JsonResponse
    {
        app(OnlineBookingService::class)->expire();

        $data = $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $to = min($data['to'], Carbon::parse($data['from'])->addDays(self::MAX_DAYS)->toDateString());

        $sessions = BookingSession::with(['booking.customer', 'booking.classType'])
            ->whereBetween('session_date', [$data['from'], $to])
            ->whereIn('status', SessionStatus::occupying())
            ->orderBy('session_date')->orderBy('start_time')
            ->get();
        $courts = Court::where('is_active', true)->orderBy('sort_order')->get();
        $coaches = StaffMember::pluck('name', 'id');

        return response()->json([
            'courts' => $courts,
            'sessions' => $sessions->map(fn (BookingSession $session) => [
                'id' => $session->id,
                'date' => $session->session_date,
                'start' => substr($session->start_time, 0, 5),
                'end' => substr($session->end_time, 0, 5),
                'court_id' => $session->court_id,
                'court' => $courts->firstWhere('id', $session->court_id)->name ?? 'Off-Court',
                'coach' => $coaches[$session->coach_id] ?? null,
                'status' => $session->status->value,
                'category' => $session->booking->classType->category,
                'class' => $session->booking->classType->name,
                'customer' => explode(' ', $session->booking->customer->full_name)[0],
            ]),
        ]);
    }

    /**
     * Data jadwal untuk staf. Selama tagihan belum pindah ke server, tampilan v6 menyalinnya
     * ke penyimpanan browser untuk digabung dengan data uang tiruan.
     */
    public function snapshot(): JsonResponse
    {
        app(OnlineBookingService::class)->expire();

        // Rincian pembayaran, saldo, dan pendaftaran Academy hanya untuk akses penuh.
        $full = Auth::guard('desk')->user()->role->hasFullAccess();

        $used = Package::usingSessions()->selectRaw('package_id, count(*) as total')->groupBy('package_id')->pluck('total', 'package_id');

        return response()->json([
            // Front office ikut menerimanya supaya bisa memilih paket saat booking.
            'packages' => Package::orderBy('created_at')->get()->map(fn (Package $package) => [
                ...$package->only(['id', 'customer_id', 'name', 'total_sessions', 'expires_on']),
                'used_sessions' => (int) ($used[$package->id] ?? 0),
                'discount_scheme' => 'package',
                'status' => 'active',
            ]),
            'invoices' => $full ? Invoice::orderBy('seq')->get(['id', 'number', 'customer_id', 'issued_on', 'due_on', 'status', 'wa_sent_at', 'notes']) : [],
            'invoice_items' => $full ? InvoiceItem::orderBy('id')->get() : [],
            'payment_allocations' => $full ? PaymentAllocation::get() : [],
            'payments' => $full ? Payment::orderBy('paid_at')->get()->makeHidden(['created_at', 'updated_at', 'created_by']) : [],
            'customer_credits' => $full ? CustomerCredit::orderBy('created_at')->get() : [],
            'academy_enrollments' => $full ? AcademyEnrollment::orderBy('starts_on')->get() : [],
            'customers' => Customer::get(['id', 'code', 'full_name', 'phone', 'pricing_scheme', 'is_active', 'created_at']),
            'bookings' => Booking::get(['id', 'code', 'customer_id', 'class_type_id', 'channel', 'pricing_scheme', 'notes', 'created_by', 'created_at', 'rule_id']),
            'recurring_rules' => $full ? RecurringRule::orderBy('weekday')->orderBy('start_time')->get()->map(fn (RecurringRule $rule) => [
                ...$rule->makeHidden(['start_time', 'end_time', 'created_at', 'updated_at', 'created_by'])->toArray(),
                'start' => substr($rule->start_time, 0, 5),
                'end' => substr($rule->end_time, 0, 5),
            ]) : [],
            'ballboy_shifts' => $full ? BallboyShift::orderBy('shift_date')->orderBy('start_time')->get() : [],
            'reminder_log' => $full ? ReminderLog::orderBy('sent_at')->get(['id', 'kind', 'customer_id', 'session_id', 'invoice_id', 'sent_at']) : [],
            'sessions' => BookingSession::with('participants:id')->get()->map(fn (BookingSession $session) => [
                ...$session->makeHidden(['participants', 'created_at', 'updated_at', 'deleted_at'])->toArray(),
                'participants' => $session->participants->pluck('id'),
                // Front office tanpa angka uang (D-051).
                ...($full ? [] : array_fill_keys([
                    'court_fee_list', 'coaching_fee_list', 'court_discount_pct', 'coaching_discount_pct',
                    'court_fee_net', 'coaching_fee_net', 'addon_total', 'coach_commission', 'ballboy_commission',
                ], 0)),
            ]),
        ]);
    }
}
