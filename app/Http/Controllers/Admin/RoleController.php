<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\Users\Models\Permission;
use App\Domain\Users\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD role dan permission (FR-96, D-032, SR-40). Route dijaga permission `role.manage`.
 * Role superadmin selalu memegang semua permission dan tidak dapat dihapus, sehingga
 * Superadmin tidak bisa terkunci lewat halaman ini.
 */
class RoleController extends Controller
{
    private const PROTECTED_ROLE = 'superadmin';

    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount(['permissions', 'users'])->orderBy('id')->get(),
        ]);
    }

    /** Matriks permission × role, hanya baca. Perubahan lewat form tiap role (tercatat, SR-40). */
    public function matrix(): View
    {
        $roles = Role::with('permissions:id')->orderBy('id')->get();

        return view('admin.roles.matrix', [
            'roles' => $roles,
            'groups' => $this->groups(),
            'granted' => $roles->mapWithKeys(fn (Role $r) => [$r->id => $r->permissions->pluck('id')->flip()->all()])->all(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.form', ['role' => new Role, 'groups' => $this->groups(), 'selected' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:roles,name'],
            'label' => ['required', 'string', 'max:100'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role = DB::transaction(function () use ($data) {
            $role = Role::create(['name' => $data['name'], 'label' => $data['label'], 'is_system' => false]);
            $role->permissions()->sync($data['permissions'] ?? []);
            ActivityLog::record('role.created', $role, ['permissions' => $this->names($data['permissions'] ?? [])]);

            return $role;
        });

        return redirect()->route('admin.roles.edit', $role)->with('status', 'created');
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.form', [
            'role' => $role,
            'groups' => $this->groups(),
            'selected' => $role->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ]);

        DB::transaction(function () use ($data, $role) {
            $changes = [];
            if ($role->label !== $data['label']) {
                $changes['label'] = ['from' => $role->label, 'to' => $data['label']];
                $role->update(['label' => $data['label']]);
            }

            if ($role->name !== self::PROTECTED_ROLE) {
                $diff = $role->permissions()->sync($data['permissions'] ?? []);
                if ($diff['attached'] || $diff['detached']) {
                    $changes['permissions'] = [
                        'added' => $this->names($diff['attached']),
                        'removed' => $this->names($diff['detached']),
                    ];
                }
            }

            if ($changes) {
                ActivityLog::record('role.updated', $role, $changes);
            }
        });

        return redirect()->route('admin.roles.edit', $role)->with('status', 'updated');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system || $role->users()->exists()) {
            return redirect()->route('admin.roles.index')->with('error', 'delete_blocked');
        }

        DB::transaction(function () use ($role) {
            ActivityLog::record('role.deleted', $role, ['name' => $role->name]);
            $role->permissions()->detach();
            $role->delete();
        });

        return redirect()->route('admin.roles.index')->with('status', 'deleted');
    }

    /** @return Collection<string, Collection<int, Permission>> */
    private function groups()
    {
        return Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');
    }

    /** @return list<string> */
    private function names(array $ids): array
    {
        return Permission::whereIn('id', $ids)->orderBy('name')->pluck('name')->all();
    }
}
