<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeachingAssignment>
 */
class TeachingAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'semester_id' => function (): int {
                $year = AcademicYear::create(['name' => fake()->unique()->numerify('####/####'), 'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true]);

                return Semester::create(['academic_year_id' => $year->id, 'type' => 'ganjil', 'start_date' => '2026-07-01', 'end_date' => '2026-12-31', 'is_active' => true])->id;
            },
            'classroom_id' => function (array $attributes): int {
                $major = Major::create(['name' => fake()->unique()->word(), 'abbrevation' => fake()->unique()->lexify('???'), 'is_active' => true]);

                return Classroom::create(['academic_year_id' => Semester::findOrFail($attributes['semester_id'])->academic_year_id,
                    'major_id' => $major->id, 'grade_level' => 10, 'class_number' => 1])->id;
            },
            'teacher_id' => function (): int {
                return Teacher::create(['user_id' => UserFactory::new()->create()->id, 'nip' => fake()->unique()->numerify('##########'),
                    'name' => fake()->name(), 'gender' => 'L', 'birth_place' => 'Bandung', 'birth_date' => '1980-01-01', 'phone' => fake()->unique()->numerify('08##########'), 'status' => 'aktif'])->id;
            },
            'subject_id' => fn () => Subject::create(['name' => fake()->unique()->word(), 'kkm' => 70, 'weight_activity' => 20, 'weight_lesson' => 40, 'weight_exam' => 40, 'is_active' => true])->id,
            'weekly_jp_target' => 4,
        ];
    }
}
