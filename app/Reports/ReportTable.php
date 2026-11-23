<?php

namespace App\Reports;

/**
 * One report, shown the same way on screen, in PDF and in Excel.
 */
final readonly class ReportTable
{
    /** @var array<string, string> */
    public array $totals;

    /**
     * @param  list<Column>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, string>  $totals  replaces or adds to the computed totals
     */
    public function __construct(
        public string $title,
        public array $columns,
        public array $rows,
        array $totals = [],
        public ?string $note = null,
    ) {
        $sums = [];

        foreach ($columns as $column) {
            if ($column->total) {
                $sums[$column->key] = array_reduce($rows, fn (string $sum, array $row) => bcadd($sum, (string) ($row[$column->key] ?? '0'), $column->type === 'money' ? 3 : 0), '0');
            }
        }

        $this->totals = $rows ? $totals + $sums : [];
    }
}
