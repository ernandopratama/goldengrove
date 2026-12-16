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

    public function test_root_serves_the_app_and_prototype_index_is_local_only(): void
    {
        $this->get('/')->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $this->get('/app.js')->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=UTF-8');
        $this->get('/desktop.css')->assertOk();
        foreach (['/tidak-ada', '/..%2F..%2F.env', '/../index.php', '/api/tidak-ada'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->get('/dev')->assertNotFound();
    }

    public function test_prototype_index_lists_every_prototype_in_both_languages(): void
    {
        $this->app['env'] = 'local';

        $html = $this->get('/dev')->assertOk()->assertSee('Prototipe UI')->assertSee('Area admin')->getContent();
        foreach (['today', 'schedule', 'booking/create', 'bookings', 'approvals', 'portal/slots', 'portal', 'tv'] as $path) {
            $this->assertStringContainsString('/dev/screens/'.$path.'"', $html);
        }
        $this->assertStringContainsString('/dev/components"', $html);

        // Bahasa dan tema ikut ke tautan prototipe.
        $this->get('/dev?lang=en&theme=dark')
            ->assertOk()
            ->assertSee('UI prototypes')
            ->assertSee('Customer portal')
            ->assertSee('data-theme="dark" data-theme-locked', false)
            ->assertSee('/dev/screens/today?lang=en&amp;theme=dark', false);
    }
}
