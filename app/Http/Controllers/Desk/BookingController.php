<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Booking\BookingService;
use App\Domain\Booking\CustomerService;
use App\Domain\Booking\OnlineBookingService;
use App\Domain\Pricing\QuoteService;
use App\Http\Controllers\Controller;
use App\Models\ClassType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    /** Parameter mengikuti fn_quote_session v6; angka dari klien tidak pernah dipakai sebagai harga (SR-11). */
    public function quote(Request $request, QuoteService $quotes): JsonResponse
    {
        $data = $request->validate([
            'p_class' => ['required', Rule::exists('class_types', 'id')],
            'p_date' => ['required', 'date_format:Y-m-d'],
            'p_start' => ['required', 'date_format:H:i'],
            'p_end' => ['required', 'date_format:H:i'],
            'p_participants' => ['nullable', 'integer', 'between:1,20'],
            'p_coach' => ['nullable', Rule::exists('staff', 'id')],
            'p_use_ballboy' => ['nullable', 'boolean'],
            'p_scheme' => ['nullable', Rule::in(['standard', 'owner'])],
            'p_package' => ['nullable', Rule::exists('packages', 'id')],
        ]);
        $this->assertMayDiscount(($data['p_scheme'] ?? 'standard') === 'owner');

        return response()->json([$quotes->quote(
            ClassType::findOrFail($data['p_class']), $data['p_date'], $data['p_start'], $data['p_end'],
            (int) ($data['p_participants'] ?? 1), $data['p_coach'] ?? null, (bool) ($data['p_use_ballboy'] ?? false),
            ($data['p_scheme'] ?? 'standard') === 'owner',
            coachingPct: empty($data['p_package']) ? null : 100.0,
        )]);
    }

    public function store(Request $request, BookingService $bookings): JsonResponse
    {
        app(OnlineBookingService::class)->expire();

        $data = $request->validate([
            'class_type_id' => ['required', Rule::exists('class_types', 'id')],
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i', 'after_or_equal:06:00'],
            'end' => ['required', 'date_format:H:i', 'after:start', 'before_or_equal:22:00'],
            'court_ids' => ['nullable', 'array', 'max:10'],
            'court_ids.*' => ['string', Rule::exists('courts', 'id')],
            'coach_id' => ['nullable', Rule::exists('staff', 'id')],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'participant_ids' => ['nullable', 'array', 'max:20'],
            'participant_ids.*' => ['string', Rule::exists('customers', 'id')],
            'participant_count' => ['nullable', 'integer', 'between:1,20'],
            'use_ballboy' => ['nullable', 'boolean'],
            'package_id' => ['nullable', Rule::exists('packages', 'id')],
            'channel' => ['nullable', Rule::in(['direct', 'ayo'])],
            'scheme' => ['nullable', Rule::in(['standard', 'owner'])],
            'repeat_weeks' => ['nullable', 'integer', 'between:1,12'],
            'court_pct' => ['nullable', 'numeric', 'between:0,100'],
            'coaching_pct' => ['nullable', 'numeric', 'between:0,100'],
            'discount_reason_id' => ['nullable', Rule::exists('discount_reasons', 'id')],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->assertMayDiscount(($data['scheme'] ?? 'standard') === 'owner' || isset($data['court_pct']) || isset($data['coaching_pct']));

        $staff = Auth::guard('desk')->user();
        $result = $bookings->create($data, $staff->name);

        return response()->json([
            'booking_id' => $result['booking']->id,
            'code' => $result['booking']->code,
            'session_ids' => $result['session_ids'],
            'by' => $staff->name,
        ]);
    }

    /** Nama peserta baru yang diketik di form booking (fn_quick_customers). */
    public function quickCustomers(Request $request, CustomerService $customers): JsonResponse
    {
        $names = $request->validate(['p_names' => ['required', 'array', 'max:20'], 'p_names.*' => ['required', 'string', 'max:120']])['p_names'];

        return response()->json(DB::transaction(fn () => array_map(fn (string $name) => $customers->findOrCreate($name)->id, array_values($names))));
    }

    /** SR-11: diskon manual dan skema owner hanya untuk akses penuh. */
    private function assertMayDiscount(bool $wantsDiscount): void
    {
        abort_if($wantsDiscount && ! Auth::guard('desk')->user()->role->hasFullAccess(), 403, __('desk.booking.discount_full_only'));
    }
}
