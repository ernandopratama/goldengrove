<?php

namespace App\Support\Desk;

use App\Models\DeskCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Satu-satunya aturan "sesi staf masih berlaku": kode aktif dan belum lewat 12 jam. */
class CurrentStaff
{
    public const SESSION_HOURS = 12;

    public static function resolve(Request $request): ?DeskCode
    {
        $staff = Auth::guard('desk')->user();

        if (! $staff instanceof DeskCode) {
            return null;
        }

        if (! $staff->is_active || (int) $request->session()->get('desk_expires_at') <= now()->getTimestamp()) {
            Auth::guard('desk')->logout();
            $request->session()->invalidate();

            return null;
        }

        return $staff;
    }
}
