<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function as(string $role): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('name', $role)->first());
        $this->actingAs($u);

        return $u;
    }

    public function test_owner_and_superadmin_can_view_but_admin_cannot(): void
    {
        $this->get('/app/admin/activity')->assertRedirect('/login');
        $this->as('admin_1');
        $this->get('/app/admin/activity')->assertForbidden();
        $this->as('owner');
        $this->get('/app/admin/activity')->assertOk();
        $this->as('superadmin');
        $this->get('/app/admin/activity?lang=en')->assertOk()->assertSee('Activity log');
    }

    public function test_lists_newest_first_and_filters_by_action_user_and_date(): void
    {
        $su = $this->as('superadmin');
        $other = User::factory()->create();
        ActivityLog::record('master.created', null, null, $su->id);
        $old = ActivityLog::record('auth.login', null, null, $other->id);
        $old->forceFill(['created_at' => '2026-01-05 10:00:00'])->save();

        // Dropdown filter memuat semua nama aksi, jadi periksa data baris, bukan teks halaman.
        $actions = fn (string $qs) => $this->get('/app/admin/activity'.$qs)->viewData('logs')->pluck('action')->all();

        $this->assertSame(['auth.login', 'master.created'], $actions('')); // urut id terbaru
        $this->assertSame(['auth.login'], $actions('?action=auth.login'));
        $this->assertSame(['master.created'], $actions("?user_id={$su->id}"));
        $this->assertSame(['auth.login'], $actions('?from=2026-01-01&to=2026-01-31'));
        $this->get('/app/admin/activity?from=2026-02-01&to=2026-01-01')->assertSessionHasErrors('to');
    }

    public function test_changes_are_escaped(): void
    {
        $this->as('superadmin');
        ActivityLog::record('x.test', null, ['note' => '<script>alert(1)</script>']);

        $this->get('/app/admin/activity')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_paginates_25_per_page(): void
    {
        $this->as('superadmin');
        for ($i = 0; $i < 30; $i++) {
            ActivityLog::record('bulk.action');
        }

        $this->get('/app/admin/activity')->assertSee('page=2', false);
        $this->get('/app/admin/activity?page=2')->assertOk();
    }

    public function test_owner_seed_has_view_permission_only_once(): void
    {
        $owner = Role::where('name', 'owner')->first();
        $this->assertTrue($owner->permissions()->where('name', 'activity-log.view')->exists());

        $owner->permissions()->detach();
        $this->seed(RolePermissionSeeder::class);
        $this->assertSame(0, $owner->permissions()->count());
    }
}
