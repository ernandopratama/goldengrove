<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\MasterData\MasterResources;
use App\Http\Controllers\Controller;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CRUD generik master data M03 (FR-07, FR-09, FR-10). Route dijaga permission `master.manage`.
 * Master tidak dihapus: dinonaktifkan lewat `is_active` (FR-16, BR-39). Perubahan tercatat (SR-39).
 */
class MasterDataController extends Controller
{
    public function index(string $resource): View
    {
        $def = MasterResources::find($resource);

        return view('admin.master.index', [
            'resource' => $resource,
            'fields' => collect($def['fields'])->where('list', true)->values()->all(),
            'items' => $def['model']::orderBy($def['order'], ($def['order_desc'] ?? false) ? 'desc' : 'asc')->orderBy('id')->get(),
            'title' => $def['title'] ?? fn ($item) => $item->name,
        ]);
    }

    public function create(string $resource): View
    {
        $def = MasterResources::find($resource);

        return view('admin.master.form', ['resource' => $resource, 'fields' => $def['fields'], 'item' => new $def['model']([...$this->defaults($def)])]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $def = MasterResources::find($resource);
        $values = $this->validated($request, $def);

        $item = $def['model']::create($values);
        ActivityLog::record('master.created', $item, ['resource' => $resource, 'values' => $this->loggable($def, $values)]);

        return redirect()->route('admin.master.edit', [$resource, $item->id])->with('status', 'created');
    }

    public function edit(string $resource, int $id): View
    {
        $def = MasterResources::find($resource);

        return view('admin.master.form', ['resource' => $resource, 'fields' => $def['fields'], 'item' => $def['model']::findOrFail($id)]);
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $def = MasterResources::find($resource);
        $item = $def['model']::findOrFail($id);
        $values = $this->validated($request, $def, $item);

        $item->fill($values);
        $changes = $this->diff($def, $item);
        $item->save();

        if ($changes) {
            ActivityLog::record('master.updated', $item, ['resource' => $resource, 'changes' => $changes]);
        }

        return redirect()->route('admin.master.edit', [$resource, $item->id])->with('status', 'updated');
    }

    /** @return array<string, mixed> nilai siap simpan (checkbox jadi boolean, nomor WA dinormalisasi) */
    private function validated(Request $request, array $def, ?Model $item = null): array
    {
        $rules = [];
        foreach ($def['fields'] as $f) {
            $rules[$f['name']] = $this->rulesFor($f, $def, $item, $request);
        }
        $data = $request->validate($rules);
        $data = $this->crossCheck($def, $data);

        $values = [];
        foreach ($def['fields'] as $f) {
            $name = $f['name'];
            $values[$name] = match ($f['type']) {
                'checkbox' => $request->boolean($name),
                'phone' => $this->phone($data[$name] ?? null, $name),
                'percent' => isset($data[$name]) ? round(((float) $data[$name]) / 100, 4) : null,
                'number', 'relation' => isset($data[$name]) ? (int) $data[$name] : null,
                default => ($data[$name] ?? null) === '' ? null : ($data[$name] ?? null),
            };
        }

        return $values;
    }

    private function rulesFor(array $f, array $def, ?Model $item, Request $request): array
    {
        if ($f['type'] === 'checkbox') {
            return ['nullable', 'boolean'];
        }

        $rules = [($f['required'] ?? false) ? 'required' : 'nullable'];
        $rules[] = match ($f['type']) {
            'number' => 'integer',
            'date' => 'date_format:Y-m-d',
            'time' => 'date_format:H:i',
            'color' => 'regex:/^#[0-9A-Fa-f]{6}$/',
            'select' => 'filled',
            'relation' => 'integer',
            'percent' => 'numeric',
            default => 'string',
        };
        match ($f['type']) {
            'number' => array_push($rules, 'min:'.$f['min'], 'max:'.$f['max']),
            'select' => $rules[] = Rule::in($f['options']),
            'percent' => array_push($rules, 'between:0,100', 'decimal:0,2'),
            'relation' => $rules[] = Rule::exists((new $f['options_from'])->getTable(), 'id'),
            'text', 'textarea' => $rules[] = 'max:'.$f['max'],
            'phone' => $rules[] = 'max:30',
            default => null,
        };
        if ($f['unique_with'] ?? false) {
            // Unik gabungan, mis. (day_type, period, effective_from).
            $unique = Rule::unique((new $def['model'])->getTable(), $f['name']);
            foreach ($f['unique_with'] as $other) {
                $unique->where($other, $request->input($other));
            }
            $rules[] = $item ? $unique->ignore($item->getKey()) : $unique;
        }
        if ($f['unique'] ?? false) {
            $table = (new $def['model'])->getTable();
            $unique = Rule::unique($table, $f['name']);
            if ($item) {
                $unique->ignore($item->getKey());
            }
            $rules[] = $unique;
        }

        return $rules;
    }

    /** Aturan lintas-field milik definisi (`check`): kembalikan [field => kunci terjemahan] bila salah. */
    private function crossCheck(array $def, array $data): array
    {
        if (isset($def['check']) && ($error = $def['check']($data))) {
            throw ValidationException::withMessages(array_map(fn ($key) => __($key), $error));
        }

        return $data;
    }

    private function phone(?string $raw, string $field): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        return PhoneNumber::normalize($raw)
            ?? throw ValidationException::withMessages([$field => __('master.invalid_phone')]);
    }

    /** Nilai awal form baru: checkbox aktif dicentang. */
    private function defaults(array $def): array
    {
        $d = [];
        foreach ($def['fields'] as $f) {
            if ($f['name'] === 'is_active') {
                $d['is_active'] = true;
            }
        }

        return $d;
    }

    /** Selisih untuk log. Field sensitif hanya ditandai berubah (SR-20). */
    private function diff(array $def, Model $item): array
    {
        $changes = [];
        foreach ($def['fields'] as $f) {
            $name = $f['name'];
            if (! $item->isDirty($name)) {
                continue;
            }
            $changes[$name] = ($f['sensitive'] ?? false) ? true : ['from' => $item->getOriginal($name), 'to' => $item->getAttribute($name)];
        }

        return $changes;
    }

    private function loggable(array $def, array $values): array
    {
        foreach ($def['fields'] as $f) {
            if ($f['sensitive'] ?? false) {
                $values[$f['name']] = $values[$f['name']] === null ? null : true;
            }
        }

        return $values;
    }
}
