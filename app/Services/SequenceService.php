<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use LogicException;

class SequenceService
{
    /**
     * Next number of a series, e.g. next('LOT', 2026) => "LOT-2026-001".
     *
     * Must run inside the transaction that saves the numbered record: the row lock keeps
     * numbers unique, and a rollback gives the number back so there are no gaps.
     */
    public function next(string $prefix, int $year): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('A number must be taken inside a transaction.');
        }

        $name = "$prefix-$year";

        // One atomic statement, so the row is locked exclusively from the start. Insert-then-lock
        // takes a shared lock first, and two simultaneous requests deadlock upgrading it.
        DB::table('sequences')->upsert(
            [['name' => $name, 'last_value' => 1]],
            ['name'],
            ['last_value' => DB::raw('sequences.last_value + 1')],
        );
        $value = DB::table('sequences')->where('name', $name)->lockForUpdate()->value('last_value');

        return sprintf('%s-%03d', $name, $value);
    }
}
