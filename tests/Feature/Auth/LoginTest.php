<?php

namespace Tests\Feature\Auth;

use App\Domain\Activity\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $attrs = []): User
    {
        return User::factory()->create(['password' => 'secret-pass-1', ...$attrs]);
    }

    public function test_guest_is_redirected_from_app_to_login(): void
    {
        $this->get('/app')->assertRedirect('/login');
    }

    public function test_login_page_renders_in_both_languages(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk ke area admin');
        $this->get('/login?lang=en')->assertOk()->assertSee('Sign in to the admin area');
    }

    public function test_staff_can_login_and_logout(): void
    {
        $user = $this->staff();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1'])
            ->assertRedirect('/app');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $user->id]);

        $this->get('/app')->assertOk()->assertSee($user->name);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.logout', 'user_id' => $user->id]);
    }

    public function test_session_id_is_regenerated_on_login(): void
    {
        $user = $this->staff();
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1']);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_wrong_password_unknown_email_and_inactive_account_get_the_same_generic_error(): void
    {
        $user = $this->staff();
        $inactive = $this->staff(['is_active' => false]);
        $customer = $this->staff(['user_type' => 'customer']);

        $cases = [
            [$user->email, 'wrong-password'],
            ['nobody@example.com', 'secret-pass-1'],
            [$inactive->email, 'secret-pass-1'],
            [$customer->email, 'secret-pass-1'],
        ];

        foreach ($cases as [$email, $password]) {
            $this->from('/login')->post('/login', ['email' => $email, 'password' => $password])
                ->assertRedirect('/login')
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
            $this->assertGuest();
        }

        $this->assertSame(4, ActivityLog::where('action', 'auth.login_failed')->count());
    }

    public function test_failed_login_log_never_stores_the_password(): void
    {
        $this->post('/login', ['email' => 'a@example.com', 'password' => 'super-secret-value']);

        $this->assertStringNotContainsString('super-secret-value', json_encode(ActivityLog::all()->toArray()));
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = $this->staff();
        RateLimiter::clear(strtolower($user->email).'|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        // Percobaan ke-6 ditolak walau password benar.
        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-1'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_requires_valid_input(): void
    {
        $this->post('/login', ['email' => 'not-an-email', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $this->actingAs($this->staff())->get('/login')->assertRedirect('/app');
    }
}
