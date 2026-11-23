<?php

namespace Database\Factories;

use App\Enums\ExpenseCategory;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->company(), 'type' => ExpenseCategory::Fabric];
    }
}
