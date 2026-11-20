<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\MasterData\Models\CourtRate;
use App\Domain\MasterData\Models\PeakHour;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourtRateTest extends TestCase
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

    public function test_seed_matches_legacy_snapshot_and_is_idempotent(): void
    {
        $this->assertSame(16, CourtRate::count());
        $rate = fn (string $day, string $period, string $from) => CourtRate::where(['day_type' => $day, 'period' => $period, 'effective_from' => $from])->value('price_per_hour');
        $this->assertSame(200000, $rate('weekday', 'off_peak', '2026-01-01'));
        $this->assertSame(300000, $rate('weekend', 'peak', '2026-01-01'));
        $this->assertSame(150000, $rate('weekday', 'peak', '2026-11-05'));
        $this->assertSame(100000, $rate('weekend', 'off_peak', '2026-11-05'));
        $this->assertSame(80000, $rate('weekend', 'peak', '2026-09-01'));

        $this->assertSame(7, PeakHour::count());
        $this->assertSame('17:00', substr(PeakHour::where('day_of_week', 1)->value('start_time'), 0, 5));

        $this->seed(DatabaseSeeder::class);
        $this->assertSame(16, CourtRate::count());
    }

    public function test_lists_and_forms_render_in_both_languages(): void
    {
        foreach (['court-rates', 'peak-hours'] as $r) {
            $this->get("/app/admin/master/$r")->assertOk();
            $this->get("/app/admin/master/$r/create")->assertOk();
        }
        $this->get('/app/admin/master/court-rates?lang=en')->assertSee('Court rates')->assertSee('Weekend');
        $this->get('/app/admin/master/peak-hours?lang=en')->assertSee('Monday');
        $this->get('/app/admin/master/peak-hours/'.PeakHour::first()->id.'/edit')->assertOk()->assertSee('value="17:00"', false);
    }

    public function test_new_rate_version_is_added_without_changing_history_and_logged(): void
    {
        $this->post('/app/admin/master/court-rates', [
            'day_type' => 'weekday', 'period' => 'peak', 'effective_from' => '2026-12-01', 'price_per_hour' => 175000, 'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame(17, CourtRate::count());
        $this->assertSame(150000, CourtRate::where(['day_type' => 'weekday', 'period' => 'peak', 'effective_from' => '2026-11-05'])->value('price_per_hour'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'master.created']);
    }

    public function test_rate_validation(): void
    {
        $ok = ['day_type' => 'weekday', 'period' => 'peak', 'effective_from' => '2026-12-01', 'price_per_hour' => 1000];

        $this->post('/app/admin/master/court-rates', array_merge($ok, ['effective_from' => '2026-11-05']))->assertSessionHasErrors('effective_from'); // duplikat versi
        $this->post('/app/admin/master/court-rates', array_merge($ok, ['day_type' => 'holiday']))->assertSessionHasErrors('day_type');
        $this->post('/app/admin/master/court-rates', array_merge($ok, ['period' => 'night']))->assertSessionHasErrors('period');
        $this->post('/app/admin/master/court-rates', array_merge($ok, ['effective_from' => '01-12-2026']))->assertSessionHasErrors('effective_from');
        $this->post('/app/admin/master/court-rates', array_merge($ok, ['price_per_hour' => -5]))->assertSessionHasErrors('price_per_hour');
        $this->post('/app/admin/master/court-rates', array_merge($ok, ['price_per_hour' => '1.5']))->assertSessionHasErrors('price_per_hour');
        $this->assertSame(16, CourtRate::count());
    }

    public function test_same_key_differs_by_date_and_editing_own_row_is_allowed(): void
    {
        $row = CourtRate::where(['day_type' => 'weekday', 'period' => 'peak', 'effective_from' => '2026-11-05'])->first();

        $this->put("/app/admin/master/court-rates/{$row->id}", [
            'day_type' => 'weekday', 'period' => 'peak', 'effective_from' => '2026-11-05', 'price_per_hour' => 160000, 'is_active' => '1',
        ])->assertSessionDoesntHaveErrors();

        $log = ActivityLog::where('action', 'master.updated')->firstOrFail();
        $this->assertSame(['from' => 150000, 'to' => 160000], $log->changes['changes']['price_per_hour']);
    }

    public function test_peak_hour_rules(): void
    {
        $mon = PeakHour::where('day_of_week', 1)->first();
        $put = fn (array $d) => $this->put("/app/admin/master/peak-hours/{$mon->id}", array_merge(['day_of_week' => 1, 'is_active' => '1'], $d));

        $put(['start_time' => '18:00', 'end_time' => '17:00'])->assertSessionHasErrors('end_time');
        $put(['start_time' => '18:00', 'end_time' => '18:00'])->assertSessionHasErrors('end_time');
        $put(['start_time' => '18:00', 'end_time' => ''])->assertSessionHasErrors('end_time');
        $put(['start_time' => '25:00', 'end_time' => '26:00'])->assertSessionHasErrors('start_time');
        $this->assertSame('17:00', substr($mon->fresh()->start_time, 0, 5));

        $put(['start_time' => '16:00', 'end_time' => '21:00'])->assertSessionDoesntHaveErrors();
        $this->assertSame('16:00', substr($mon->fresh()->start_time, 0, 5));

        $put(['start_time' => '', 'end_time' => ''])->assertSessionDoesntHaveErrors(); // tanpa peak
        $this->assertNull($mon->fresh()->start_time);
    }

    public function test_peak_day_is_unique_and_within_range(): void
    {
        $this->post('/app/admin/master/peak-hours', ['day_of_week' => 1, 'start_time' => '17:00', 'end_time' => '22:00'])->assertSessionHasErrors('day_of_week');
        $this->post('/app/admin/master/peak-hours', ['day_of_week' => 8, 'start_time' => '17:00', 'end_time' => '22:00'])->assertSessionHasErrors('day_of_week');
        $this->assertSame(7, PeakHour::count());
    }
}
