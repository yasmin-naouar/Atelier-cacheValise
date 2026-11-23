<?php

namespace App\Models\Concerns;

trait TracksPayments
{
    /**
     * Lists should load it with withPaid(); otherwise it is read from the database.
     */
    public function paid(): string
    {
        $paid = $this->attributes['paid_total'] ?? $this->payments()->whereNull('cancelled_at')->sum('amount');

        return bcadd((string) $paid, '0', 3);
    }

    public function isPartlyPaid(): bool
    {
        return bccomp($this->paid(), '0', 3) > 0;
    }

    public function isDue(): bool
    {
        return bccomp($this->remaining(), '0', 3) > 0;
    }
}
