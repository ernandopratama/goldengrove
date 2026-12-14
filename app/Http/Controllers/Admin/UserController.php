<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\Users\Models\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CRUD pengguna staf (FR-05, FR-96, SR-40). Route dijaga permission `user.manage`.
 * Pengguna tidak dihapus (dirujuk transaksi), hanya dinonaktifkan.
 * Memberi/mencabut/mengubah Superadmin butuh `role.manage`; Superadmin aktif terakhir tidak boleh hilang.
 */
class UserController extends Controller
{
    private const SUPERADMIN = 'superadmin';

    public function index(Request $request): View
    {
        // Filter: nilai tak dikenal atau berbentuk array diabaikan, bukan galat.
        $q = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 60) : '';
        $roles = Role::where('name', '!=', 'customer')->orderBy('id')->get(['id', 'label']);
        $roleQuery = $request->query('role');
        $roleId = is_string($roleQuery) && ctype_digit($roleQuery) && $roles->contains('id', (int) $roleQuery) ? (int) $roleQuery : 0;
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : '';
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';

        $users = User::where('user_type', User::TYPE_STAFF)->with('roles')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->whereRaw("name like ? escape '!'", [$like])->orWhereRaw("email like ? escape '!'", [$like])))
            ->when($roleId > 0, fn ($query) => $query->whereHas('roles', fn ($r) => $r->where('roles.id', $roleId)))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')->get();

        return view('admin.users.index', [
            'users' => $users,
            'total' => User::where('user_type', User::TYPE_STAFF)->count(),
            'roles' => $roles,
            'q' => $q,
            'roleId' => $roleId,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => $this->assignableRoles(), 'selected' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:users,email'],
            'phone' => $this->phoneRules(),
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'roles' => ['array'],
            'roles.*' => ['integer', Rule::in($this->assignableRoles()->modelKeys())],
        ]);

        $user = DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'is_active' => $request->boolean('is_active'),
                'user_type' => User::TYPE_STAFF,
            ]);
            $user->roles()->sync($data['roles'] ?? []);
            ActivityLog::record('user.created', $user, ['roles' => $user->roles()->pluck('name')->all()]);

            return $user;
        });

        return redirect()->route('admin.users.edit', $user)->with('status', 'created');
    }

    public function edit(User $user): View
    {
        $this->authorizeTarget($user);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => $this->assignableRoles(),
            'selected' => $user->roles()->pluck('roles.id')->all(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeTarget($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => $this->phoneRules(),
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'roles' => ['array'],
            'roles.*' => ['integer', Rule::in($this->assignableRoles()->modelKeys())],
        ]);

        $active = $request->boolean('is_active');
        $roleIds = collect($data['roles'] ?? [])->map(fn ($id) => (int) $id);
        $superId = Role::where('name', self::SUPERADMIN)->value('id');

        // Superadmin hanya ada di pilihan untuk pemegang `role.manage` (assignableRoles).
        $wasActiveSuper = $user->is_active && $user->roles()->where('roles.id', $superId)->exists();
        $stillSuperadmin = $active && $roleIds->contains($superId);

        $changes = $this->diff($user, $data, $active, $roleIds->unique()->values()->all());

        DB::transaction(function () use ($user, $data, $active, $roleIds, $stillSuperadmin, $wasActiveSuper, $changes) {
            // Kunci baris Superadmin aktif agar dua perubahan bersamaan tidak menghabiskan semuanya (SR-40).
            if ($wasActiveSuper && ! $stillSuperadmin && $this->otherActiveSuperadmins($user, lock: true) === 0) {
                throw ValidationException::withMessages(['is_active' => __('users.last_superadmin')]);
            }

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_active' => $active,
            ]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();
            $user->roles()->sync($roleIds->unique()->all());

            if ($changes) {
                ActivityLog::record('user.updated', $user, $changes);
            }
        });

        return redirect()->route('admin.users.edit', $user)->with('status', 'updated');
    }

    /** Pengguna Superadmin hanya boleh disentuh pemegang `role.manage`; non-staf tidak ada di halaman ini. */
    private function authorizeTarget(User $user): void
    {
        abort_unless($user->isStaff(), 404);
        if ($user->roles()->where('name', self::SUPERADMIN)->exists()) {
            Gate::authorize('role.manage');
        }
    }

    /** Role yang boleh dipilih: bukan `customer`; `superadmin` hanya bila pelaku memegang `role.manage` (cegah eskalasi). */
    private function assignableRoles()
    {
        $excluded = Gate::allows('role.manage') ? ['customer'] : [self::SUPERADMIN, 'customer'];

        return Role::whereNotIn('name', $excluded)->orderBy('id')->get();
    }

    private function phoneRules(): array
    {
        return ['nullable', 'string', 'regex:/^62\d{8,13}$/']; // BR-60
    }

    private function otherActiveSuperadmins(User $user, bool $lock = false): int
    {
        $query = User::where('is_active', true)->where('id', '!=', $user->id)
            ->whereHas('roles', fn ($q) => $q->where('name', self::SUPERADMIN));

        return $lock ? $query->lockForUpdate()->get()->count() : $query->count();
    }

    /** Ringkasan perubahan untuk log. Password hanya ditandai, tidak pernah disimpan (SR-20); nomor tidak ditulis penuh. */
    private function diff(User $user, array $data, bool $active, array $roleIds): array
    {
        $changes = [];
        foreach (['name', 'email'] as $field) {
            if ($user->{$field} !== $data[$field]) {
                $changes[$field] = ['from' => $user->{$field}, 'to' => $data[$field]];
            }
        }
        if (($user->phone ?? null) !== ($data['phone'] ?? null)) {
            $changes['phone'] = true;
        }
        if ($user->is_active !== $active) {
            $changes['is_active'] = ['from' => $user->is_active, 'to' => $active];
        }
        if (! empty($data['password'])) {
            $changes['password_changed'] = true;
        }
        $current = $user->roles()->pluck('roles.id')->all();
        $added = array_diff($roleIds, $current);
        $removed = array_diff($current, $roleIds);
        if ($added || $removed) {
            $changes['roles'] = [
                'added' => Role::whereIn('id', $added)->pluck('name')->all(),
                'removed' => Role::whereIn('id', $removed)->pluck('name')->all(),
            ];
        }

        return $changes;
    }
}
