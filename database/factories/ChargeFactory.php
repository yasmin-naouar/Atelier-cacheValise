<?php

namespace Database\Factories;

use App\Enums\ExpenseCategory;
use App\Models\Charge;
use App\Models\Lot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Charge>
 */
class ChargeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numerify('CHG-TEST-####'),
            'lot_id' => Lot::factory(),
            'category' => ExpenseCategory::Fabric,
            'charge_date' => '2026-11-02',
            'label' => 'Tissu gris',
            'quantity' => '100.000',
            'unit_price' => '8.000',
            'amount' => '800.000',
        ];
    }
}
