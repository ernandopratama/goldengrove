<?php

namespace App\Http\Controllers\Desk;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DeskCode;
use App\Support\Desk\CurrentStaff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class SessionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $staff = CurrentStaff::resolve($request);

        return $staff === null
            ? response()->json(['error' => __('desk.session_expired')])
            : $this->payload($staff, (int) $request->session()->get('desk_expires_at'));
    }

    public function store(Request $request): JsonResponse
    {
        $code = $request->validate(['code' => ['required', 'string', 'digits:6']])['code'];

        // Kode hanya 6 angka: batasi percobaan per IP per menit dan per jam.
        $limits = ['desk-login:'.$request->ip() => [5, 60], 'desk-login-hour:'.$request->ip() => [20, 3600]];

        foreach ($limits as $key => [$max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return response()->json(['error' => __('desk.too_many')], 429);
            }
        }

        $staff = DeskCode::where('code_hash', DeskCode::hashCode($code))->where('is_active', true)->first();

        if ($staff === null) {
            foreach ($limits as $key => [, $seconds]) {
                RateLimiter::hit($key, $seconds);
            }

            rescue(fn () => ActivityLog::record('session.failed'));

            return response()->json(['error' => __('desk.wrong_code')], 422);
        }

        RateLimiter::clear('desk-login:'.$request->ip());
        Auth::guard('desk')->login($staff);
        $request->session()->regenerate();
        $expires = now()->addHours(CurrentStaff::SESSION_HOURS)->getTimestamp();
        $request->session()->put('desk_expires_at', $expires);

        return $this->payload($staff, $expires);
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::guard('desk')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    private function payload(DeskCode $staff, int $expires): JsonResponse
    {
        return response()->json(['name' => $staff->name, 'role' => $staff->role->value, 'expires_at' => date(DATE_ATOM, $expires)]);
    }
}
