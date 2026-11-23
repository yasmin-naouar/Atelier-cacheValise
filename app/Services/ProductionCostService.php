<?php

namespace App\Services;

use App\Enums\ExpenseCategory;
use App\Models\Lot;

class ProductionCostService
{
    /**
     * Cost of a lot from its charges, paid or not; cancelled charges are excluded.
     *
     * @return array{categories: array<string, string>, total: string, unit: string}
     */
    public function forLot(Lot $lot): array
    {
        $sums = $lot->charges()->active()->groupBy('category')->selectRaw('category, sum(amount) as total')->toBase()->pluck('total', 'category');

        $categories = [];
        $total = '0.000';

        foreach (ExpenseCategory::cases() as $category) {
            $categories[$category->value] = bcadd((string) ($sums[$category->value] ?? '0'), '0', 3);
            $total = bcadd($total, $categories[$category->value], 3);
        }

        return [
            'categories' => $categories,
            'total' => $total,
            'unit' => bcround(bcdiv($total, (string) $lot->quantity, 10), 3),
        ];
    }
}
