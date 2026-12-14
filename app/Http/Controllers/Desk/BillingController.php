<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Billing\BillingService;
use App\Domain\Booking\CustomerService;
use App\Http\Controllers\Controller;
use App\Models\AcademyPlan;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Tagihan dan pembayaran: akses penuh (middleware desk:full), kecuali pelunasan AYO. */
class BillingController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function forBooking(Booking $booking): JsonResponse
    {
        return response()->json($this->billing->invoiceForBooking($booking, $this->staff())->id);
    }

    /** Booking dari aplikasi AYO sudah dibayar di sana (fn_settle_ayo). Boleh oleh front office. */
    public function settleAyo(Booking $booking): JsonResponse
    {
        if ($booking->channel !== 'ayo') {
            return response()->json(['skipped' => true]);
        }

        return response()->json(DB::transaction(function () use ($booking) {
            Customer::whereKey($booking->customer_id)->lockForUpdate()->get();
            $invoice = $this->billing->invoiceForBooking($booking, $this->staff());
            $due = $this->billing->outstanding($invoice);

            if ($due > 0) {
                $this->billing->recordPayment($invoice, ['amount' => $due, 'method' => 'ayo', 'paid_at' => null, 'reference' => 'AYO', 'proof_path' => null], $this->staff());
            }

            return ['invoice_id' => $invoice->id, 'paid' => max(0, $due)];
        }));
    }

    /** fn_create_combined_invoice dan fn_create_invoice. */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateItems($request) + $request->validate([
            'p_customer' => ['required', Rule::exists('customers', 'id')],
            'p_due_on' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $result = $this->billing->gather(null, $data['p_customer'], $data['p_session_ids'] ?? [], $data['p_enrollment_ids'] ?? [], $data['p_due_on'] ?? null, $this->staff());

        return response()->json(['ok' => true, 'invoice_id' => $result['invoice']->id, 'voided' => $result['voided']]);
    }

    public function addItems(Request $request, Invoice $invoice): JsonResponse
    {
        $data = $this->validateItems($request);
        $result = $this->billing->gather($invoice, $invoice->customer_id, $data['p_session_ids'] ?? [], $data['p_enrollment_ids'] ?? [], null, $this->staff());

        return response()->json(['ok' => true, 'added' => $result['added'], 'voided' => $result['voided']]);
    }

    public function removeItem(Request $request, Invoice $invoice): JsonResponse
    {
        $data = $request->validate(['p_session' => ['nullable', 'string'], 'p_enrollment' => ['nullable', 'string']]);

        if ($invoice->items()->count() <= 1) {
            return response()->json(['error' => __('desk.billing.last_item')], 422);
        }

        if (! empty($data['p_session'])) {
            $invoice->items()->where('session_id', $data['p_session'])->delete();
        } elseif (! empty($data['p_enrollment'])) {
            $invoice->items()->where('enrollment_id', $data['p_enrollment'])->delete();
        }

        return response()->json(['ok' => true]);
    }

    /** Tandai terkirim lewat WA, atau batalkan invoice. */
    public function patch(Request $request, Invoice $invoice): JsonResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(['sent', 'void'])]])['status'];

        // Invoice yang sudah dibatalkan tidak dihidupkan lagi.
        if ($invoice->status !== 'void') {
            $invoice->update($status === 'sent' ? ['status' => 'sent', 'wa_sent_at' => now()] : ['status' => 'void']);
        }

        return response()->json(['ok' => true]);
    }

    public function pay(Request $request, Invoice $invoice): JsonResponse
    {
        $data = $request->validate([
            'p_amount' => ['required', 'integer', 'between:1,1000000000'],
            'p_method' => ['required', Rule::in(['transfer', 'qris', 'cash', 'ayo'])],
            'p_paid_at' => ['nullable', 'date'],
            'p_reference' => ['nullable', 'string', 'max:100'],
            // Hanya berkas yang dibuat server saat unggah (SR-18).
            'p_proof_path' => ['nullable', 'regex:'.ProofController::PATH_PATTERN],
        ]);

        return response()->json($this->billing->recordPayment($invoice, [
            'amount' => (int) $data['p_amount'],
            'method' => $data['p_method'],
            'paid_at' => $data['p_paid_at'] ?? null,
            'reference' => $data['p_reference'] ?? null,
            'proof_path' => $data['p_proof_path'] ?? null,
        ], $this->staff())->id);
    }

    public function payer(Request $request, Payment $payment): JsonResponse
    {
        $payment->update($request->validate(['payer_name' => ['nullable', 'string', 'max:120']]));

        return response()->json(['ok' => true]);
    }

    /** Pendaftaran Academy (fn_save_enrollment). Jadwal rutinnya belum dipindahkan. */
    public function enroll(Request $request, CustomerService $customers): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', Rule::exists('academy_plans', 'id')],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'batch_label' => ['nullable', 'string', 'max:100'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'quota' => ['nullable', 'integer', 'between:1,200'],
            'price' => ['nullable', 'integer', 'between:0,1000000000'],
            'make_invoice' => ['nullable', 'boolean'],
            'rule_ids' => ['nullable', 'array', 'max:20'],
            'rule_ids.*' => ['string', Rule::exists('recurring_rules', 'id')],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $result = DB::transaction(function () use ($data, $customers) {
            $customer = isset($data['customer_id']) ? Customer::findOrFail($data['customer_id']) : $customers->findOrCreate($data['customer_name'], $data['phone'] ?? null);

            return $this->billing->enroll($customer, AcademyPlan::findOrFail($data['plan_id']), $data, $this->staff());
        });

        return response()->json(['ok' => true, 'ends_on' => $result['enrollment']->ends_on, 'invoice_id' => $result['invoice']?->id]);
    }

    /** @return array{p_session_ids?: list<string>, p_enrollment_ids?: list<string>} */
    private function validateItems(Request $request): array
    {
        return $request->validate([
            'p_session_ids' => ['nullable', 'array', 'max:200'],
            'p_session_ids.*' => ['string', Rule::exists('booking_sessions', 'id')->whereNull('deleted_at')],
            'p_enrollment_ids' => ['nullable', 'array', 'max:50'],
            'p_enrollment_ids.*' => ['string', Rule::exists('academy_enrollments', 'id')],
        ]);
    }

    private function staff(): string
    {
        return Auth::guard('desk')->user()->name;
    }
}
