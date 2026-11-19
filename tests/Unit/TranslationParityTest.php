<?php

namespace Tests\Unit;

use Illuminate\Support\Arr;
use PHPUnit\Framework\TestCase;

/** Setiap kunci terjemahan wajib ada di kedua bahasa (D-031, CODE_STANDARDS §2). */
class TranslationParityTest extends TestCase
{
    public function test_indonesian_and_english_files_have_identical_keys(): void
    {
        $base = dirname(__DIR__, 2).'/lang';
        $files = fn (string $locale) => array_map('basename', glob("$base/$locale/*.php"));

        $this->assertNotEmpty($files('id'));
        $this->assertSame($files('id'), $files('en'), 'Daftar file lang/id dan lang/en berbeda.');

        foreach ($files('id') as $file) {
            $id = array_keys(Arr::dot(require "$base/id/$file"));
            $en = array_keys(Arr::dot(require "$base/en/$file"));

            $this->assertSame([], array_diff($id, $en), "Kunci di id/$file belum ada di en/$file.");
            $this->assertSame([], array_diff($en, $id), "Kunci di en/$file belum ada di id/$file.");
        }
    }
}
