<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Billing\BillingService;
use App\Domain\Booking\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademyEnrollment;
use App\Models\AcademyPlan;
use App\Models\BookingSession;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\StaffMember;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Laporan v6: pemasukan, coaching, ball boy. */
class ReportController extends Controller
{
    public function income(Request $request): JsonResponse
    {
        $range = $this->range($request);
        $payments = Payment::whereBetween('paid_at', [$range['p_from'].' 00:00:00', $range['p_to'].' 23:59:59'])->orderBy('paid_at')->get();
        $allocations = PaymentAllocation::whereIn('payment_id', $payments->modelKeys())->get();
        $sessions = BookingSession::withTrashed()->with('booking.classType')->whereKey($allocations->pluck('session_id')->filter())->get()->keyBy('id');
        $plans = AcademyEnrollment::whereKey($allocations->pluck('enrollment_id')->filter())->pluck('plan_id', 'id');
        $planNames = AcademyPlan::pluck('name', 'id');
        $customers = Customer::whereKey($payments->pluck('customer_id'))->pluck('full_name', 'id');
        $invoices = Invoice::whereKey($payments->pluck('invoice_id')->filter())->pluck('number', 'id');
        $covers = $allocations->groupBy('payment_id')->map(fn ($rows) => $rows->map(function (PaymentAllocation $allocation) use ($sessions, $plans, $planNames) {
            if ($allocation->enrollment_id !== null) {
                return 'Academy '.($planNames[$plans[$allocation->enrollment_id] ?? ''] ?? '');
            }

            $session = $sessions->get($allocation->session_id);

            return $session === null ? '' : $session->booking->classType->name.' '.Carbon::parse($session->session_date)->locale('id')->translatedFormat('j M');
        })->filter()->implode(', '));

        return response()->json($payments->map(fn (Payment $payment) => [
            'payment_id' => $payment->id,
            'paid_at' => $payment->paid_at->toIso8601String(),
            'paid_on' => $payment->paid_at->toDateString(),
            'amount' => $payment->amount,
            'method' => $payment->method,
            'reference' => $payment->reference,
            'proof_path' => $payment->proof_path,
            'payer' => $payment->payer_name,
            'customer' => $customers[$payment->customer_id] ?? null,
            'invoices' => $invoices[$payment->invoice_id] ?? null,
            'covers' => $covers[$payment->id] ?? '',
        ])->values());
    }

    public function coaching(Request $request): JsonResponse
    {
        $range = $this->range($request);
        $coach = $request->validate(['p_coach' => ['nullable', Rule::exists('staff', 'id')]])['p_coach'] ?? null;
        $sessions = $this->sessions($request, $range)->whereNotNull('coach_id')
            ->when($coach, fn ($all) => $all->where('coach_id', $coach));
        [$staff, $courts] = $this->names($sessions);
        $paid = PaymentAllocation::whereIn('session_id', $sessions->modelKeys())->get()->groupBy('session_id')->map->sum('amount');

        return response()->json($sessions->map(function (BookingSession $session) use ($staff, $courts, $paid) {
            $total = BillingService::sessionTotal($session);
            $done = (int) ($paid[$session->id] ?? 0);

            return $this->row($session, $courts) + [
                'people' => $session->participants->pluck('full_name')->implode(', ') ?: $session->booking->customer->full_name,
                'coach' => $staff[$session->coach_id] ?? null,
                'coaching_list' => $session->coaching_fee_list,
                'coaching_net' => $session->coaching_fee_net,
                'court_net' => $session->court_fee_net,
                'addon' => $session->addon_total,
                'total' => $total,
                'status' => $session->status->value,
                'pay_status' => ! $session->status->occupiesSlot() ? 'batal' : ($total - $done <= 0 ? 'lunas' : ($done > 0 ? 'dp' : 'belum_bayar')),
                'commission' => $session->coach_commission,
            ];
        })->values());
    }

    public function ballboy(Request $request): JsonResponse
    {
        $sessions = $this->sessions($request, $this->range($request))->whereNotNull('ballboy_id');
        [$staff, $courts] = $this->names($sessions);

        return response()->json($sessions->map(fn (BookingSession $session) => $this->row($session, $courts) + [
            'ballboy' => $staff[$session->ballboy_id] ?? null,
            'customer' => $session->booking->customer->full_name,
            'billed' => $session->addon_total,
            'commission' => $session->ballboy_commission,
        ])->values());
    }

    /** @return array{p_from: string, p_to: string} */
    private function range(Request $request): array
    {
        return $request->validate(['p_from' => ['required', 'date_format:Y-m-d'], 'p_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:p_from']]);
    }

    /**
     * Bawaannya hanya sesi selesai; kalau tidak, semua sesi yang tidak batal.
     *
     * @param  array{p_from: string, p_to: string}  $range
     * @return Collection<int, BookingSession>
     */
    private function sessions(Request $request, array $range): Collection
    {
        $statuses = $request->boolean('p_only_done', true) ? [SessionStatus::Done] : SessionStatus::occupying();

        return BookingSession::with(['booking.classType', 'booking.customer', 'participants'])
            ->whereBetween('session_date', [$range['p_from'], $range['p_to']])
            ->whereIn('status', $statuses)
            ->orderBy('session_date')->orderBy('start_time')->get();
    }

    /** @return array{0: \Illuminate\Support\Collection<string, string>, 1: \Illuminate\Support\Collection<string, string>} nama staf, nama court */
    private function names(Collection $sessions): array
    {
        return [StaffMember::pluck('name', 'id'), Court::whereKey($sessions->pluck('court_id')->filter())->pluck('name', 'id')];
    }

    /**
     * @param  \Illuminate\Support\Collection<string, string>  $courts
     * @return array<string, mixed>
     */
    private function row(BookingSession $session, \Illuminate\Support\Collection $courts): array
    {
        return [
            'class' => $session->booking->classType->name,
            'date' => $session->session_date,
            'start' => substr($session->start_time, 0, 5),
            'end' => substr($session->end_time, 0, 5),
            'court' => $courts[$session->court_id] ?? 'Off-Court',
            'hours' => (strtotime($session->end_time) - strtotime($session->start_time)) / 3600,
        ];
    }
}
