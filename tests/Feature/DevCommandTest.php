<?php

namespace Tests\Feature;

use Tests\TestCase;

class DevCommandTest extends TestCase
{
    public function test_dev_command_is_prohibited_outside_local_environment(): void
    {
        // Lingkungan test bukan "local", jadi `composer dev` / `artisan dev` harus menolak tanpa menyalakan proses.
        $this->artisan('dev')->assertFailed();
    }
}
