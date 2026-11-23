<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('typed')]
    public function test_typed_amounts_are_normalized(string $typed, string $expected): void
    {
        $this->assertSame($expected, Money::normalize($typed));
    }

    public static function typed(): array
    {
        return [['35,000', '35.000'], ['1 250,500', '1250.500'], ["1\u{202F}250,5", '1250.5'], ["1\u{00A0}250", '1250'], ['abc', 'abc'], ['', '']];
    }

    #[DataProvider('displayed')]
    public function test_amounts_are_displayed_with_three_decimals(string|int|null $amount, string $expected): void
    {
        $this->assertSame($expected, strtr(Money::format($amount), ["\u{202F}" => ' ', "\u{00A0}" => ' ']));
    }

    public static function displayed(): array
    {
        return [
            ['12.5', '12,500 DT'], ['18450.000', '18 450,000 DT'], ['1234567.891', '1 234 567,891 DT'], [0, '0,000 DT'],
            ['-300', '-300,000 DT'], ['0.0005', '0,001 DT'], ['-0.0001', '0,000 DT'], ['999999999999.999', '999 999 999 999,999 DT'], [null, '—'],
        ];
    }
}
