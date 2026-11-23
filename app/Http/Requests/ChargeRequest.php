<?php

namespace App\Http\Requests;

use App\Enums\ExpenseCategory;
use App\Services\ChargeService;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChargeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'quantity' => Money::normalize($this->input('quantity')),
            'unit_price' => Money::normalize($this->input('unit_price')),
        ]);
    }

    public function rules(): array
    {
        return [
            'lot_id' => ['required', 'integer', Rule::exists('lots', 'id')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'charge_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'label' => ['required', 'string', 'max:200'],
            'quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'lt:1000000'],
            'unit' => ['nullable', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'lt:1000000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['quantity', 'unit_price'])) {
                return;
            }

            if (bccomp(ChargeService::amount((string) $this->input('quantity'), (string) $this->input('unit_price')), '0', 3) === 0) {
                $validator->errors()->add('unit_price', 'Le montant calculé est inférieur à 0,001 DT.');
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'lot_id' => 'lot', 'supplier_id' => 'fournisseur', 'category' => 'catégorie', 'charge_date' => 'date de charge',
            'label' => 'désignation', 'quantity' => 'quantité', 'unit' => 'unité', 'unit_price' => 'prix unitaire',
        ];
    }
}
