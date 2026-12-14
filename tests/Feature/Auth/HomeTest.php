<?php

namespace Tests\Feature\Auth;

use App\Domain\Users\Models\Permission;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Beranda admin: sambutan, peran, dan tautan yang disaring permission (D-032); halaman login dua kolom. */
class HomeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function staffWith(array $permissions, string $label = 'Admin Uji'): User
    {
        $role = Role::create(['name' => 'uji_'.uniqid(), 'label' => $label, 'is_system' => false]);
        $role->permissions()->attach(Permission::whereIn('name', $permissions)->pluck('id'));
        $user = User::factory()->create(['name' => 'Sari Uji']);
        $user->roles()->attach($role);

        return $user;
    }

    public function test_home_greets_shows_roles_and_only_permitted_links(): void
    {
        $this->actingAs($this->staffWith(['player.manage']))->get('/app')
            ->assertOk()
            ->assertSee('Halo, Sari Uji')
            ->assertSee('Admin Uji')
            ->assertSee('Data')
            ->assertSee(route('admin.players.index'), false)
            ->assertDontSee(route('admin.master.index', 'courts'), false)
            ->assertDontSee('Akses dan sistem');

        $su = User::factory()->create();
        $su->roles()->attach(Role::where('name', 'superadmin')->first());
        $this->actingAs($su)->get('/app')
            ->assertOk()
            ->assertSee('Akses dan sistem')
            ->assertSee(route('admin.roles.index'), false)
            ->assertSee(route('admin.activity.index'), false)
            ->assertSee('Superadmin');

        $this->get('/app?lang=en')->assertOk()->assertSee('Access and system')->assertSee('Your roles');
    }

    public function test_user_without_role_sees_a_clear_empty_state(): void
    {
        $this->actingAs(User::factory()->create())->get('/app')->assertOk()->assertSee('Belum ada role');
    }

    public function test_login_page_has_brand_panel_and_generic_error_linked_to_the_field(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('images/hero-court.jpg', false)
            ->assertSee('Khusus staf Golden Grove Society.')
            ->assertDontSee('id="email-error"', false);

        $user = User::factory()->create(['email' => 'staf@example.test']);
        $html = $this->from('/login')->followingRedirects()
            ->post('/login', ['email' => $user->email, 'password' => 'salah-total'])
            ->assertOk()
            ->getContent();

        // Satu pesan generik, dikaitkan ke kolom email lewat id yang sama dengan aria-describedby.
        $this->assertStringContainsString('id="email-error"', $html);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('aria-describedby="email-error"', $html);
        $this->assertSame(1, substr_count($html, 'Email atau password salah.'));
    }
}
