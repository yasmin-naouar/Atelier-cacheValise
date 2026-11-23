<?php

namespace App\Reports;

use App\Support\Money;
use Illuminate\Support\Carbon;

final readonly class Column
{
    private function __construct(public string $key, public string $label, public string $type, public bool $total) {}

    public static function text(string $key, string $label): self
    {
        return new self($key, $label, 'text', false);
    }

    public static function date(string $key, string $label): self
    {
        return new self($key, $label, 'date', false);
    }

    public static function int(string $key, string $label, bool $total = true): self
    {
        return new self($key, $label, 'int', $total);
    }

    public static function money(string $key, string $label, bool $total = true): self
    {
        return new self($key, $label, 'money', $total);
    }

    public function isNumeric(): bool
    {
        return $this->type === 'money' || $this->type === 'int';
    }

    public function format(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '',
            $this->type === 'money' => Money::format((string) $value),
            $this->type === 'date' => Carbon::parse($value)->format('d/m/Y'),
            default => (string) $value,
        };
    }
}
