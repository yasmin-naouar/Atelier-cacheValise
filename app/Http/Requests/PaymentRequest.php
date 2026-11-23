<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['amount' => Money::normalize($this->input('amount'))]);
    }

    public function rules(): array
    {
        return [
            'payment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'lt:1000000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return ['payment_date' => 'date de paiement', 'amount' => 'montant', 'method' => 'mode de paiement', 'reference' => 'référence'];
    }
}
