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

    public function test_format_rupiah_short_handles_billions_millions_full_and_negatives(): void
    {
        $this->assertSame('Rp 1,25 M', format_rupiah_short(1250000000));
        $this->assertSame('Rp 8,49 Jt', format_rupiah_short(8490000));
        $this->assertSame('Rp 513.000', format_rupiah_short(513000));
        $this->assertSame('Rp 13.000', format_rupiah_short(13000));
        $this->assertSame('Rp 0', format_rupiah_short(0));
        $this->assertSame('-Rp 51.000', format_rupiah_short(-51000));
        $this->assertSame('-Rp 64.000', format_rupiah_short(-64000));
        $this->assertSame('-Rp 8,49 Jt', format_rupiah_short(-8490000));
        $this->assertSame('-Rp 1,25 M', format_rupiah_short(-1250000000));
    }
}
