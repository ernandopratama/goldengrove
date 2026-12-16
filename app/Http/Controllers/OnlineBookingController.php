<?php

namespace App\Http\Controllers;

use App\Domain\Billing\MidtransGateway;
use App\Domain\Booking\CustomerService;
use App\Domain\Booking\OnlineBookingService;
use App\Models\BusinessSetting;
use App\Models\Court;
use App\Models\OnlineOrder;
use App\Models\StaffMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** API publik booking online. Tanpa login: hanya data yang memang boleh dilihat siapa saja. */
class OnlineBookingController extends Controller
{
    public function __construct(private OnlineBookingService $online) {}

    public function options(MidtransGateway $midtrans): JsonResponse
    {
        $settings = BusinessSetting::whereIn('key', ['bank_name', 'bank_account', 'bank_holder', 'whatsapp_confirm'])->pluck('value', 'key');

        return response()->json([
            'classes' => $this->online->classes()->map->only(['id', 'name', 'category', 'max_participants', 'default_duration_min', 'uses_coach'])->values(),
            'coaches' => StaffMember::where('is_active', true)->whereIn('role', ['coach', 'head_coach'])->orderBy('name')->get(['id', 'name']),
            'courts' => Court::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color']),
            'midtrans' => $midtrans->enabled(),
            // Rekening tujuan memang ditujukan untuk pelanggan yang memilih transfer.
            'bank' => ['name' => $settings['bank_name'] ?? '', 'account' => $settings['bank_account'] ?? '', 'holder' => $settings['bank_holder'] ?? ''],
            'whatsapp' => $settings['whatsapp_confirm'] ?? '',
            'max_days' => (int) config('booking.max_days_ahead'),
        ]);
    }

    public function slots(Request $request): JsonResponse
    {
        $data = $request->validate([
            'class' => ['required', 'string'],
            'date' => ['required', 'date_format:Y-m-d'],
            'minutes' => ['required', 'integer', 'between:30,240'],
            'coach' => ['nullable', Rule::exists('staff', 'id')],
            'participants' => ['nullable', 'integer', 'between:1,20'],
        ]);
        $class = $this->online->classes()->firstWhere('id', $data['class']);
        abort_if($class === null, 404);
        $this->online->expire();
        $coach = $class->category === 'rental' ? null : ($data['coach'] ?? null);

        // Coaching tanpa coach belum bisa dihitung harganya.
        if ($class->uses_coach && $class->category !== 'rental' && $coach === null) {
            return response()->json(['slots' => []]);
        }

        return response()->json(['slots' => $this->online->slots($class, $data['date'], (int) $data['minutes'], $coach, (int) ($data['participants'] ?? max(1, $class->max_participants)))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'class' => ['required', 'string'],
            'coach' => ['nullable', 'string'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'minutes' => ['required', 'integer', 'between:30,240'],
            'court' => ['required', Rule::exists('courts', 'id')],
            'participants' => ['nullable', 'integer', 'between:1,20'],
            'name' => ['required', 'string', 'min:3', 'max:80'],
            'phone' => ['required', 'string', 'regex:/^[\d\s+\-()]{9,20}$/'],
            'method' => ['required', Rule::in(['midtrans', 'transfer'])],
            'proof' => ['required_if:method,transfer', 'nullable', 'string', 'max:7000000'],
        ]);
        $order = $this->online->create($data + ['participants' => 1, 'coach' => null, 'proof' => null]);

        return response()->json(['token' => $order->token, 'payment_url' => $order->payment_url]);
    }

    public function show(string $token): JsonResponse
    {
        $this->online->expire();
        $order = OnlineOrder::where('token', $token)->firstOrFail();

        if ($order->status === 'pending') {
            $this->online->sync($order);
            $order->refresh();
        }

        $booking = $order->booking()->with(['customer', 'classType'])->firstOrFail();
        // Sesi yang sudah dilepas tetap dibaca supaya pelanggan melihat jadwal yang pernah dipilih.
        $session = $booking->sessions()->withTrashed()->orderBy('session_date')->firstOrFail();

        return response()->json([
            'code' => $booking->code,
            'status' => $order->status,
            'method' => $order->method,
            'amount' => $order->amount,
            'expires_at' => $order->expires_at->toIso8601String(),
            'payment_url' => $order->status === 'pending' ? $order->payment_url : null,
            'name' => strtok($booking->customer->full_name, ' '),
            'class' => $booking->classType->name,
            'date' => $session->session_date,
            'start' => substr($session->start_time, 0, 5),
            'end' => substr($session->end_time, 0, 5),
            'court' => Court::whereKey($session->court_id)->value('name'),
            'coach' => StaffMember::whereKey($session->coach_id)->value('name'),
        ]);
    }

    /** Cek status dengan kode booking dan nomor WA. */
    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:12'], 'phone' => ['required', 'string', 'max:30']]);
        $order = OnlineOrder::whereHas('booking', fn ($query) => $query->where('code', strtoupper(trim($data['code'])))
            ->whereHas('customer', fn ($customer) => $customer->where('phone', CustomerService::normalizePhone($data['phone']))))->first();

        abort_if($order === null, 404, __('desk.online.not_found'));

        return response()->json(['token' => $order->token]);
    }

    /** Notifikasi dari server Midtrans; dipercaya hanya bila tanda tangannya cocok. */
    public function midtrans(Request $request, MidtransGateway $gateway): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'string', 'max:64'],
            'status_code' => ['required', 'string', 'max:5'],
            'gross_amount' => ['required', 'string', 'max:20'],
            'signature_key' => ['required', 'string', 'max:200'],
            'transaction_status' => ['required', 'string', 'max:30'],
            'fraud_status' => ['nullable', 'string', 'max:30'],
        ]);
        abort_unless($gateway->validSignature($data), 403);
        $order = OnlineOrder::find($data['order_id']);

        if ($order !== null) {
            $this->online->apply($order, $data);
        }

        return response()->json(['ok' => true]);
    }
}
