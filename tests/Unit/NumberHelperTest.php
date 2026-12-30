<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class NumberHelperTest extends TestCase
{
    public function test_format_number_matches_indonesian_standard_with_max_3_decimals(): void
    {
        $cases = [
            ['532765.56789123', '532.765,568'],
            ['532765.567',      '532.765,567'],
            ['532765.5674',     '532.765,567'],
            ['532765.5678',     '532.765,568'],
            ['532765.5',        '532.765,5'],
            ['532765.50',       '532.765,5'],
            ['532765.00',       '532.765'],
            ['1000000',         '1.000.000'],
            ['1500.123456',     '1.500,123'],
            ['10.123456',       '10,123'],
            ['10.5000',         '10,5'],
            ['0.123456',        '0,123'],
            ['0',               '0'],
            ['-1234.56789',     '-1.234,568'],
        ];

        foreach ($cases as [$input, $expected]) {
            $this->assertSame($expected, formatNumber((float) $input), "Failed for {$input}");
        }

        $this->assertSame('-', formatNumber(null));
        $this->assertSame('-', formatNumber(''));
        $this->assertSame('-', formatNumber('abc'));
        $this->assertSame('0', formatNumber(-0.0001));
    }
}
