<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class AdminTranslationsTest extends TestCase
{
    /** English keys map to themselves; every key has a Romanian translation. */
    public function test_english_and_romanian_admin_strings_match(): void
    {
        $en = json_decode(file_get_contents(__DIR__.'/../../lang/en.json'), true);
        $ro = json_decode(file_get_contents(__DIR__.'/../../lang/ro.json'), true);

        $this->assertSame([], array_values(array_diff(array_keys($ro), array_keys($en))), 'Run the en.json generator: keys missing in en.json');
        $this->assertSame([], array_values(array_diff(array_keys($en), array_keys($ro))), 'Keys without a Romanian translation');
        foreach ($en as $key => $value) {
            $this->assertSame($key, $value);
        }
    }
}
