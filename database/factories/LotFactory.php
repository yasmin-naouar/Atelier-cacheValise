<?php

namespace Database\Factories;

use App\Enums\LotStatus;
use App\Models\Lot;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lot>
 */
class LotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numerify('LOT-TEST-####'),
            'product_id' => Product::factory(),
            'quantity' => 100,
            'production_date' => '2026-11-01',
            'status' => LotStatus::Preparation,
        ];
    }

    public function finished(): static
    {
        return $this->state(['status' => LotStatus::Finished, 'finished_at' => '2026-11-10']);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => LotStatus::Cancelled]);
    }
}
