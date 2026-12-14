<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrototypeIndexTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_home_shows_default_page_outside_local_environment(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Prototipe UI')->assertDontSee('/dev/screens', false);
    }

    public function test_home_lists_every_prototype_in_both_languages(): void
    {
        $this->app['env'] = 'local';

        $html = $this->get('/')->assertOk()->assertSee('Prototipe UI')->assertSee('Area admin')->getContent();
        foreach (['today', 'schedule', 'booking/create', 'bookings', 'approvals', 'portal/slots', 'portal', 'portal/masuk', 'portal/daftar', 'portal/book', 'portal/tiket/PC8N2QWE', 'portal/invoice/PC8N2QWE', 'portal/ubah/PC8N2QWE', 'tv'] as $path) {
            $this->assertStringContainsString('/dev/screens/'.$path.'"', $html);
        }
        $this->assertStringContainsString('/dev/components"', $html);

        // Bahasa dan tema ikut ke tautan prototipe.
        $this->get('/?lang=en&theme=dark')
            ->assertOk()
            ->assertSee('UI prototypes')
            ->assertSee('Customer portal')
            ->assertSee('data-theme="dark" data-theme-locked', false)
            ->assertSee('/dev/screens/today?lang=en&amp;theme=dark', false);
    }
}
