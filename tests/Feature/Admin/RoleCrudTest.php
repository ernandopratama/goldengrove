<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\Users\Models\Permission;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWith(string $role): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('name', $role)->first());

        return $u;
    }

    public function test_guest_and_non_superadmin_are_blocked(): void
    {
        $this->get('/app/admin/roles')->assertRedirect('/login');
        $this->actingAs($this->userWith('admin_1'))->get('/app/admin/roles')->assertForbidden();
        $this->actingAs($this->userWith('admin_1'))->post('/app/admin/roles', ['name' => 'x', 'label' => 'X'])->assertForbidden();
    }

    public function test_superadmin_sees_list_in_both_languages(): void
    {
        $su = $this->actingAs($this->userWith('superadmin'));
        $su->get('/app/admin/roles')->assertOk()->assertSee('Admin 1');
        $su->get('/app/admin/roles?lang=en')->assertOk()->assertSee('Roles and permissions');
    }

    public function test_matrix_shows_granted_permissions_per_role_and_is_superadmin_only(): void
    {
        $this->get('/app/admin/roles/matrix')->assertRedirect('/login');
        $this->actingAs($this->userWith('admin_1'))->get('/app/admin/roles/matrix')->assertForbidden();

        $html = $this->actingAs($this->userWith('superadmin'))->get('/app/admin/roles/matrix')
            ->assertOk()
            ->assertSee('Matriks role dan permission')
            ->assertSee('activity-log.view')
            ->assertSee('Pengguna dan role')
            ->getContent();

        // Superadmin memegang 6 permission; Owner hanya activity-log.view; role lain kosong. 7 role × 6 permission = 42 sel.
        $this->assertSame(42, substr_count($html, 'data-granted='));
        $this->assertSame(7, substr_count($html, 'data-granted="1"'));
        $this->get('/app/admin/roles/matrix?lang=en')->assertOk()->assertSee('Role and permission matrix');
    }

    public function test_create_role_with_permissions_is_logged(): void
    {
        $perm = Permission::where('name', 'activity-log.view')->first();

        $this->actingAs($this->userWith('superadmin'))
            ->post('/app/admin/roles', ['name' => 'auditor', 'label' => 'Auditor', 'permissions' => [$perm->id]])
            ->assertRedirect();

        $role = Role::where('name', 'auditor')->firstOrFail();
        $this->assertFalse($role->is_system);
        $this->assertSame(['activity-log.view'], $role->permissions()->pluck('name')->all());
        $this->assertDatabaseHas('activity_logs', ['action' => 'role.created', 'subject_id' => $role->id]);
    }

    public function test_create_validates_name_format_and_uniqueness(): void
    {
        $su = $this->actingAs($this->userWith('superadmin'));
        $su->post('/app/admin/roles', ['name' => 'Bad Name', 'label' => 'X'])->assertSessionHasErrors('name');
        $su->post('/app/admin/roles', ['name' => 'owner', 'label' => 'X'])->assertSessionHasErrors('name');
        $su->post('/app/admin/roles', ['name' => 'ok', 'label' => 'X', 'permissions' => [9999]])->assertSessionHasErrors('permissions.0');
    }

    public function test_update_changes_permissions_and_logs_diff(): void
    {
        $role = Role::where('name', 'finance')->first();
        $perm = Permission::where('name', 'activity-log.view')->first();

        $this->actingAs($this->userWith('superadmin'))
            ->put("/app/admin/roles/{$role->id}", ['label' => 'Keuangan', 'permissions' => [$perm->id]])
            ->assertRedirect();

        $this->assertSame('Keuangan', $role->fresh()->label);
        $this->assertTrue($role->permissions()->where('name', 'activity-log.view')->exists());
        $log = ActivityLog::where('action', 'role.updated')->firstOrFail();
        $this->assertSame(['activity-log.view'], $log->changes['permissions']['added']);
    }

    public function test_superadmin_permissions_cannot_be_removed(): void
    {
        $role = Role::where('name', 'superadmin')->first();
        $before = $role->permissions()->count();

        $this->actingAs($this->userWith('superadmin'))
            ->put("/app/admin/roles/{$role->id}", ['label' => 'Super', 'permissions' => []])
            ->assertRedirect();

        $this->assertSame($before, $role->permissions()->count());
        $this->assertSame('Super', $role->fresh()->label);
    }

    public function test_delete_rules(): void
    {
        $su = $this->actingAs($this->userWith('superadmin'));

        $system = Role::where('name', 'finance')->first();
        $su->delete("/app/admin/roles/{$system->id}")->assertSessionHas('error');
        $this->assertModelExists($system);

        $used = Role::create(['name' => 'used', 'label' => 'Used', 'is_system' => false]);
        User::factory()->create()->roles()->attach($used);
        $su->delete("/app/admin/roles/{$used->id}")->assertSessionHas('error');
        $this->assertModelExists($used);

        $free = Role::create(['name' => 'free', 'label' => 'Free', 'is_system' => false]);
        $su->delete("/app/admin/roles/{$free->id}")->assertSessionHas('status');
        $this->assertModelMissing($free);
        $this->assertDatabaseHas('activity_logs', ['action' => 'role.deleted']);
    }

    public function test_role_name_cannot_be_changed_on_update(): void
    {
        $role = Role::where('name', 'finance')->first();

        $this->actingAs($this->userWith('superadmin'))
            ->put("/app/admin/roles/{$role->id}", ['label' => 'F', 'name' => 'hacked']);

        $this->assertSame('finance', $role->fresh()->name);
    }
}
