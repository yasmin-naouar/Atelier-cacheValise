<?php

namespace App\Support;

/**
 * Dinar amounts are handled as decimal strings with 3 decimals, never as floats.
 */
final class Money
{
    /**
     * Turns typed input such as "1 250,500" into "1250.500". Validation decides whether it is a number.
     */
    public static function normalize(mixed $input): mixed
    {
        if (! is_string($input)) {
            return $input;
        }

        return str_replace(',', '.', preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $input) ?? $input);
    }

    /**
     * "1250.5" => "1 250,500 DT"
     */
    public static function format(string|int|null $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        $value = bcround((string) $amount, 3);
        $negative = str_starts_with($value, '-');
        [$integer, $decimals] = array_pad(explode('.', ltrim($value, '-')), 2, '');
        $integer = preg_replace('/\B(?=(\d{3})+$)/', "\u{202F}", $integer);

        return ($negative ? '-' : '').$integer.','.str_pad($decimals, 3, '0')."\u{00A0}DT";
    }

    /**
     * Quantity without useless zeros: "100.000" => "100", "2.500" => "2,5"
     */
    public static function quantity(string $quantity): string
    {
        return str_replace('.', ',', str_contains($quantity, '.') ? rtrim(rtrim($quantity, '0'), '.') : $quantity);
    }

    /**
     * Value for an amount field: "1250.500" => "1250,500"
     */
    public static function input(?string $amount): ?string
    {
        return $amount === null ? null : str_replace('.', ',', $amount);
    }
}
