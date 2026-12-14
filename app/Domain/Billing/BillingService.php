<?php

namespace App\Domain\Billing;

use App\Models\AcademyEnrollment;
use App\Models\AcademyPlan;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\Customer;
use App\Models\CustomerCredit;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\RecurringRule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Invoice, pembayaran, dan saldo. Mengikuti perilaku v6 (patch 9 bagian 12 dan layar aplikasinya);
 * fn_record_payment dan fn_create_invoice asli tidak tersedia (OQ-39).
 */
class BillingService
{
    /** Invoice yang masih berlaku untuk booking ini, atau yang baru berisi semua sesi yang bisa ditagih. */
    public function invoiceForBooking(Booking $booking, string $createdBy): Invoice
    {
        return DB::transaction(function () use ($booking, $createdBy) {
            Customer::whereKey($booking->customer_id)->lockForUpdate()->get();

            $sessions = $booking->sessions()->orderBy('session_date')->orderBy('start_time')->get();
            $existing = Invoice::where('status', '!=', 'void')
                ->whereHas('items', fn ($query) => $query->whereIn('session_id', $sessions->modelKeys()))
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $billable = $sessions->filter(fn (BookingSession $session) => self::sessionTotal($session) > 0);

            if ($billable->isEmpty()) {
                $this->fail('nothing_to_bill');
            }

            $today = today()->toDateString();
            $invoice = $this->newInvoice($booking->customer_id, max($billable->first()->session_date, $today), $createdBy);
            $billable->each(fn (BookingSession $session) => $this->addSessionItem($invoice, $session));

            return $invoice;
        });
    }

    /**
     * Pindahkan sesi/paket ke sebuah invoice (baru atau yang ada). Invoice asal yang jadi kosong dibatalkan.
     *
     * @param  list<string>  $sessionIds
     * @param  list<string>  $enrollmentIds
     * @return array{invoice: Invoice, added: int, voided: list<string>}
     */
    public function gather(?Invoice $invoice, string $customerId, array $sessionIds, array $enrollmentIds, ?string $dueOn, string $createdBy): array
    {
        if ($sessionIds === [] && $enrollmentIds === []) {
            $this->fail('pick_items');
        }

        return DB::transaction(function () use ($invoice, $customerId, $sessionIds, $enrollmentIds, $dueOn, $createdBy) {
            Customer::whereKey($customerId)->lockForUpdate()->get();

            if ($invoice?->status === 'void') {
                $this->fail('invoice_void');
            }

            $sessions = BookingSession::with('booking')->whereKey($sessionIds)->orderBy('session_date')->orderBy('start_time')->get();
            $enrollments = AcademyEnrollment::whereKey($enrollmentIds)->get();

            if ($sessions->contains(fn (BookingSession $s) => $s->booking->customer_id !== $customerId)
                || $enrollments->contains(fn (AcademyEnrollment $e) => $e->customer_id !== $customerId)) {
                $this->fail('same_customer');
            }

            $invoice ??= $this->newInvoice($customerId, $dueOn, $createdBy);
            $added = 0;
            $sources = [];

            foreach (['session_id' => $sessions, 'enrollment_id' => $enrollments] as $column => $records) {
                foreach ($records as $record) {
                    $others = InvoiceItem::where($column, $record->id)->where('invoice_id', '!=', $invoice->id)
                        ->whereIn('invoice_id', Invoice::where('status', '!=', 'void')->select('id'))->get();
                    $sources = [...$sources, ...$others->pluck('invoice_id')];
                    $others->each->delete();

                    if (! $invoice->items()->where($column, $record->id)->exists()) {
                        $column === 'session_id' ? $this->addSessionItem($invoice, $record) : $this->addEnrollmentItem($invoice, $record);
                        $added++;
                    }
                }
            }

            return ['invoice' => $invoice, 'added' => $added, 'voided' => $this->voidEmpty($sources, 'Digabung ke '.$invoice->number)];
        });
    }

    /** @param array{amount: int, method: string, paid_at: ?string, reference: ?string, proof_path: ?string} $data */
    public function recordPayment(Invoice $invoice, array $data, string $createdBy): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $createdBy) {
            // Satu pembayaran per customer pada satu waktu, supaya alokasi tidak dobel.
            Customer::whereKey($invoice->customer_id)->lockForUpdate()->get();

            if ($invoice->refresh()->status === 'void') {
                $this->fail('invoice_void');
            }

            $payment = Payment::create([
                'customer_id' => $invoice->customer_id,
                'invoice_id' => $invoice->id,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'paid_at' => $data['paid_at'] === null ? now() : Carbon::parse($data['paid_at'])->setTimezone(config('app.timezone')),
                'reference' => $data['reference'],
                'proof_path' => $data['proof_path'],
                'created_by' => $createdBy,
            ]);
            $left = $payment->amount;

            foreach ($invoice->items()->orderBy('id')->get() as $item) {
                $part = min($left, max(0, $this->itemOutstanding($item)));

                if ($part > 0) {
                    PaymentAllocation::create(['payment_id' => $payment->id, 'session_id' => $item->session_id, 'enrollment_id' => $item->enrollment_id, 'amount' => $part]);
                    $left -= $part;
                }
            }

            if ($left > 0) {
                $this->addCredit($invoice->customer_id, $left, 'overpayment', 'Kelebihan bayar');
            }

            return $payment;
        });
    }

    public function outstanding(Invoice $invoice): int
    {
        return $invoice->status === 'void' ? 0 : (int) $invoice->items()->get()->sum(fn (InvoiceItem $item) => $this->itemOutstanding($item));
    }

    /** Uang yang sudah masuk untuk sesi yang tidak jadi ditagih menjadi saldo customer. */
    public function release(BookingSession $session, string $note): int
    {
        $paid = (int) PaymentAllocation::where('session_id', $session->id)->sum('amount');

        if ($paid > 0) {
            PaymentAllocation::where('session_id', $session->id)->delete();
            $this->addCredit(
                $session->booking->customer_id, $paid, 'cancelled_session',
                $note.' '.Carbon::parse($session->session_date)->format('d/m').' '.substr($session->start_time, 0, 5), $session->id,
            );
        }

        return $paid;
    }

    /** Sebelum sesi dihapus: lepas uangnya, buang baris invoicenya, batalkan invoice yang jadi kosong. */
    public function detach(BookingSession $session): int
    {
        $credit = $this->release($session, 'Sesi dihapus:');
        $invoiceIds = InvoiceItem::where('session_id', $session->id)->pluck('invoice_id')->all();
        InvoiceItem::where('session_id', $session->id)->delete();
        $this->voidEmpty($invoiceIds, null);

        return $credit;
    }

    /** Harga atau jadwal sesi berubah: baris invoice yang masih berlaku ikut diperbarui. */
    public function reprice(BookingSession $session): void
    {
        InvoiceItem::where('session_id', $session->id)
            ->whereIn('invoice_id', Invoice::where('status', '!=', 'void')->select('id'))
            ->update(['amount' => self::sessionTotal($session), 'description' => $this->describe($session)]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{enrollment: AcademyEnrollment, invoice: ?Invoice}
     */
    public function enroll(Customer $customer, AcademyPlan $plan, array $data, string $createdBy): array
    {
        return DB::transaction(function () use ($customer, $plan, $data, $createdBy) {
            $start = $data['starts_on'] ?? today()->toDateString();
            $enrollment = AcademyEnrollment::create([
                'customer_id' => $customer->id,
                'plan_id' => $plan->id,
                'batch_label' => $data['batch_label'] ?? null,
                'starts_on' => $start,
                'ends_on' => $data['ends_on'] ?? Carbon::parse($start)->addDays(30 * $plan->duration_months)->toDateString(),
                'quota' => $data['quota'] ?? $plan->sessions_per_month,
                'agreed_price' => $data['price'] ?? $plan->standard_price,
                'rule_ids' => $data['rule_ids'] ?? [],
            ]);

            // Murid ikut jadwal berulang yang dipilih; sesi yang dibuat sesudah ini memuat namanya.
            foreach (RecurringRule::whereKey($enrollment->rule_ids)->lockForUpdate()->get() as $rule) {
                $rule->update(['participants' => array_values(array_unique([...$rule->participants, $customer->id]))]);
            }
            $invoice = empty($data['make_invoice']) ? null
                : $this->gather(null, $customer->id, [], [$enrollment->id], $data['due_on'] ?? null, $createdBy)['invoice'];

            return ['enrollment' => $enrollment, 'invoice' => $invoice];
        });
    }

    public static function sessionTotal(BookingSession $session): int
    {
        return $session->status->occupiesSlot() && ! $session->trashed()
            ? $session->court_fee_net + $session->coaching_fee_net + $session->addon_total
            : 0;
    }

    private function itemOutstanding(InvoiceItem $item): int
    {
        if ($item->session_id !== null) {
            $session = BookingSession::find($item->session_id);

            return $session === null ? 0 : self::sessionTotal($session) - (int) PaymentAllocation::where('session_id', $item->session_id)->sum('amount');
        }

        return (int) AcademyEnrollment::whereKey($item->enrollment_id)->value('agreed_price')
            - (int) PaymentAllocation::where('enrollment_id', $item->enrollment_id)->sum('amount');
    }

    private function newInvoice(string $customerId, ?string $dueOn, string $createdBy): Invoice
    {
        $seq = (int) Invoice::orderByDesc('seq')->lockForUpdate()->value('seq') + 1;

        return Invoice::create([
            'seq' => $seq,
            'number' => 'INV/'.today()->format('Ym').'/'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'customer_id' => $customerId,
            'issued_on' => today()->toDateString(),
            'due_on' => $dueOn ?? today()->addDays(3)->toDateString(),
            'status' => 'draft',
            'created_by' => $createdBy,
        ]);
    }

    private function addSessionItem(Invoice $invoice, BookingSession $session): void
    {
        $invoice->items()->create(['session_id' => $session->id, 'description' => $this->describe($session), 'amount' => self::sessionTotal($session)]);
    }

    private function addEnrollmentItem(Invoice $invoice, AcademyEnrollment $enrollment): void
    {
        $name = AcademyPlan::find($enrollment->plan_id)?->name;
        $batch = $enrollment->batch_label ? " ({$enrollment->batch_label})" : '';
        $invoice->items()->create(['enrollment_id' => $enrollment->id, 'description' => $name.$batch, 'amount' => $enrollment->agreed_price]);
    }

    private function describe(BookingSession $session): string
    {
        return $session->session_date.' '.substr($session->start_time, 0, 5).'-'.substr($session->end_time, 0, 5).' - '.$session->booking->classType->name;
    }

    private function addCredit(string $customerId, int $amount, string $kind, string $note, ?string $sessionId = null): void
    {
        CustomerCredit::create(['customer_id' => $customerId, 'amount' => $amount, 'kind' => $kind, 'note' => $note, 'session_id' => $sessionId, 'created_at' => now()]);
    }

    /**
     * @param  array<int, string>  $invoiceIds
     * @return list<string> nomor invoice yang dibatalkan
     */
    private function voidEmpty(array $invoiceIds, ?string $note): array
    {
        $voided = [];

        foreach (Invoice::whereKey(array_unique($invoiceIds))->where('status', '!=', 'void')->whereDoesntHave('items')->get() as $invoice) {
            $invoice->update(['status' => 'void', 'notes' => $note ?? $invoice->notes]);
            $voided[] = $invoice->number;
        }

        return $voided;
    }

    private function fail(string $key): never
    {
        throw ValidationException::withMessages(['billing' => __('desk.billing.'.$key)]);
    }
}
