<?php

namespace Database\Factories;

use App\Models\GradingPolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingPolicy>
 */
class GradingPolicyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teaching_assignment_id' => TeachingAssignmentFactory::new(),
            'kkm' => 70, 'weight_activity' => 20, 'weight_lesson' => 40, 'weight_exam' => 40, 'weight_uts' => 50, 'weight_uas' => 50,
        ];
    }
}
