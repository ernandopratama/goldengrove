<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskCommunityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function login(string $code = '111111'): void
    {
        $this->postJson('/api/desk/session', ['code' => $code])->assertOk();
    }

    private function book(string $date, string $name, array $override = []): void
    {
        $this->postJson('/api/bookings', $override + [
            'class_type_id' => 'cls-duo', 'date' => $date, 'start' => '09:00', 'end' => '10:00',
            'court_ids' => ['court-g1'], 'coach_id' => 'stf-nara', 'customer_name' => $name, 'participant_count' => 2,
        ])->assertOk();
    }

    public function test_status_follows_last_visit_and_future_sessions_are_ignored(): void
    {
        $this->travelTo('2027-05-01 12:00');
        $this->login();
        $this->book('2027-04-25', 'Komunitas Aktif');
        $this->book('2027-04-05', 'Komunitas Kembali');
        $this->book('2027-03-05', 'Komunitas Pasif');
        $this->book('2027-01-05', 'Komunitas Lama');
        $this->book('2027-05-20', 'Komunitas Nanti');

        $data = $this->getJson('/api/community')->assertOk()->json();
        $status = collect($data['players'])->pluck('status', 'name');

        $this->assertSame('active', $status['Komunitas Aktif']);
        $this->assertSame('returning', $status['Komunitas Kembali']);
        $this->assertSame('inactive', $status['Komunitas Pasif']);
        $this->assertSame('dormant', $status['Komunitas Lama']);
        $this->assertArrayNotHasKey('Komunitas Nanti', $status->all());
        $this->assertSame(count($data['players']), $data['summary']['total']);
    }

    public function test_front_office_cannot_read_player_contacts(): void
    {
        $this->login('222222');
        $this->getJson('/api/community')->assertForbidden();
    }

    public function test_guest_cannot_read_player_contacts(): void
    {
        $this->getJson('/api/community')->assertUnauthorized();
    }
}
