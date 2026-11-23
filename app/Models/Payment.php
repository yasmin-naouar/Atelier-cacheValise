<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\CannotBeDeleted;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Written only by PaymentService.
 */
#[Fillable(['payment_date', 'amount', 'method', 'reference', 'idempotency_key'])]
abstract class Payment extends Model
{
    use CannotBeDeleted;

    protected function casts(): array
    {
        return [
            'payment_date' => 'date:Y-m-d',
            'amount' => 'decimal:3',
            'method' => PaymentMethod::class,
            'cancelled_at' => 'datetime',
        ];
    }

    /** Class and id of what is paid. */
    abstract public function payableKey(): array;

    abstract public function payableUrl(): string;

    public function cashKey(): string
    {
        return Str::singular($this->getTable()).":{$this->id}";
    }
}
