<?php

namespace Tests\Feature\Admin;

use App\Domain\Activity\ActivityLog;
use App\Domain\MasterData\Models\Coach;
use App\Domain\Players\Models\Player;
use App\Domain\Players\Models\PlayerAlias;
use App\Domain\Users\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function as(string $role): static
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('name', $role)->first());

        return $this->actingAs($u);
    }

    private function payload(array $over = []): array
    {
        return array_merge(['name' => 'Budi Santoso', 'whatsapp' => '0812-3456-7890', 'level' => 'Beginner'], $over);
    }

    public function test_access_requires_player_manage(): void
    {
        $this->get('/app/players')->assertRedirect('/login');
        $this->as('admin_1')->get('/app/players')->assertForbidden();
        $this->as('superadmin')->get('/app/players')->assertOk();
        $this->as('superadmin')->get('/app/players?lang=en')->assertSee('Players');
    }

    public function test_create_normalizes_name_and_whatsapp_and_logs_without_personal_data(): void
    {
        $this->as('superadmin')->post('/app/players', $this->payload(['name' => '  pak   ARIE ', 'notes' => 'alergi kacang']))->assertRedirect();

        $p = Player::firstOrFail();
        $this->assertSame('Pak Arie', $p->name);
        $this->assertSame('6281234567890', $p->whatsapp);
        $log = json_encode(ActivityLog::where('action', 'player.created')->firstOrFail()->toArray());
        $this->assertStringNotContainsString('6281234567890', $log);
        $this->assertStringNotContainsString('alergi', $log);
    }

    public function test_list_masks_number_and_search_finds_by_name_nickname_and_number(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/players', $this->payload(['nickname' => 'Bud']));
        $su->post('/app/players', ['name' => 'Siti Aminah', 'whatsapp' => '081111222333']);

        $this->get('/app/players')->assertOk()->assertSee('Budi Santoso')->assertSee('62••••7890', false)->assertDontSee('6281234567890');
        $names = fn (string $q) => $this->get('/app/players?q='.urlencode($q))->viewData('players')->pluck('name')->all();
        $this->assertSame(['Budi Santoso'], $names('budi'));
        $this->assertSame(['Budi Santoso'], $names('Bud'));
        $this->assertSame(['Siti Aminah'], $names('0811 1122'));
        $this->assertSame([], $names('zzz'));
        $this->assertSame([], $names('%'));
    }

    public function test_list_filters_by_level_member_and_coach_and_ignores_bad_values(): void
    {
        $coach = Coach::create(['name' => 'Coach A']);
        $su = $this->as('superadmin');
        $su->post('/app/players', ['name' => 'Ani Pertama', 'whatsapp' => '081200000001', 'level' => 'Pemula', 'member_type' => 'Reguler', 'main_coach_id' => $coach->id]);
        $su->post('/app/players', ['name' => 'Beni Kedua', 'whatsapp' => '081200000002', 'level' => 'Lanjutan', 'member_type' => 'Reguler']);
        $su->post('/app/players', ['name' => 'Cici Ketiga', 'whatsapp' => '081200000003', 'level' => 'Pemula', 'member_type' => 'Gold']);

        $names = fn (string $qs) => $this->get('/app/players?'.$qs)->assertOk()->viewData('players')->pluck('name')->all();
        $this->assertSame(['Ani Pertama', 'Cici Ketiga'], $names('level=Pemula'));
        $this->assertSame(['Ani Pertama', 'Beni Kedua'], $names('member=Reguler'));
        $this->assertSame(['Ani Pertama'], $names('level=Pemula&member=Reguler'));
        $this->assertSame(['Ani Pertama'], $names('coach='.$coach->id));
        $this->assertSame(['Beni Kedua', 'Cici Ketiga'], $names('coach=none'));
        // Nilai tidak dikenal atau berbentuk array tidak menyebabkan galat; filter diabaikan atau tidak cocok.
        $this->assertCount(3, $names('level[]=x&coach=abc'));
        $this->assertSame([], $names('level=tidak-ada'));

        // Pilihan filter berasal dari data yang ada; ringkasan menghitung seluruh pemain, bukan hasil filter.
        $res = $this->get('/app/players?level=Pemula')->assertOk()->assertSee('Total pemain')->assertSee('Punya coach utama');
        $this->assertSame(['Lanjutan', 'Pemula'], $res->viewData('options')['levels']);
        $this->assertSame(['Gold', 'Reguler'], $res->viewData('options')['members']);
        $this->assertSame(3, $res->viewData('summary')['total']);
        $this->assertSame(1, $res->viewData('summary')['with_coach']);
    }

    public function test_form_offers_existing_values_as_suggestions(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/players', ['name' => 'Ani Pertama', 'whatsapp' => '081200000001', 'level' => 'Pemula', 'member_type' => 'Gold']);

        $this->get('/app/players/create')->assertOk()
            ->assertSee('<datalist id="level-options"><option value="Pemula"></option></datalist>', false)
            ->assertSee('<datalist id="member-options"><option value="Gold"></option></datalist>', false)
            ->assertSee('Identitas dan kontak')
            ->assertSee('Keanggotaan');
    }

    public function test_whatsapp_must_be_valid_and_unique(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/players', $this->payload());

        $su->post('/app/players', $this->payload(['name' => 'Orang Lain', 'whatsapp' => '+62 812 3456 7890']))->assertSessionHasErrors('whatsapp');
        $su->post('/app/players', $this->payload(['name' => 'Orang Lain', 'whatsapp' => '12']))->assertSessionHasErrors('whatsapp');
        $su->post('/app/players', $this->payload(['name' => 'Tanpa Nomor', 'whatsapp' => '']))->assertSessionDoesntHaveErrors();
        $su->post('/app/players', $this->payload(['name' => 'Tanpa Nomor Dua', 'whatsapp' => '']))->assertSessionDoesntHaveErrors();
        $this->assertSame(3, Player::count());
    }

    public function test_same_name_requires_confirmation(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/players', $this->payload());

        $su->from('/app/players/create')->post('/app/players', $this->payload(['name' => 'budi  SANTOSO', 'whatsapp' => '']))
            ->assertRedirect('/app/players/create')->assertSessionHasErrors('name')->assertSessionHas('duplicates');
        $this->assertSame(1, Player::count());

        $su->post('/app/players', $this->payload(['name' => 'budi  SANTOSO', 'whatsapp' => '', 'confirm_duplicate' => '1']))->assertSessionDoesntHaveErrors();
        $this->assertSame(2, Player::count());
    }

    public function test_duplicate_warning_lists_existing_player_with_confirm_box(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/players', $this->payload());
        $id = Player::first()->id;

        $su->from('/app/players/create')->post('/app/players', ['name' => 'Budi Santoso']);
        $this->get('/app/players/create')->assertSee('confirm_duplicate', false)->assertSee("#{$id} Budi Santoso");
    }

    public function test_alias_counts_as_duplicate(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/players', $this->payload());
        PlayerAlias::create(['player_id' => Player::first()->id, 'alias' => 'Mas Bud', 'source' => 'manual']);

        $su->post('/app/players', ['name' => 'mas bud'])->assertSessionHasErrors('name');
    }

    public function test_update_allows_own_name_and_logs_diff_without_whatsapp_value(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/players', $this->payload());
        $p = Player::firstOrFail();

        $su->put("/app/players/{$p->id}", $this->payload(['name' => 'Budi Santoso', 'level' => 'Intermediate', 'whatsapp' => '081999888777']))->assertSessionDoesntHaveErrors();

        $changes = ActivityLog::where('action', 'player.updated')->firstOrFail()->changes;
        $this->assertSame(['from' => 'Beginner', 'to' => 'Intermediate'], $changes['level']);
        $this->assertTrue($changes['whatsapp']);
        $this->assertStringNotContainsString('81999888777', json_encode($changes));
    }

    public function test_renaming_to_an_existing_name_requires_confirmation(): void
    {
        $su = $this->as('superadmin');
        $su->post('/app/players', $this->payload(['whatsapp' => '']));
        $su->post('/app/players', ['name' => 'Siti Aminah']);
        $siti = Player::where('name', 'Siti Aminah')->first();

        $su->put("/app/players/{$siti->id}", ['name' => 'budi santoso'])->assertSessionHasErrors('name');
        $this->assertSame('Siti Aminah', $siti->fresh()->name);
    }

    public function test_validation_and_coach_select(): void
    {
        $su = $this->as('superadmin');
        $coach = Coach::create(['name' => 'Coach A']);

        $su->post('/app/players', ['name' => ''])->assertSessionHasErrors('name');
        $su->post('/app/players', ['name' => 'X', 'main_coach_id' => 999])->assertSessionHasErrors('main_coach_id');
        $su->post('/app/players', ['name' => 'X', 'joined_at' => '01/02/2026'])->assertSessionHasErrors('joined_at');
        $su->post('/app/players', ['name' => 'Pemain Coach', 'main_coach_id' => $coach->id, 'joined_at' => '2026-11-01'])->assertSessionDoesntHaveErrors();
        $this->get('/app/players/create')->assertSee('Coach A');
        $this->assertSame($coach->id, Player::where('name', 'Pemain Coach')->value('main_coach_id'));
    }
}
