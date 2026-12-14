<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Booking\RecurringService;
use App\Http\Controllers\Controller;
use App\Models\RecurringRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RecurringController extends Controller
{
    public function __construct(private RecurringService $recurring) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'class_type_id' => ['required', Rule::exists('class_types', 'id')],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'court_id' => ['nullable', Rule::exists('courts', 'id')],
            'coach_id' => ['nullable', Rule::exists('staff', 'id')],
            'participant_count' => ['nullable', 'integer', 'between:1,50'],
            'use_ballboy' => ['nullable', 'boolean'],
            'valid_from' => ['nullable', 'date_format:Y-m-d'],
            'valid_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'notes' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        return response()->json($this->recurring->create($data, $this->staff()) + ['by' => $this->staff()]);
    }

    /** Perpanjang atau hentikan (fn_recurring_action). */
    public function action(Request $request, RecurringRule $rule): JsonResponse
    {
        $data = $request->validate([
            'p_action' => ['required', Rule::in(['extend', 'stop'])],
            // Batas satu tahun supaya satu permintaan tidak membuat ribuan sesi.
            'p_until' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->addYear()->toDateString()],
        ]);

        if ($data['p_action'] === 'stop') {
            return response()->json(['cancelled' => $this->recurring->stop($rule, $data['p_until'])]);
        }

        return response()->json($this->recurring->generate($rule, today()->toDateString(), $data['p_until'], $this->staff()));
    }

    private function staff(): string
    {
        return Auth::guard('desk')->user()->name;
    }
}
