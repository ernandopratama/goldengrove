<?php

namespace App\Http\Middleware;

use App\Support\Desk\CurrentStaff;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** `desk` = staf masuk; `desk:full` = selain front office. */
class EnsureDeskSession
{
    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        $staff = CurrentStaff::resolve($request);

        if ($staff === null) {
            return response()->json(['error' => __('desk.session_expired')], 401);
        }

        if ($level === 'full' && ! $staff->role->hasFullAccess()) {
            return response()->json(['error' => __('desk.full_only')], 403);
        }

        return $next($request);
    }
}
