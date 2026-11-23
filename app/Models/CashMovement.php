<?php

namespace App\Models;

use App\Enums\CashMovementType;
use App\Models\Concerns\CannotBeDeleted;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Journal de caisse: append-only. A mistake is corrected by a reversing movement.
 */
#[Fillable(['movement_date', 'type', 'direction', 'amount', 'label', 'notes', 'source_type', 'source_id', 'reversal_of_id', 'dedupe_key', 'user_id'])]
class CashMovement extends Model
{
    use CannotBeDeleted;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('A cash movement cannot be changed.'));
    }

    protected function casts(): array
    {
        return [
            'movement_date' => 'date:Y-m-d',
            'type' => CashMovementType::class,
            'amount' => 'decimal:3',
        ];
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    /**
     * Adds running_balance: the balance after each movement, in the order of the journal.
     * It is computed on the whole journal, so filters applied afterwards do not change it.
     */
    public function scopeWithRunningBalance(Builder $query): void
    {
        $query->fromSub(
            self::query()->toBase()->select('cash_movements.*')
                ->selectRaw("sum(case direction when 'in' then amount else -amount end) over (order by movement_date, id) as running_balance"),
            'cash_movements',
        );
    }

    public function isIn(): bool
    {
        return $this->direction === 'in';
    }

    public function canBeCancelled(): bool
    {
        return $this->type->isManual() && $this->reversal_of_id === null && $this->reversal === null;
    }
}
