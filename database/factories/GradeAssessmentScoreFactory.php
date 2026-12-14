<?php

namespace Database\Factories;

use App\Models\GradeAssessment;
use App\Models\GradeAssessmentScore;
use App\Models\Student;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeAssessmentScore>
 */
class GradeAssessmentScoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grade_assessment_id' => GradeAssessmentFactory::new(),
            'student_id' => function (array $attributes): int {
                $assessment = GradeAssessment::findOrFail($attributes['grade_assessment_id']);
                $assignment = TeachingAssignment::findOrFail($assessment->teaching_assignment_id);

                return Student::create(['user_id' => UserFactory::new()->create()->id, 'nis' => fake()->unique()->numerify('##########'),
                    'name' => fake()->name(), 'gender' => 'L', 'birth_place' => 'Bandung', 'birth_date' => '2010-01-01',
                    'phone' => fake()->unique()->numerify('08##########'), 'major_id' => $assignment->classroom->major_id, 'status' => 'aktif'])->id;
            },
            'score' => 80, 'is_exempt' => false, 'reason' => 'Penilaian praktik', 'updated_by_user_id' => UserFactory::new(),
        ];
    }
}
