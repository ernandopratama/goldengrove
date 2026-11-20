<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\MasterData\Models\ClassType;
use App\Domain\MasterData\Models\Coach;
use App\Domain\MasterData\Models\Court;
use App\Domain\MasterData\Models\PaymentMethod;
use App\Domain\MasterData\Models\Staff;
use App\Domain\Users\Models\Role;
use App\Models\User;
use App\Support\PhoneNumber;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $role): static
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('name', $role)->first());

        return $this->actingAs($u);
    }

    public function test_seed_matches_legacy_snapshot_and_is_idempotent(): void
    {
        $this->assertSame(5, Court::count());
        $this->assertTrue(Court::where('name', 'Off-Court')->first()->is_off_court);
        $this->assertSame(10, ClassType::count());
        $this->assertSame(400000, ClassType::where('name', 'Private (1-on-1)')->value('price_per_participant'));
        $this->assertSame('court_rental', ClassType::where('name', 'like', 'Sewa Court%')->value('category'));
        $this->assertSame('coaching', ClassType::where('name', 'Kids Academy')->value('category'));
        $this->assertSame(4, PaymentMethod::count());

        ClassType::where('name', 'Trio')->update(['price_per_participant' => 999]);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(999, ClassType::where('name', 'Trio')->value('price_per_participant'));
        $this->assertSame(10, ClassType::count());
    }

    public function test_access_requires_master_manage(): void
    {
        $this->get('/app/admin/master/courts')->assertRedirect('/login');
        $this->as('admin_1')->get('/app/admin/master/courts')->assertForbidden();
        $this->as('superadmin')->get('/app/admin/master/courts')->assertOk()->assertSee('Court 1');
        $this->as('superadmin')->get('/app/admin/master/courts?lang=en')->assertSee('Courts');
        $this->as('superadmin')->get('/app/admin/master/unknown')->assertNotFound();
    }

    public function test_every_resource_list_and_form_renders(): void
    {
        $su = $this->as('superadmin');
        foreach (['courts', 'class-types', 'coaches', 'staff', 'payment-methods'] as $r) {
            $su->get("/app/admin/master/$r")->assertOk();
            $su->get("/app/admin/master/$r/create")->assertOk();
        }
        $su->get('/app/admin/master/class-types/'.ClassType::first()->id.'/edit')->assertOk();
    }

    public function test_create_court_and_validate(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/admin/master/courts', ['name' => 'Court 5', 'color' => '#112233', 'sort_order' => 6, 'is_active' => '1'])->assertRedirect();

        $court = Court::where('name', 'Court 5')->firstOrFail();
        $this->assertTrue($court->is_active);
        $this->assertFalse($court->is_off_court);
        $this->assertDatabaseHas('activity_logs', ['action' => 'master.created', 'subject_id' => $court->id]);

        $su->post('/app/admin/master/courts', ['name' => 'Court 5', 'sort_order' => 1])->assertSessionHasErrors('name');
        $su->post('/app/admin/master/courts', ['name' => 'X', 'color' => 'red', 'sort_order' => 1])->assertSessionHasErrors('color');
        $su->post('/app/admin/master/courts', ['name' => 'Y', 'sort_order' => -1])->assertSessionHasErrors('sort_order');
    }

    public function test_class_type_rules(): void
    {
        $su = $this->as('superadmin');
        $base = ['name' => 'Baru', 'category' => 'coaching', 'max_participants' => 4, 'default_duration_minutes' => 60, 'price_per_participant' => 100000];

        $su->post('/app/admin/master/class-types', array_merge($base, ['max_participants' => 5]))->assertSessionHasErrors('max_participants');
        $su->post('/app/admin/master/class-types', array_merge($base, ['category' => 'free']))->assertSessionHasErrors('category');
        $su->post('/app/admin/master/class-types', array_merge($base, ['price_per_participant' => '12.5']))->assertSessionHasErrors('price_per_participant');
        $su->post('/app/admin/master/class-types', $base)->assertRedirect();
        $this->assertSame(100000, ClassType::where('name', 'Baru')->value('price_per_participant'));
    }

    public function test_update_logs_price_change_and_allows_own_name(): void
    {
        $trio = ClassType::where('name', 'Trio')->first();

        $this->as('superadmin')->put("/app/admin/master/class-types/{$trio->id}", [
            'name' => 'Trio', 'category' => 'coaching', 'max_participants' => 3, 'default_duration_minutes' => 60,
            'price_per_participant' => 210000, 'is_active' => '1',
        ])->assertRedirect()->assertSessionDoesntHaveErrors();

        $log = ActivityLog::where('action', 'master.updated')->firstOrFail();
        $this->assertSame(['from' => 200000, 'to' => 210000], $log->changes['changes']['price_per_participant']);
    }

    public function test_unchecked_active_deactivates_instead_of_deleting(): void
    {
        $court = Court::where('name', 'Court 1')->first();

        $this->as('superadmin')->put("/app/admin/master/courts/{$court->id}", ['name' => 'Court 1', 'sort_order' => 1]);

        $this->assertFalse($court->fresh()->is_active);
        $this->assertModelExists($court);
    }

    public function test_coach_whatsapp_is_normalized_and_never_logged(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/admin/master/coaches', ['name' => 'Coach A', 'whatsapp' => '0812-3456-7890', 'is_active' => '1'])->assertRedirect();
        $this->assertSame('6281234567890', Coach::where('name', 'Coach A')->value('whatsapp'));

        $su->post('/app/admin/master/coaches', ['name' => 'Coach B', 'whatsapp' => '12'])->assertSessionHasErrors('whatsapp');
        $this->assertStringNotContainsString('6281234567890', json_encode(ActivityLog::all()->toArray()));
    }

    public function test_staff_and_payment_method(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/admin/master/staff', ['name' => 'Ball A', 'type' => 'ball_boy', 'is_active' => '1'])->assertRedirect();
        $su->post('/app/admin/master/staff', ['name' => 'Ball B', 'type' => 'referee'])->assertSessionHasErrors('type');
        $su->post('/app/admin/master/payment-methods', ['name' => 'QRIS'])->assertSessionHasErrors('name');
        $this->assertSame(1, Staff::count());
    }

    public function test_phone_normalization_rules(): void
    {
        $this->assertSame('6281234567890', PhoneNumber::normalize('081234567890'));
        $this->assertSame('6281234567890', PhoneNumber::normalize('+62 812-3456-7890'));
        $this->assertSame('6281234567890', PhoneNumber::normalize('81234567890'));
        $this->assertNull(PhoneNumber::normalize('0812'));
        $this->assertNull(PhoneNumber::normalize(''));
        $this->assertNull(PhoneNumber::normalize(null));
    }
}
