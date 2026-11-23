<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChargePayment extends Payment
{
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    public function payableKey(): array
    {
        return [Charge::class, $this->charge_id];
    }

    public function payableUrl(): string
    {
        return route('charges.show', $this->charge_id);
    }
}
