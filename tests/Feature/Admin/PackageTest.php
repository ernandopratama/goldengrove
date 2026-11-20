<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\MasterData\Models\Package;
use App\Domain\Users\Models\Role;
use App\Models\User;
use App\Support\Ui\Percent;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('name', 'superadmin')->first());
        $this->actingAs($u);
    }

    private function payload(array $over = []): array
    {
        return array_merge(['name' => 'Paket 20x', 'type' => 'coaching', 'session_quota' => 20, 'discount_rate' => '12.5', 'is_active' => '1'], $over);
    }

    public function test_seed_matches_legacy_and_is_idempotent(): void
    {
        $this->assertSame(5, Package::count());
        $rate = fn (string $n) => (float) Package::where('name', $n)->value('discount_rate');
        $this->assertSame(0.0, $rate('Tanpa Paket'));
        $this->assertSame(0.05, $rate('Paket 5x'));
        $this->assertSame(0.15, $rate('Paket 15x'));
        $this->assertSame(0.3, $rate('Grove Team'));
        $this->assertSame(10, Package::where('name', 'Paket 10x')->value('session_quota'));
        $this->assertNull(Package::where('name', 'Grove Team')->value('session_quota'));
        $this->assertNull(Package::where('name', 'Paket 5x')->value('validity_days'));

        $this->seed(DatabaseSeeder::class);
        $this->assertSame(5, Package::count());
    }

    public function test_pages_render_showing_percent_and_form_value(): void
    {
        $this->get('/app/admin/master/packages')->assertOk()->assertSee('5%')->assertSee('30%');
        $this->get('/app/admin/master/packages?lang=en')->assertSee('Coaching packages');
        $this->get('/app/admin/master/packages/create')->assertOk();
        $five = Package::where('name', 'Paket 5x')->first();
        $this->get("/app/admin/master/packages/{$five->id}/edit")->assertOk()->assertSee('value="5"', false);
    }

    public function test_create_converts_percent_to_fraction_and_logs(): void
    {
        $this->post('/app/admin/master/packages', $this->payload())->assertRedirect();

        $p = Package::where('name', 'Paket 20x')->firstOrFail();
        $this->assertSame('0.1250', $p->discount_rate);
        $this->assertSame(20, $p->session_quota);
        $this->assertDatabaseHas('activity_logs', ['action' => 'master.created', 'subject_id' => $p->id]);
    }

    public function test_validation(): void
    {
        $this->post('/app/admin/master/packages', $this->payload(['discount_rate' => '101']))->assertSessionHasErrors('discount_rate');
        $this->post('/app/admin/master/packages', $this->payload(['discount_rate' => '-1']))->assertSessionHasErrors('discount_rate');
        $this->post('/app/admin/master/packages', $this->payload(['discount_rate' => '5.123']))->assertSessionHasErrors('discount_rate');
        $this->post('/app/admin/master/packages', $this->payload(['discount_rate' => '']))->assertSessionHasErrors('discount_rate');
        $this->post('/app/admin/master/packages', $this->payload(['name' => 'Paket 5x']))->assertSessionHasErrors('name');
        $this->post('/app/admin/master/packages', $this->payload(['type' => 'academy']))->assertSessionHasErrors('type');
        $this->post('/app/admin/master/packages', $this->payload(['session_quota' => 0]))->assertSessionHasErrors('session_quota');
        $this->assertSame(5, Package::count());
    }

    public function test_quota_and_validity_can_stay_empty(): void
    {
        $this->post('/app/admin/master/packages', $this->payload(['session_quota' => '', 'validity_days' => '']))->assertSessionDoesntHaveErrors();

        $p = Package::where('name', 'Paket 20x')->firstOrFail();
        $this->assertNull($p->session_quota);
        $this->assertNull($p->validity_days);
    }

    public function test_unchanged_save_does_not_log_and_price_change_does(): void
    {
        $five = Package::where('name', 'Paket 5x')->first();
        $data = ['name' => 'Paket 5x', 'type' => 'coaching', 'session_quota' => 5, 'discount_rate' => '5', 'is_active' => '1'];

        $this->put("/app/admin/master/packages/{$five->id}", $data)->assertSessionDoesntHaveErrors();
        $this->assertSame(0, ActivityLog::where('action', 'master.updated')->count());

        $this->put("/app/admin/master/packages/{$five->id}", array_merge($data, ['discount_rate' => '7.5']));
        $log = ActivityLog::where('action', 'master.updated')->firstOrFail();
        $this->assertSame('0.0750', $five->fresh()->discount_rate);
        $this->assertArrayHasKey('discount_rate', $log->changes['changes']);
    }

    public function test_percent_helper(): void
    {
        $this->assertSame('5', Percent::input('0.0500'));
        $this->assertSame('7.5', Percent::input(0.075));
        $this->assertSame('', Percent::input(null));
        $this->assertSame('30%', Percent::format('0.3000'));
        $this->assertSame('0%', Percent::format(0));
    }
}
