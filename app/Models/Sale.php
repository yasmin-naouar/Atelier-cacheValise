<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\CashMovementType;
use App\Enums\SaleStatus;
use App\Models\Concerns\HasActivities;
use App\Models\Concerns\TracksPayments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Vente / facture. Everything but the fillable fields is set by SalesService.
 */
#[Fillable(['client_id', 'sale_date', 'notes'])]
class Sale extends Model implements Payable
{
    use HasActivities, TracksPayments;

    private const PAID = '(select coalesce(sum(p.amount), 0) from sale_payments p where p.sale_id = sales.id and p.cancelled_at is null)';

    protected static function booted(): void
    {
        static::deleting(function (self $sale) {
            if (! $sale->isDraft()) {
                throw new LogicException('Only a draft can be deleted.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'sale_date' => 'date:Y-m-d',
            'status' => SaleStatus::class,
            'subtotal' => 'decimal:3',
            'discount_total' => 'decimal:3',
            'total' => 'decimal:3',
            'validated_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SaleLine::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function isDraft(): bool
    {
        return $this->status === SaleStatus::Draft;
    }

    public function isValidated(): bool
    {
        return $this->status === SaleStatus::Validated;
    }

    public function title(): string
    {
        return $this->number ?? "Brouillon n° {$this->id}";
    }

    /**
     * The name printed on the invoice once validated, the current one before.
     */
    public function clientLabel(): string
    {
        return ($this->isDraft() ? $this->client?->name : $this->client_name) ?? 'Vente comptoir';
    }

    public function remaining(): string
    {
        return $this->isValidated() ? bcsub($this->total, $this->paid(), 3) : '0.000';
    }

    public function notPayableReason(): ?string
    {
        return $this->isValidated() ? null : 'Seule une facture validée peut être réglée.';
    }

    public function cashType(): CashMovementType
    {
        return CashMovementType::SalePayment;
    }

    public function cashDirection(): string
    {
        return 'in';
    }

    public function paymentLabel(): string
    {
        return "Règlement {$this->number} · {$this->clientLabel()}";
    }

    public function activityPrefix(): string
    {
        return 'sale';
    }

    /**
     * @return array{0: string, 1: string} label and colour
     */
    public function state(): array
    {
        return match (true) {
            $this->isDraft() => ['Brouillon', 'grey'],
            ! $this->isValidated() => ['Annulée', 'grey'],
            ! $this->isDue() => ['Réglée', 'green'],
            $this->isPartlyPaid() => ['Partielle', 'red'],
            default => ['À régler', 'amber'],
        };
    }

    public function cost(): string
    {
        return $this->lines->reduce(fn (string $sum, SaleLine $line) => bcadd($sum, $line->cost(), 3), '0.000');
    }

    public function margin(): string
    {
        return bcsub($this->total, $this->cost(), 3);
    }

    public function scopeWithPaid(Builder $query): void
    {
        $query->select('sales.*')->selectRaw(self::PAID.' as paid_total');
    }

    public function scopeInState(Builder $query, string $state): void
    {
        match ($state) {
            'draft', 'cancelled' => $query->where('status', $state),
            'due' => $query->where('status', SaleStatus::Validated)->whereRaw('sales.total > '.self::PAID),
            'paid' => $query->where('status', SaleStatus::Validated)->whereRaw('sales.total = '.self::PAID),
            default => null,
        };
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '\\%_').'%';

        $query->where(fn (Builder $q) => $q
            ->where('number', 'like', $like)
            ->orWhere('client_name', 'like', $like)
            ->orWhereHas('client', fn (Builder $c) => $c->where('name', 'like', $like)));
    }
}
