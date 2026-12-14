<?php

namespace Database\Factories;

use App\Models\StudentSppRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentSppRate>
 */
class StudentSppRateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => fn () => SppBillFactory::new()->create()->student_id,
            'spp_rate_id' => SppRateFactory::new(), 'rate_name' => 'SPP Reguler', 'amount' => 300000,
            'effective_month' => '2026-07-01', 'created_by' => UserFactory::new(),
        ];
    }
}
