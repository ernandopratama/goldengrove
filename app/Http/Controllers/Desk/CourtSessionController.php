<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Booking\BookingService;
use App\Domain\Booking\CustomerService;
use App\Domain\Booking\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\BookingSession;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Perubahan sesi yang sudah ada. Membatalkan dan menghapus hanya untuk akses penuh, seperti tombol di v6. */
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

        return response()->json($bookings->update($session, $given, (bool) ($data['preview'] ?? false)));
    }

    public function patch(Request $request, BookingSession $session, BookingService $bookings): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::enum(SessionStatus::class)],
            'ballboy_id' => ['sometimes', 'nullable', Rule::exists('staff', 'id')->where('role', 'ballboy')],
        ]);

        if (isset($data['status'])) {
            $status = SessionStatus::from($data['status']);
            abort_if($status === SessionStatus::Cancelled && ! Auth::guard('desk')->user()->role->hasFullAccess(), 403, __('desk.full_only'));
            $bookings->setStatus($session, $status);
        }

        if (array_key_exists('ballboy_id', $data)) {
            $bookings->setBallboy($session, $data['ballboy_id']);
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, BookingService $bookings): JsonResponse
    {
        $ids = $request->validate(['p_ids' => ['required', 'array', 'max:200'], 'p_ids.*' => ['string']])['p_ids'];

        return response()->json(['ok' => true] + $bookings->delete(array_values($ids)));
    }

    public function customer(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate(['p_name' => ['required', 'string', 'max:120'], 'p_phone' => ['nullable', 'string', 'max:30']]);
        $customer->update(['full_name' => CustomerService::cleanName($data['p_name']), 'phone' => CustomerService::normalizePhone($data['p_phone'] ?? null)]);

        return response()->json(['ok' => true]);
    }
}
