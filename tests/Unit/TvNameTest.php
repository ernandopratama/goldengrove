<?php

namespace Tests\Unit;

use App\Domain\Display\TvName;
use PHPUnit\Framework\TestCase;

class TvNameTest extends TestCase
{
    public function test_formats_first_name_and_last_initial(): void
    {
        $this->assertSame('Budi S.', TvName::format('Budi Santoso'));
        $this->assertSame('Muhammad H.', TvName::format('Muhammad Rizky Pratama Wijayakusuma Hadiningrat'));
        $this->assertSame('Ayu', TvName::format('  Ayu '));
        $this->assertSame('Élise Ö.', TvName::format('Élise van öst'));
        $this->assertSame('', TvName::format('   '));
    }
}
