<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Optional date filter (?du=…&au=…). Anything that is not a real date is ignored.
 */
final readonly class Period
{
    public function __construct(public ?string $from = null, public ?string $to = null) {}

    public static function fromRequest(Request $request): self
    {
        return new self(self::date($request->input('du')), self::date($request->input('au')));
    }

    /**
     * The current month when no date was asked; empty dates mean "everything".
     */
    public static function fromRequestOrMonth(Request $request): self
    {
        return $request->hasAny(['du', 'au']) ? self::fromRequest($request) : self::month(now());
    }

    public static function month(Carbon $date): self
    {
        return new self($date->copy()->startOfMonth()->format('Y-m-d'), $date->copy()->endOfMonth()->format('Y-m-d'));
    }

    public static function year(Carbon $date): self
    {
        return new self($date->format('Y-01-01'), $date->format('Y-12-31'));
    }

    /**
     * Same length just before: the previous month for a whole month. Null when the period is open.
     */
    public function previous(): ?self
    {
        if (! $this->from || ! $this->to || $this->from > $this->to) {
            return null;
        }

        $from = Carbon::parse($this->from);
        $to = Carbon::parse($this->to);

        if ($this == self::month($from)) {
            return self::month($from->copy()->subMonthNoOverflow());
        }

        $days = (int) $from->diffInDays($to) + 1;

        return new self($from->copy()->subDays($days)->format('Y-m-d'), $from->copy()->subDay()->format('Y-m-d'));
    }

    /**
     * @template T of \Illuminate\Contracts\Database\Query\Builder
     *
     * @param  T  $query
     * @return T
     */
    public function apply($query, string $column)
    {
        return $query
            ->when($this->from, fn ($q) => $q->where($column, '>=', $this->from))
            ->when($this->to, fn ($q) => $q->where($column, '<=', $this->to));
    }

    /**
     * @return array{du: string, au: string} for links that keep the period
     */
    public function query(): array
    {
        return ['du' => (string) $this->from, 'au' => (string) $this->to];
    }

    public function label(): string
    {
        $format = fn (string $date) => Carbon::parse($date)->format('d/m/Y');

        return match (true) {
            $this->from && $this->to => "Du {$format($this->from)} au {$format($this->to)}",
            (bool) $this->from => "Depuis le {$format($this->from)}",
            (bool) $this->to => "Jusqu’au {$format($this->to)}",
            default => 'Toutes les dates',
        };
    }

    private static function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }
}
