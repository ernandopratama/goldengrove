<?php

namespace Tests\Feature\Auth;

use App\Domain\Users\Models\Permission;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_roles_and_gives_superadmin_every_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertEqualsCanonicalizing(
            ['superadmin', 'admin_1', 'admin_2', 'admin_3', 'owner', 'finance', 'customer'],
            Role::pluck('name')->all(),
        );
        $this->assertSame(Permission::count(), Role::where('name', 'superadmin')->first()->permissions()->count());
        $this->assertSame(0, Role::where('name', 'admin_1')->first()->permissions()->count());
    }

    public function test_seeder_rerun_keeps_changes_made_by_superadmin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Role::where('name', 'finance')->first()->permissions()->attach(Permission::where('name', 'activity-log.view')->first());

        $this->seed(RolePermissionSeeder::class);

        $this->assertSame(1, Role::where('name', 'finance')->first()->permissions()->count());
        $this->assertSame(7, Role::count());
    }

    public function test_gate_checks_permission_name_not_role_name(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $super = User::factory()->create();
        $super->roles()->attach(Role::where('name', 'superadmin')->first());
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_1')->first());

        $this->assertTrue(Gate::forUser($super)->allows('role.manage'));
        $this->assertFalse(Gate::forUser($admin)->allows('role.manage'));
        $this->assertFalse(Gate::forUser($super)->allows('unknown.permission'));
    }

    public function test_granting_a_permission_to_a_role_takes_effect(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach($role = Role::where('name', 'admin_2')->first());
        $this->assertFalse($admin->hasPermission('activity-log.view'));

        $role->permissions()->attach(Permission::where('name', 'activity-log.view')->first());

        $this->assertTrue($admin->fresh()->hasPermission('activity-log.view'));
    }

    public function test_inactive_account_has_no_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['is_active' => false]);
        $user->roles()->attach(Role::where('name', 'superadmin')->first());

        $this->assertFalse($user->hasPermission('role.manage'));
    }
}
