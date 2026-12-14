<?php

namespace App\Http\Controllers\Desk;

use App\Http\Controllers\Controller;
use App\Models\ReminderLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Catatan "pesan WA sudah dibuka"; pengirimannya sendiri lewat WhatsApp di perangkat staf. */
class ReminderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'string', 'max:30'],
            'channel' => ['required', Rule::in(['whatsapp'])],
            'customer_id' => ['required', Rule::exists('customers', 'id')],
            'session_id' => ['nullable', Rule::exists('booking_sessions', 'id')],
            'invoice_id' => ['nullable', Rule::exists('invoices', 'id')],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);
        ReminderLog::create($data + ['sent_by' => Auth::guard('desk')->user()->name, 'sent_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
