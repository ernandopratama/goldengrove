<?php

namespace App\Http\Controllers\Desk;

use App\Domain\Pricing\CourtRateService;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\MessageTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Perubahan data master: hanya akses penuh (middleware desk:full). */
class MasterDataController extends Controller
{
    private const SETTING_KEYS = [
        'brand_name', 'brand_tagline', 'company_name', 'bank_name', 'bank_account', 'bank_holder',
        'whatsapp_confirm', 'address', 'instagram', 'ticket_note', 'invoice_terms',
    ];

    public function settings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'p_rows' => ['required', 'array', 'max:40'],
            'p_rows.*.key' => ['required', 'string', Rule::in(self::SETTING_KEYS)],
            'p_rows.*.value' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($data['p_rows'] as $row) {
            BusinessSetting::updateOrCreate(['key' => $row['key']], ['value' => $row['value'] ?? '']);
        }

        return response()->json(['ok' => true]);
    }

    public function template(Request $request, string $key): JsonResponse
    {
        $body = $request->validate(['body' => ['required', 'string', 'max:4000']])['body'];
        $template = MessageTemplate::findOrFail($key);
        $template->update(['body' => $body]);

        return response()->json([['key' => $template->key]]);
    }

    public function courtRates(Request $request, CourtRateService $rates): JsonResponse
    {
        $data = $request->validate([
            'p_from' => ['required', 'date_format:Y-m-d'],
            'p_for' => ['required', Rule::in(['rental', 'coaching'])],
            'p_rows' => ['required', 'array', 'min:1', 'max:30'],
            'p_rows.*.price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'p_rows.*.day_type' => ['nullable', Rule::in(['any', 'weekday', 'weekend'])],
            'p_rows.*.start' => ['exclude_if:p_for,coaching', 'required', 'date_format:H:i'],
            'p_rows.*.end' => ['exclude_if:p_for,coaching', 'required', 'regex:/^(([01]\d|2[0-3]):[0-5]\d|24:00)$/'],
        ]);

        $count = $rates->replace($data['p_for'], $data['p_from'], array_values($data['p_rows']));

        return response()->json(['ok' => true, 'rows' => $count, 'requoted' => 0]);
    }
}
