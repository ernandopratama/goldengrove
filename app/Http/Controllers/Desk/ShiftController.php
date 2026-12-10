<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Booking\ShiftService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ShiftController extends Controller
{
    public function __construct(private ShiftService $shifts) {}

    public function set(Request $request): JsonResponse
    {
        $data = $request->validate([
            'p_staff' => ['required', Rule::exists('staff', 'id')->where('role', 'ballboy')],
            'p_dates' => ['required', 'array', 'max:7'],
            'p_dates.*' => ['date_format:Y-m-d'],
            'p_start' => ['nullable', 'date_format:H:i'],
            'p_end' => ['required_with:p_start', 'nullable', 'date_format:H:i', 'after:p_start'],
        ]);
        $this->shifts->set($data['p_staff'], $data['p_dates'], $data['p_start'] ?? null, $data['p_end'] ?? null);

        return response()->json(['ok' => true]);
    }

    public function copy(Request $request): JsonResponse
    {
        $data = $this->range($request);

        return response()->json(['copied' => $this->shifts->copyWeek($data['p_from'], $data['p_to'])]);
    }

    public function assign(Request $request): JsonResponse
    {
        $data = $this->range($request);
        abort_if(Carbon::parse($data['p_from'])->diffInDays($data['p_to']) > 31, 422);

        return response()->json($this->shifts->assign($data['p_from'], $data['p_to']));
    }

    /** @return array{p_from: string, p_to: string} */
    private function range(Request $request): array
    {
        return $request->validate(['p_from' => ['required', 'date_format:Y-m-d'], 'p_to' => ['required', 'date_format:Y-m-d']]);
    }
}
