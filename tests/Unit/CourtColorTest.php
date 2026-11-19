<?php

namespace Tests\Unit;

use App\Support\Ui\CourtColor;
use PHPUnit\Framework\TestCase;

class CourtColorTest extends TestCase
{
    public function test_only_six_digit_hex_passes(): void
    {
        $this->assertSame('#2F7D4B', CourtColor::safe('#2F7D4B'));
        $this->assertSame(CourtColor::FALLBACK, CourtColor::safe('red;background:url(x)'));
        $this->assertSame(CourtColor::FALLBACK, CourtColor::safe('#FFF'));
        $this->assertSame(CourtColor::FALLBACK, CourtColor::safe(null));
        $this->assertSame(CourtColor::FALLBACK, CourtColor::safe(['#2F7D4B']));
    }
}
