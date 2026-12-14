<?php

namespace App\Http\Controllers\Desk;

use App\Http\Controllers\Controller;
use App\Models\AcademyPlan;
use App\Models\BusinessSetting;
use App\Models\ClassPrice;
use App\Models\ClassType;
use App\Models\Court;
use App\Models\CourtRate;
use App\Models\DiscountReason;
use App\Models\MessageTemplate;
use App\Models\StaffMember;
use App\Support\Desk\CurrentStaff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Data master untuk dibaca. Tanpa sesi staf hanya data publik: tanpa harga, rekening, dan nomor WA staf. */
class ReferenceController extends Controller
{
    private const PUBLIC_SETTINGS = ['brand_name', 'brand_tagline', 'company_name', 'whatsapp_confirm', 'address', 'instagram'];

    public function show(Request $request, string $table): JsonResponse
    {
        $isStaff = CurrentStaff::resolve($request) !== null;

        $rows = match ($table) {
            'courts' => Court::where('is_active', true)->orderByRaw('sort_order is null')->orderBy('sort_order')->orderBy('name')->get(),
            'class_types' => ClassType::where('is_active', true)->orderBy('name')->get(),
            'academy_plans' => AcademyPlan::where('is_active', true)->orderBy('standard_price')->get(),
            'discount_reasons' => DiscountReason::orderBy('name')->get(),
            'staff' => StaffMember::where('is_active', true)->orderBy('name')
                ->get($isStaff ? ['id', 'name', 'role', 'is_active', 'flat_session_price'] : ['id', 'name', 'role', 'is_active']),
            'business_settings' => BusinessSetting::query()
                ->when(! $isStaff, fn ($query) => $query->whereIn('key', self::PUBLIC_SETTINGS))
                ->get(),
            'class_prices' => $isStaff ? ClassPrice::all() : [],
            'court_rates' => $isStaff ? CourtRate::orderBy('valid_from')->orderBy('start_time')->get() : [],
            'message_templates' => $isStaff ? MessageTemplate::orderBy('sort_order')->get() : [],
            default => abort(404),
        };

        return response()->json($rows);
    }

    /** Nomor WA staf, hanya untuk sesi staf (fn_staff_contacts). */
    public function contacts(): JsonResponse
    {
        return response()->json(StaffMember::where('is_active', true)->whereNotNull('phone')->get(['id', 'name', 'phone']));
    }
}
