<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['lot_id', 'quantity', 'unit_price', 'discount', 'total'])]
class SaleLine extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:3',
            'discount' => 'decimal:3',
            'total' => 'decimal:3',
            'unit_cost' => 'decimal:3',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function label(): string
    {
        return $this->description ?? "{$this->lot->product->reference} · {$this->lot->product->name}";
    }

    /**
     * Cost of the goods sold, from the unit cost copied at validation.
     */
    public function cost(): string
    {
        return bcmul($this->unit_cost ?? '0', (string) $this->quantity, 3);
    }

    public function scopeSold(Builder $query): void
    {
        $query->whereHas('sale', fn (Builder $q) => $q->where('status', 'validated'));
    }
}
