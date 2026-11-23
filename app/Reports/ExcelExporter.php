<?php

namespace App\Reports;

use App\Support\Period;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelExporter
{
    private const FIRST_ROW = 4;

    public function write(ReportTable $table, Period $period, string $target): void
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr($table->title, 0, 31));
        $sheet->setCellValueExplicit('A1', $table->title, DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A2', $period->label().($table->note ? " — {$table->note}" : ''), DataType::TYPE_STRING);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $last = Coordinate::stringFromColumnIndex(count($table->columns));
        $head = self::FIRST_ROW;
        $end = $head + count($table->rows);

        foreach ($table->columns as $i => $column) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValueExplicit("$letter$head", $column->label, DataType::TYPE_STRING);
            $sheet->getColumnDimension($letter)->setWidth(match ($column->type) {
                'text' => 26, 'date' => 13, default => 18
            });

            foreach ($table->rows as $r => $row) {
                $this->cell($sheet, $letter.($head + 1 + $r), $column, $row[$column->key] ?? null);
            }

            if (isset($table->totals[$column->key])) {
                $this->cell($sheet, $letter.($end + 1), $column, $table->totals[$column->key]);
            }

            $format = match ($column->type) {
                'money' => '#,##0.000', 'int' => '#,##0', 'date' => 'dd/mm/yyyy', default => null
            };

            if ($format) {
                $sheet->getStyle("$letter".($head + 1).":$letter".($end + 1))->getNumberFormat()->setFormatCode($format);
            }

            if ($column->isNumeric()) {
                $sheet->getStyle("$letter$head")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
        }

        $sheet->getStyle("A$head:$last$head")->getFont()->setBold(true);
        $sheet->freezePane('A'.($head + 1));

        if ($table->rows) {
            $sheet->setAutoFilter("A$head:$last$end");
        }

        if ($table->totals) {
            $sheet->setCellValueExplicit('A'.($end + 1), 'Total', DataType::TYPE_STRING);
            $sheet->getStyle('A'.($end + 1).":$last".($end + 1))->getFont()->setBold(true);
        }

        (new Xlsx($book))->save($target);
        $book->disconnectWorksheets();
    }

    /**
     * Types are explicit: a text starting with "=" must never become a formula.
     */
    private function cell($sheet, string $at, Column $column, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        match ($column->type) {
            'money', 'int' => $sheet->setCellValueExplicit($at, (string) $value, DataType::TYPE_NUMERIC),
            'date' => $sheet->setCellValueExplicit($at, Date::PHPToExcel(Carbon::parse($value)), DataType::TYPE_NUMERIC),
            default => $sheet->setCellValueExplicit($at, (string) $value, DataType::TYPE_STRING),
        };
    }
}
