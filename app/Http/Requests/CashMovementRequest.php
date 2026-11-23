<?php

namespace App\Http\Requests;

use App\Enums\CashMovementType;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashMovementRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['amount' => Money::normalize($this->input('amount'))]);
    }

    public function rules(): array
    {
        $correction = $this->input('type') === CashMovementType::Correction->value;

        return [
            'type' => ['required', Rule::in(array_keys(CashMovementType::options(manualOnly: true)))],
            // Only a correction chooses its direction; for the others it comes from the type.
            'direction' => $correction ? ['required', Rule::in(['in', 'out'])] : ['exclude'],
            'label' => ['required', 'string', 'max:150'],
            'notes' => [$correction ? 'required' : 'nullable', 'string', 'min:3', 'max:500'],
            'amount' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'lt:1000000000'],
            'movement_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'idempotency_key' => ['required', 'uuid'],
        ];
    }

    public function attributes(): array
    {
        return ['type' => 'type de mouvement', 'direction' => 'sens', 'label' => 'libellé', 'notes' => 'justification', 'amount' => 'montant', 'movement_date' => 'date'];
    }
}
