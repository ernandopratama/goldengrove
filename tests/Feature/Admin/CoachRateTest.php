<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\MasterData\Models\Coach;
use App\Domain\MasterData\Models\CoachRate;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoachRateTest extends TestCase
{
    use RefreshDatabase;

    private Coach $coach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('name', 'superadmin')->first());
        $this->actingAs($u);
        $this->coach = Coach::create(['name' => 'Coach Uji']);
    }

    private function payload(array $over = []): array
    {
        return array_merge(['coach_id' => $this->coach->id, 'participants' => 2, 'price_per_participant_per_hour' => 150000, 'effective_from' => '2026-11-05'], $over);
    }

    public function test_pages_render_and_coach_appears_in_select(): void
    {
        $this->get('/app/admin/master/coach-rates')->assertOk();
        $this->get('/app/admin/master/coach-rates/create')->assertOk()->assertSee('Coach Uji');
        $this->get('/app/admin/master/coach-rates?lang=en')->assertSee('Coach rates');
    }

    public function test_create_rate_lists_without_inactive_label_and_logs(): void
    {
        $this->post('/app/admin/master/coach-rates', $this->payload())->assertRedirect();

        $rate = CoachRate::firstOrFail();
        $this->assertSame(150000, $rate->price_per_participant_per_hour);
        $this->assertDatabaseHas('activity_logs', ['action' => 'master.created', 'subject_id' => $rate->id]);
        $this->get('/app/admin/master/coach-rates')->assertSee('Coach Uji · 2 peserta')->assertDontSee('nonaktif');
        $this->get("/app/admin/master/coach-rates/{$rate->id}/edit")->assertOk();
    }

    public function test_validation(): void
    {
        $this->post('/app/admin/master/coach-rates', $this->payload(['participants' => 5]))->assertSessionHasErrors('participants');
        $this->post('/app/admin/master/coach-rates', $this->payload(['participants' => 0]))->assertSessionHasErrors('participants');
        $this->post('/app/admin/master/coach-rates', $this->payload(['coach_id' => 9999]))->assertSessionHasErrors('coach_id');
        $this->post('/app/admin/master/coach-rates', $this->payload(['coach_id' => '']))->assertSessionHasErrors('coach_id');
        $this->post('/app/admin/master/coach-rates', $this->payload(['price_per_participant_per_hour' => -1]))->assertSessionHasErrors('price_per_participant_per_hour');
        $this->post('/app/admin/master/coach-rates', $this->payload(['effective_from' => 'besok']))->assertSessionHasErrors('effective_from');
        $this->assertSame(0, CoachRate::count());
    }

    public function test_same_coach_pax_and_date_is_rejected_but_other_combinations_are_not(): void
    {
        $this->post('/app/admin/master/coach-rates', $this->payload());
        $other = Coach::create(['name' => 'Coach Lain']);

        $this->post('/app/admin/master/coach-rates', $this->payload())->assertSessionHasErrors('effective_from');
        $this->post('/app/admin/master/coach-rates', $this->payload(['participants' => 3]))->assertSessionDoesntHaveErrors();
        $this->post('/app/admin/master/coach-rates', $this->payload(['effective_from' => '2026-12-01']))->assertSessionDoesntHaveErrors();
        $this->post('/app/admin/master/coach-rates', $this->payload(['coach_id' => $other->id]))->assertSessionDoesntHaveErrors();
        $this->assertSame(4, CoachRate::count());
    }

    public function test_update_logs_price_change_and_allows_own_key(): void
    {
        $this->post('/app/admin/master/coach-rates', $this->payload());
        $rate = CoachRate::firstOrFail();

        $this->put("/app/admin/master/coach-rates/{$rate->id}", $this->payload(['price_per_participant_per_hour' => 175000]))->assertSessionDoesntHaveErrors();

        $log = ActivityLog::where('action', 'master.updated')->firstOrFail();
        $this->assertSame(['from' => 150000, 'to' => 175000], $log->changes['changes']['price_per_participant_per_hour']);
    }
}
