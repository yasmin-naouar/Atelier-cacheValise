<?php

namespace App\Models;

use App\Models\Concerns\HasActivities;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'address'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasActivities, HasFactory;

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Adds sold_total, paid_total and due_total (validated sales only).
     */
    public function scopeWithBalance(Builder $query): void
    {
        $sold = "(select coalesce(sum(s.total), 0) from sales s where s.client_id = clients.id and s.status = 'validated')";
        $paid = "(select coalesce(sum(p.amount), 0) from sale_payments p join sales s on s.id = p.sale_id
            where s.client_id = clients.id and s.status = 'validated' and p.cancelled_at is null)";

        $query->select('clients.*')->selectRaw("$sold as sold_total, $paid as paid_total, $sold - $paid as due_total");
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '\\%_').'%';

        $query->where(function (Builder $q) use ($like) {
            foreach (['name', 'phone', 'email', 'address'] as $column) {
                $q->orWhere($column, 'like', $like);
            }
        });
    }
}
