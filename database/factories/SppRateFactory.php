<?php

namespace Database\Factories;

use App\Models\SppRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SppRate>
 */
class SppRateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'SPP '.fake()->unique()->word(), 'amount' => 300000, 'is_active' => true,
        ];
    }
}
