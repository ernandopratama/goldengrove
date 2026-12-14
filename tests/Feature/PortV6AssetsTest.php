<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortV6AssetsTest extends TestCase
{
    public function test_v6_app_loads_demo_backend_instead_of_supabase(): void
    {
        $html = file_get_contents(public_path('app/index.html'));

        $this->assertStringContainsString('<script src="demo/supabase-demo.js"></script>', $html);
        $this->assertStringNotContainsString('vendor/supabase.js', $html);
    }

    public function test_every_local_script_in_v6_app_exists(): void
    {
        preg_match_all('/<script src="([^"]+)"/', file_get_contents(public_path('app/index.html')), $matches);

        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $script) {
            $this->assertFileExists(public_path('app/'.$script));
        }
    }

    public function test_legacy_spreadsheet_id_is_not_committed(): void
    {
        $this->assertDoesNotMatchRegularExpression(
            "/sheetId \\|\\| '[^']+'/",
            file_get_contents(public_path('app/sheets-sync.js')),
        );
    }
}
