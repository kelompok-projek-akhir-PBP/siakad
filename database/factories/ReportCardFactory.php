<?php

namespace Database\Factories;

use App\Models\ClassEnrollment;
use App\Models\GradeAssessment;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportCard>
 */
class ReportCardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_enrollment_id' => function (): int {
                $score = GradeAssessmentScoreFactory::new()->create();
                $assessment = GradeAssessment::findOrFail($score->grade_assessment_id);
                $assignment = TeachingAssignment::findOrFail($assessment->teaching_assignment_id);

                return ClassEnrollment::create(['student_id' => $score->student_id, 'classroom_id' => $assignment->classroom_id,
                    'academic_year_id' => $assignment->semester->academic_year_id])->id;
            },
            'semester_id' => fn (array $attributes) => Semester::where('academic_year_id', ClassEnrollment::findOrFail($attributes['class_enrollment_id'])->academic_year_id)->firstOrFail()->id,
            'status' => 'draft', 'revision' => 1,
        ];
    }
}
