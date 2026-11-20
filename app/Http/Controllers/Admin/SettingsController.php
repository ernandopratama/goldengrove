<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\Settings\Settings;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Pengaturan umum M13 (FR-66). Route dijaga permission `settings.manage`; perubahan tercatat (SR-39). */
class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'groups' => collect(Settings::definitions())->groupBy('group', preserveKeys: true),
            'values' => Settings::all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $defs = Settings::definitions();

        // Nama input memakai garis bawah karena titik dalam nama field dibaca sebagai array oleh PHP.
        $input = collect($defs)->mapWithKeys(fn ($d, $key) => [$this->field($key) => $request->input($this->field($key))])->all();
        $rules = collect($defs)->mapWithKeys(fn ($d, $key) => [$this->field($key) => $this->rulesFor($d)])->all();
        $data = validator($input, $rules)->validate();

        if (($data[$this->field('operating.open')] ?? null) >= ($data[$this->field('operating.close')] ?? null)) {
            throw ValidationException::withMessages([$this->field('operating.close') => __('settings.close_after_open')]);
        }

        $current = Settings::all();
        $changes = [];

        DB::transaction(function () use ($defs, $data, $current, &$changes, $request) {
            foreach ($defs as $key => $def) {
                $value = $data[$this->field($key)] ?? null;
                $value = ($value === null || $value === '') ? null : ($def['type'] === 'integer' ? (int) $value : trim((string) $value));
                if ($value === '') {
                    $value = null;
                }
                if ($value === $current[$key]) {
                    continue;
                }

                Settings::put($key, $value, $request->user()->id);
                $changes[$key] = ($def['sensitive'] ?? false) ? true : ['from' => $current[$key], 'to' => $value];
            }

            if ($changes) {
                ActivityLog::record('settings.updated', null, $changes);
            }
        });

        return redirect()->route('admin.settings.edit')->with('status', 'updated');
    }

    private function field(string $key): string
    {
        return str_replace('.', '_', $key);
    }

    private function rulesFor(array $d): array
    {
        $rules = [($d['required'] ?? false) ? 'required' : 'nullable'];
        $rules = array_merge($rules, match ($d['type']) {
            'time' => ['date_format:H:i'],
            'integer' => ['integer', 'min:'.$d['min'], 'max:'.$d['max']],
            default => ['string', 'max:'.$d['max']],
        });

        return $rules;
    }
}
