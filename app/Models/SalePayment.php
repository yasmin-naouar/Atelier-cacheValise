<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalePayment extends Payment
{
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function payableKey(): array
    {
        return [Sale::class, $this->sale_id];
    }

    public function payableUrl(): string
    {
        return route('sales.show', $this->sale_id);
    }
}
