<?php

namespace App\Http\Requests;

use App\Enums\LotStatus;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LotRequest extends FormRequest
{
    public function rules(): array
    {
        $lot = $this->route('lot');

        // A disabled model is refused, unless the lot already uses it.
        $product = Rule::exists(Product::class, 'id')->where(fn ($query) => $query->where(
            fn ($q) => $q->where('is_active', true)->when($lot, fn ($q) => $q->orWhere('id', $lot->product_id))
        ));

        $rules = [
            'product_id' => ['required', 'integer', $product],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'production_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'started_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($lot?->status === LotStatus::Finished) {
            $rules['finished_at'] = ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'];

            if ($this->filled('started_at')) {
                $rules['finished_at'][] = 'after_or_equal:started_at';
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'product_id' => 'modèle',
            'quantity' => 'quantité',
            'production_date' => 'date de production',
            'started_at' => 'date de début',
            'finished_at' => 'date de fin',
            'notes' => 'observations',
        ];
    }
}
