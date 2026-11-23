<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Models\Concerns\HasActivities;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'contact', 'phone', 'address', 'city'])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasActivities, HasFactory;

    protected function casts(): array
    {
        return ['type' => ExpenseCategory::class];
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    /**
     * Adds charged_total, paid_total and due_total (cancelled operations excluded).
     */
    public function scopeWithBalance(Builder $query): void
    {
        $charged = '(select coalesce(sum(c.amount), 0) from charges c where c.supplier_id = suppliers.id and c.cancelled_at is null)';
        $paid = '(select coalesce(sum(p.amount), 0) from charge_payments p join charges c on c.id = p.charge_id
            where c.supplier_id = suppliers.id and c.cancelled_at is null and p.cancelled_at is null)';

        $query->select('suppliers.*')->selectRaw("$charged as charged_total, $paid as paid_total, $charged - $paid as due_total");
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '\\%_').'%';

        $query->where(function (Builder $q) use ($like) {
            foreach (['name', 'contact', 'phone', 'city'] as $column) {
                $q->orWhere($column, 'like', $like);
            }
        });
    }
}
