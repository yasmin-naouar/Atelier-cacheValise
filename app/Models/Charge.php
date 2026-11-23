<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\CashMovementType;
use App\Enums\ExpenseCategory;
use App\Models\Concerns\CannotBeDeleted;
use App\Models\Concerns\HasActivities;
use App\Models\Concerns\TracksPayments;
use Database\Factories\ChargeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Charge de fabrication. Number, amount and cancellation are only set by ChargeService.
 */
#[Fillable(['lot_id', 'supplier_id', 'category', 'charge_date', 'label', 'quantity', 'unit', 'unit_price'])]
class Charge extends Model implements Payable
{
    /** @use HasFactory<ChargeFactory> */
    use CannotBeDeleted, HasActivities, HasFactory, TracksPayments;

    private const PAID = '(select coalesce(sum(p.amount), 0) from charge_payments p where p.charge_id = charges.id and p.cancelled_at is null)';

    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'charge_date' => 'date:Y-m-d',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:3',
            'amount' => 'decimal:3',
            'cancelled_at' => 'datetime',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ChargePayment::class);
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function remaining(): string
    {
        return $this->isCancelled() ? '0.000' : bcsub($this->amount, $this->paid(), 3);
    }

    public function notPayableReason(): ?string
    {
        return $this->isCancelled() ? 'Cette charge est annulée.' : null;
    }

    public function cashType(): CashMovementType
    {
        return CashMovementType::ChargePayment;
    }

    public function cashDirection(): string
    {
        return 'out';
    }

    public function paymentLabel(): string
    {
        return "Paiement {$this->number} · {$this->label}";
    }

    public function activityPrefix(): string
    {
        return 'charge';
    }

    /**
     * @return array{0: string, 1: string} label and colour
     */
    public function state(): array
    {
        return match (true) {
            $this->isCancelled() => ['Annulée', 'red'],
            ! $this->isDue() => ['Payée', 'green'],
            $this->isPartlyPaid() => ['Partielle', 'amber'],
            default => ['À payer', 'grey'],
        };
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('charges.cancelled_at');
    }

    public function scopeWithPaid(Builder $query): void
    {
        $query->select('charges.*')->selectRaw(self::PAID.' as paid_total');
    }

    public function scopeInState(Builder $query, string $state): void
    {
        match ($state) {
            'due' => $query->active()->whereRaw('charges.amount > '.self::PAID),
            'paid' => $query->active()->whereRaw('charges.amount = '.self::PAID),
            'cancelled' => $query->whereNotNull('charges.cancelled_at'),
            default => null,
        };
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '\\%_').'%';

        $query->where(fn (Builder $q) => $q
            ->where('charges.number', 'like', $like)
            ->orWhere('label', 'like', $like)
            ->orWhereHas('lot', fn (Builder $l) => $l->where('number', 'like', $like))
            ->orWhereHas('supplier', fn (Builder $s) => $s->where('name', 'like', $like)));
    }
}
