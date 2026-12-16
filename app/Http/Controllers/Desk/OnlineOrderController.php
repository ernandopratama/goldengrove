<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Booking\OnlineBookingService;
use App\Http\Controllers\Controller;
use App\Models\OnlineOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/** Booking online untuk akses penuh: setujui atau tolak bukti transfer, dan tandai yang perlu dikembalikan. */
class OnlineOrderController extends Controller
{
    public function __construct(private OnlineBookingService $online) {}

    public function index(): JsonResponse
    {
        $this->online->expire();
        $orders = OnlineOrder::with(['booking.customer', 'booking.classType'])
            ->orderByRaw("case when status in ('review', 'refund_needed') then 0 else 1 end")
            ->latest()->limit(100)->get();

        return response()->json($orders->map(function (OnlineOrder $order) {
            $session = $order->booking->sessions()->withTrashed()->orderBy('session_date')->first();

            return [
                'id' => $order->id,
                'code' => $order->booking->code,
                'customer' => $order->booking->customer->full_name,
                'phone' => $order->booking->customer->phone,
                'class' => $order->booking->classType->name,
                'date' => $session?->session_date,
                'start' => substr((string) $session?->start_time, 0, 5),
                'end' => substr((string) $session?->end_time, 0, 5),
                'method' => $order->method,
                'status' => $order->status,
                'amount' => $order->amount,
                'proof_path' => $order->proof_path,
                'token' => $order->token,
            ];
        }));
    }

    public function approve(OnlineOrder $order): JsonResponse
    {
        abort_unless($order->status === 'review', 422, __('desk.online.decided'));
        $this->online->confirm($order, Auth::guard('desk')->user()->name);

        return response()->json(['ok' => true, 'status' => $order->refresh()->status]);
    }

    /** Menolak bukti (slot dilepas), atau menutup kasus yang uangnya sudah dikembalikan. */
    public function reject(OnlineOrder $order): JsonResponse
    {
        $staff = Auth::guard('desk')->user()->name;

        if ($order->status === 'refund_needed') {
            $order->update(['status' => 'rejected', 'decided_by' => $staff, 'decided_at' => now()]);
        } else {
            abort_unless(in_array($order->status, OnlineOrder::ACTIVE, true), 422, __('desk.online.decided'));
            $this->online->release($order, 'rejected', $staff);
        }

        return response()->json(['ok' => true]);
    }
}
