<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateSuperadminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_superadmin_with_role_and_hashed_password(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->artisan('gg:create-superadmin', ['email' => 'owner@example.com'])
            ->expectsQuestion('Password (min. 8 karakter)', 'long-enough-pass')
            ->assertSuccessful();

        $user = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertNotSame('long-enough-pass', $user->password);
        $this->assertTrue($user->hasPermission('role.manage'));
        $this->assertTrue($user->is_active);
    }

    public function test_rejects_short_password_and_duplicate_email(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->artisan('gg:create-superadmin', ['email' => 'a@example.com'])
            ->expectsQuestion('Password (min. 8 karakter)', 'short')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);

        User::factory()->create(['email' => 'b@example.com']);
        $this->artisan('gg:create-superadmin', ['email' => 'b@example.com'])
            ->expectsQuestion('Password (min. 8 karakter)', 'long-enough-pass')
            ->assertFailed();
    }

    public function test_fails_when_roles_not_seeded(): void
    {
        $this->artisan('gg:create-superadmin', ['email' => 'a@example.com'])->assertFailed();
    }
}
