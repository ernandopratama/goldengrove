<?php

namespace Tests\Feature;

use Tests\TestCase;

class ComponentGalleryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_gallery_is_hidden_outside_local_environment(): void
    {
        $this->get('/dev/components')->assertNotFound();
    }

    public function test_gallery_renders_in_indonesian_by_default(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get('/dev/components')
            ->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('Galeri komponen')
            ->assertSee('Menunggu approval')
            ->assertSee('Segera hadir');

        $this->assertStringNotContainsString('data-theme', $this->htmlTag($response->getContent()));
    }

    public function test_gallery_switches_to_english_and_locked_dark_theme(): void
    {
        $this->app['env'] = 'local';

        $this->get('/dev/components?lang=en&theme=dark')
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('data-theme="dark" data-theme-locked', false)
            ->assertSee('Component gallery')
            ->assertSee('Awaiting approval');
    }

    public function test_gallery_ignores_unknown_language_and_theme(): void
    {
        $this->app['env'] = 'local';

        $response = $this->get('/dev/components?lang=fr&theme=%22onload%3D')
            ->assertOk()
            ->assertSee('<html lang="id"', false);

        $this->assertStringNotContainsString('data-theme', $this->htmlTag($response->getContent()));
    }

    public function test_gallery_sets_no_cookies(): void
    {
        $this->app['env'] = 'local';

        $this->assertSame([], $this->get('/dev/components')->headers->getCookies());
    }

    private function htmlTag(string $html): string
    {
        preg_match('/<html[^>]*>/', $html, $tag);

        return $tag[0] ?? '';
    }
}
