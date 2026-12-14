<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TvScreenTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-uji-layar-tv-0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
        config(['tv.token' => self::TOKEN]);
    }

    public function test_screen_shows_short_names_without_phone(): void
    {
        $this->travelTo('2027-03-03 09:30');
        $this->postJson('/api/desk/session', ['code' => '111111'])->assertOk();
        $this->postJson('/api/bookings', [
            'class_type_id' => 'cls-duo', 'date' => '2027-03-03', 'start' => '09:00', 'end' => '10:00',
            'court_ids' => ['court-g1'], 'coach_id' => 'stf-nara', 'customer_name' => 'Sinta Permata',
            'phone' => '081200000009', 'participant_count' => 2,
        ])->assertOk();

        $this->get('/tv/'.self::TOKEN)->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('Sinta P. +1')
            ->assertDontSee('Permata')
            ->assertDontSee('81200000009');
    }

    public function test_wrong_or_unset_token_is_not_found(): void
    {
        $this->get('/tv/'.str_repeat('x', 40))->assertNotFound();

        config(['tv.token' => 'pendek']);
        $this->get('/tv/pendek')->assertNotFound();
    }
}
