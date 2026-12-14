<?php

namespace Database\Factories;

use App\Models\GradeAssessment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeAssessment>
 */
class GradeAssessmentFactory extends Factory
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
            'title' => fake()->sentence(3), 'category' => 'activity', 'weight' => 1, 'is_included' => true,
        ];
    }
}
