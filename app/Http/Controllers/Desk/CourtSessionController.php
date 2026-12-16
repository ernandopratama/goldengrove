<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Booking\BookingService;
use App\Domain\Booking\CustomerService;
use App\Domain\Booking\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\BookingSession;
use App\Models\Customer;
use App\Models\PaymentAllocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Perubahan sesi yang sudah ada. Yang melepas uang yang sudah masuk (batal, hapus) hanya untuk akses penuh. */
class CourtSessionController extends Controller
{
    public function update(Request $request, BookingSession $session, BookingService $bookings): JsonResponse
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start' => ['nullable', 'date_format:H:i', 'after_or_equal:06:00'],
            'end' => ['nullable', 'date_format:H:i', 'before_or_equal:22:00'],
            'court_id' => ['nullable', Rule::exists('courts', 'id')],
            'coach_id' => ['nullable', Rule::exists('staff', 'id')],
            'participants' => ['nullable', 'integer', 'between:1,20'],
            'class_id' => ['nullable', Rule::exists('class_types', 'id')],
            'notes' => ['nullable', 'string', 'max:500'],
            'preview' => ['nullable', 'boolean'],
        ]);
        // Input kosong menjadi null di Laravel; "court_id"/"coach_id" yang dikirim kosong berarti dilepas.
        $given = array_intersect_key($data, $request->all());

        $preview = (bool) ($data['preview'] ?? false);
        abort_if($preview && ! Auth::guard('desk')->user()->role->hasFullAccess(), 403, __('desk.full_only'));

        return response()->json($bookings->update($session, $given, $preview));
    }

    public function patch(Request $request, BookingSession $session, BookingService $bookings): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::enum(SessionStatus::class)],
            'ballboy_id' => ['sometimes', 'nullable', Rule::exists('staff', 'id')->where('role', 'ballboy')],
        ]);

        if (isset($data['status'])) {
            $status = SessionStatus::from($data['status']);
            $full = Auth::guard('desk')->user()->role->hasFullAccess();
            DB::transaction(function () use ($session, $status, $full, $bookings) {
                // Kunci yang sama dengan pelunasan, agar uang tidak masuk di antara pemeriksaan dan pelepasan.
                Customer::whereKey($session->booking->customer_id)->lockForUpdate()->get();
                // Status yang melepas uang menjadi saldo customer hanya untuk akses penuh.
                abort_if(! $full && ! $status->occupiesSlot() && PaymentAllocation::where('session_id', $session->id)->exists(), 403, __('desk.paid_full_only'));
                $bookings->setStatus($session, $status);
            });
        }

        if (array_key_exists('ballboy_id', $data)) {
            $bookings->setBallboy($session, $data['ballboy_id']);
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, BookingService $bookings): JsonResponse
    {
        $ids = $request->validate(['p_ids' => ['required', 'array', 'max:200'], 'p_ids.*' => ['string']])['p_ids'];

        $full = Auth::guard('desk')->user()->role->hasFullAccess();

        $result = DB::transaction(function () use ($ids, $full, $bookings) {
            // Kunci customer dulu, sama seperti pelunasan, agar uang tidak masuk di antara pemeriksaan dan penghapusan.
            Customer::whereKey(BookingSession::with('booking')->whereKey($ids)->get()->pluck('booking.customer_id'))->lockForUpdate()->get();
            abort_if(! $full && PaymentAllocation::whereIn('session_id', $ids)->exists(), 403, __('desk.paid_full_only'));

            return $bookings->delete(array_values($ids));
        });

        return response()->json(['ok' => true] + $result);
    }

    public function customer(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate(['p_name' => ['required', 'string', 'max:120'], 'p_phone' => ['nullable', 'string', 'max:30']]);
        $customer->update(['full_name' => CustomerService::cleanName($data['p_name']), 'phone' => CustomerService::normalizePhone($data['p_phone'] ?? null)]);

        return response()->json(['ok' => true]);
    }
}
