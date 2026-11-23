<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => fake()->unique()->bothify('CV####'),
            'name' => 'Cache-valise '.fake()->word(),
            'suggested_price' => '45.000',
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
