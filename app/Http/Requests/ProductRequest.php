<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'reference' => is_string($this->reference) ? mb_strtoupper($this->reference) : $this->reference,
            'suggested_price' => Money::normalize($this->suggested_price),
        ]);
    }

    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:30', Rule::unique(Product::class)->ignore($this->route('product'))],
            'name' => ['required', 'string', 'max:150'],
            'dimensions' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'suggested_price' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'lt:1000000000'],
        ];
    }

    public function attributes(): array
    {
        return ['reference' => 'référence', 'name' => 'désignation', 'suggested_price' => 'prix conseillé'];
    }
}
