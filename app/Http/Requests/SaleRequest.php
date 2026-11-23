<?php

namespace App\Http\Requests;

use App\Enums\LotStatus;
use App\Services\SalesService;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $lines = $this->input('lines');

        if (is_array($lines)) {
            $this->merge(['lines' => array_map(fn ($line) => ! is_array($line) ? $line : array_merge($line, [
                'unit_price' => Money::normalize($line['unit_price'] ?? null),
                'discount' => Money::normalize($line['discount'] ?? null),
            ]), array_values($lines))]);
        }
    }

    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'sale_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*' => ['required', 'array'],
            'lines.*.lot_id' => ['required', 'integer', Rule::exists('lots', 'id')->where('status', LotStatus::Finished->value)],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.unit_price' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'lt:100000'],
            'lines.*.discount' => ['nullable', 'numeric', 'decimal:0,3', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $total = '0';

            foreach ($this->input('lines') as $i => $line) {
                $subtotal = SalesService::lineSubtotal((string) $line['quantity'], (string) $line['unit_price']);
                $discount = (string) ($line['discount'] ?? '0');

                if (bccomp($discount, $subtotal, 3) > 0) {
                    $validator->errors()->add("lines.$i.discount", 'La remise dépasse le montant de la ligne.');
                }

                $total = bcadd($total, bcsub($subtotal, $discount, 3), 3);
            }

            if (bccomp($total, '0', 3) <= 0 && $validator->errors()->isEmpty()) {
                $validator->errors()->add('lines', 'Le total de la facture doit être supérieur à zéro.');
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'client', 'sale_date' => 'date', 'lines' => 'lignes', 'lines.*' => 'ligne', 'lines.*.lot_id' => 'lot',
            'lines.*.quantity' => 'quantité', 'lines.*.unit_price' => 'prix unitaire', 'lines.*.discount' => 'remise',
        ];
    }
}
