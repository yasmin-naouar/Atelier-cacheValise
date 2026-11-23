<?php

namespace App\Contracts;

use App\Enums\CashMovementType;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Something that receives payments: a charge (money out) or a sale (money in).
 */
interface Payable
{
    public function payments(): HasMany;

    public function paid(): string;

    public function remaining(): string;

    /** Why it cannot be paid, or null. */
    public function notPayableReason(): ?string;

    public function cashType(): CashMovementType;

    /** 'in' or 'out' */
    public function cashDirection(): string;

    public function paymentLabel(): string;

    /** Prefix of the actions in the history: 'charge' or 'sale'. */
    public function activityPrefix(): string;
}
