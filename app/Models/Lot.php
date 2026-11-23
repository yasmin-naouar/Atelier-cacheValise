<?php

namespace App\Models;

use App\Enums\LotStatus;
use App\Models\Concerns\HasActivities;
use Database\Factories\LotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lot de production. Number and status are only set by LotService.
 */
#[Fillable(['product_id', 'quantity', 'production_date', 'started_at', 'finished_at', 'notes'])]
class Lot extends Model
{
    /** @use HasFactory<LotFactory> */
    use HasActivities, HasFactory;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'production_date' => 'date:Y-m-d',
            'started_at' => 'date:Y-m-d',
            'finished_at' => 'date:Y-m-d',
            'status' => LotStatus::class,
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    public function saleLines(): HasMany
    {
        return $this->hasMany(SaleLine::class);
    }

    /**
     * Lists should load it with withSold(); otherwise it is read from the database.
     */
    public function soldQuantity(): int
    {
        return (int) ($this->attributes['sold_total'] ?? $this->saleLines()->sold()->sum('quantity'));
    }

    /**
     * Informative: negative when more was sold than produced, which is allowed.
     */
    public function remainingQuantity(): int
    {
        return $this->quantity - $this->soldQuantity();
    }

    public function scopeWithSold(Builder $query): void
    {
        $query->select('lots.*')->selectRaw("(select coalesce(sum(l.quantity), 0) from sale_lines l join sales s on s.id = l.sale_id
            where l.lot_id = lots.id and s.status = 'validated') as sold_total");
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '\\%_').'%';

        $query->where(fn (Builder $q) => $q
            ->where('number', 'like', $like)
            ->orWhereHas('product', fn (Builder $p) => $p->search($term)));
    }
}
