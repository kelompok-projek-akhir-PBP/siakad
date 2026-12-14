<?php

namespace Database\Factories;

use App\Models\ReportCard;
use App\Models\ReportCardItem;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportCardItem>
 */
class ReportCardItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'report_card_id' => ReportCardFactory::new(),
            'teaching_assignment_id' => function (array $attributes): int {
                $report = ReportCard::findOrFail($attributes['report_card_id']);

                return TeachingAssignment::where('classroom_id', $report->enrollment->classroom_id)->where('semester_id', $report->semester_id)->firstOrFail()->id;
            },
            'subject_name' => fake()->word(), 'final_score' => 80, 'kkm' => 70, 'calculation' => ['components' => ['activity' => 80, 'lesson' => 80, 'exam' => 80]],
        ];
    }
}
