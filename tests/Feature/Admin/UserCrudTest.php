<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\Users\Models\Permission;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWith(string $role, array $attrs = []): User
    {
        $u = User::factory()->create($attrs);
        $u->roles()->attach(Role::where('name', $role)->first());

        return $u;
    }

    /** Pengguna dengan `user.manage` tanpa `role.manage`. */
    private function userManager(): User
    {
        $role = Role::create(['name' => 'usermgr', 'label' => 'UM', 'is_system' => false]);
        $role->permissions()->attach(Permission::where('name', 'user.manage')->first());
        $u = User::factory()->create();
        $u->roles()->attach($role);

        return $u;
    }

    private function payload(array $over = []): array
    {
        return ['name' => 'Budi', 'email' => 'budi@example.com', 'phone' => '6281234567890', 'password' => 'long-enough-1',
            'roles' => [Role::where('name', 'admin_1')->value('id')], 'is_active' => '1', ...$over];
    }

    public function test_access_requires_user_manage(): void
    {
        $this->get('/app/admin/users')->assertRedirect('/login');
        $this->actingAs($this->userWith('admin_1'))->get('/app/admin/users')->assertForbidden();
        $this->actingAs($this->userWith('superadmin'))->get('/app/admin/users')->assertOk();
        $this->actingAs($this->userWith('superadmin'))->get('/app/admin/users?lang=en')->assertSee('Users');
    }

    public function test_list_filters_by_search_role_and_status_and_ignores_bad_values(): void
    {
        $su = $this->userWith('superadmin', ['name' => 'Sari Pertama', 'email' => 'sari@example.test']);
        $this->userWith('admin_1', ['name' => 'Budi Kedua', 'email' => 'budi@example.test']);
        $this->userWith('admin_1', ['name' => 'Cici Ketiga', 'email' => 'cici@example.test', 'is_active' => false]);
        $this->actingAs($su);

        $names = fn (string $qs) => $this->get('/app/admin/users?'.$qs)->assertOk()->viewData('users')->pluck('name')->all();
        $admin1 = Role::where('name', 'admin_1')->value('id');

        $this->assertCount(3, $names(''));
        $this->assertSame(['Budi Kedua'], $names('q=budi'));
        $this->assertSame(['Cici Ketiga'], $names('q=cici@example'));
        $this->assertSame(['Budi Kedua', 'Cici Ketiga'], $names('role='.$admin1));
        $this->assertSame(['Cici Ketiga'], $names('status=inactive'));
        $this->assertSame(['Budi Kedua'], $names('role='.$admin1.'&status=active'));
        // Karakter LIKE dianggap biasa; nilai buruk atau array diabaikan.
        $this->assertSame([], $names('q=%25'));
        $this->assertCount(3, $names('role[]=1&status[]=active&q[]=x'));
        $this->assertCount(3, $names('role=999999&status=bukan'));

        // Customer tidak muncul sebagai pilihan role; ringkasan memuat total staf.
        $res = $this->get('/app/admin/users?status=inactive')->assertOk()->assertSee('Menampilkan 1 dari 3');
        $this->assertNotContains('customer', $res->viewData('roles')->pluck('name')->all());
        $this->get('/app/admin/users?status=inactive&lang=en')->assertSee('Showing 1 of 3');
    }

    public function test_form_groups_account_and_access_with_chips_and_switch(): void
    {
        $html = $this->actingAs($this->userWith('superadmin'))->get('/app/admin/users/create')->assertOk()
            ->assertSee('Akun')
            ->assertSee('Akses')
            ->assertSee('Pengguna tidak dihapus, hanya dinonaktifkan')
            ->getContent();

        // Role tampil sebagai chip checkbox `roles[]`; akun aktif sebagai saklar yang menyala pada pengguna baru.
        $this->assertStringContainsString('name="roles[]"', $html);
        $this->assertMatchesRegularExpression('/role="switch"[^>]*name="is_active"|name="is_active"[^>]*role="switch"/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="is_active"[^>]*checked/', $html);
    }

    public function test_create_user_hashes_password_assigns_role_and_logs_without_secrets(): void
    {
        $this->actingAs($this->userWith('superadmin'))->post('/app/admin/users', $this->payload())->assertRedirect();

        $u = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame('staff', $u->user_type);
        $this->assertTrue($u->is_active);
        $this->assertNotSame('long-enough-1', $u->password);
        $this->assertSame(['admin_1'], $u->roles()->pluck('name')->all());
        $log = ActivityLog::where('action', 'user.created')->firstOrFail();
        $this->assertStringNotContainsString('long-enough-1', json_encode($log->toArray()));
    }

    public function test_create_validation(): void
    {
        $su = $this->actingAs($this->userWith('superadmin'));
        $su->post('/app/admin/users', $this->payload(['password' => 'short']))->assertSessionHasErrors('password');
        $su->post('/app/admin/users', $this->payload(['phone' => '0812345']))->assertSessionHasErrors('phone');
        $su->post('/app/admin/users', $this->payload(['email' => 'bad']))->assertSessionHasErrors('email');
        $su->post('/app/admin/users', $this->payload(['roles' => [Role::where('name', 'customer')->value('id')]]))->assertSessionHasErrors('roles.0');
        $this->assertSame(1, User::count());
    }

    public function test_update_changes_fields_keeps_password_when_blank_and_logs_diff(): void
    {
        $target = $this->userWith('admin_1', ['email' => 'old@example.com', 'password' => 'original-pass-1']);
        $old = $target->password;

        $this->actingAs($this->userWith('superadmin'))->put("/app/admin/users/{$target->id}", $this->payload([
            'email' => 'new@example.com', 'password' => '', 'roles' => [Role::where('name', 'finance')->value('id')],
        ]))->assertRedirect();

        $target->refresh();
        $this->assertSame('new@example.com', $target->email);
        $this->assertSame($old, $target->password);
        $this->assertSame(['finance'], $target->roles()->pluck('name')->all());
        $changes = ActivityLog::where('action', 'user.updated')->firstOrFail()->changes;
        $this->assertSame(['admin_1'], $changes['roles']['removed']);
        $this->assertArrayNotHasKey('password_changed', $changes);
    }

    public function test_password_change_is_flagged_not_stored_in_log(): void
    {
        $target = $this->userWith('admin_1');

        $this->actingAs($this->userWith('superadmin'))->put("/app/admin/users/{$target->id}", $this->payload([
            'email' => $target->email, 'password' => 'brand-new-pass-9',
        ]));

        $log = ActivityLog::where('action', 'user.updated')->firstOrFail();
        $this->assertTrue($log->changes['password_changed']);
        $this->assertStringNotContainsString('brand-new-pass-9', json_encode($log->toArray()));
    }

    public function test_last_active_superadmin_cannot_be_deactivated_or_lose_role(): void
    {
        $only = $this->userWith('superadmin');
        $su = $this->actingAs($only);
        $base = ['name' => $only->name, 'email' => $only->email, 'roles' => [Role::where('name', 'superadmin')->value('id')]];

        $su->from('/x')->put("/app/admin/users/{$only->id}", $base)->assertSessionHasErrors('is_active'); // is_active tidak dikirim = nonaktif
        $su->put("/app/admin/users/{$only->id}", array_merge($base, ['is_active' => '1', 'roles' => []]))->assertSessionHasErrors('is_active');
        $this->assertTrue($only->fresh()->is_active);
        $this->assertTrue($only->fresh()->roles()->where('name', 'superadmin')->exists());

        // Dengan Superadmin aktif lain, boleh.
        $this->userWith('superadmin');
        $su->put("/app/admin/users/{$only->id}", $base)->assertSessionDoesntHaveErrors();
        $this->assertFalse($only->fresh()->is_active);
    }

    public function test_user_manager_without_role_manage_cannot_touch_or_grant_superadmin(): void
    {
        $mgr = $this->actingAs($this->userManager());
        $super = $this->userWith('superadmin');

        $mgr->get("/app/admin/users/{$super->id}/edit")->assertForbidden();
        $mgr->put("/app/admin/users/{$super->id}", $this->payload())->assertForbidden();
        $mgr->post('/app/admin/users', $this->payload(['roles' => [Role::where('name', 'superadmin')->value('id')]]))
            ->assertSessionHasErrors('roles.0');
        $this->assertFalse(User::where('email', 'budi@example.com')->exists());
    }

    public function test_superadmin_can_grant_superadmin_role(): void
    {
        $this->actingAs($this->userWith('superadmin'))->post('/app/admin/users', $this->payload([
            'roles' => [Role::where('name', 'superadmin')->value('id')],
        ]));

        $this->assertTrue(User::where('email', 'budi@example.com')->firstOrFail()->hasPermission('role.manage'));
    }

    public function test_customer_accounts_are_not_editable_here(): void
    {
        $customer = User::factory()->create(['user_type' => 'customer']);

        $this->actingAs($this->userWith('superadmin'))->get("/app/admin/users/{$customer->id}/edit")->assertNotFound();
    }

    public function test_deactivated_user_session_ends_on_next_request(): void
    {
        $victim = $this->userWith('admin_1');
        $this->actingAs($victim)->get('/app')->assertOk();

        $victim->update(['is_active' => false]);

        $this->get('/app')->assertRedirect('/login');
        $this->assertGuest();
    }
}
