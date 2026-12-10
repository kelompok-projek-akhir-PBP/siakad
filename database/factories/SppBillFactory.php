<?php

namespace Database\Factories;

use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\SppBill;
use App\Models\SppBillingBatch;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SppBill>
 */
class SppBillFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'spp_billing_batch_id' => SppBillingBatchFactory::new(),
            'academic_year_id' => fn (array $attributes) => SppBillingBatch::findOrFail($attributes['spp_billing_batch_id'])->academic_year_id,
            'classroom_id' => function (array $attributes): int {
                $major = Major::create(['name' => fake()->unique()->word(), 'abbrevation' => fake()->unique()->lexify('???'), 'is_active' => true]);

                return Classroom::create(['academic_year_id' => $attributes['academic_year_id'], 'major_id' => $major->id, 'grade_level' => 10, 'class_number' => 1])->id;
            },
            'student_id' => function (array $attributes): int {
                $classroom = Classroom::findOrFail($attributes['classroom_id']);
                $student = Student::create(['user_id' => UserFactory::new()->create()->id, 'nis' => fake()->unique()->numerify('##########'),
                    'name' => fake()->name(), 'gender' => 'L', 'birth_place' => 'Bandung', 'birth_date' => '2010-01-01',
                    'phone' => fake()->unique()->numerify('08##########'), 'major_id' => $classroom->major_id, 'status' => 'aktif']);
                ClassEnrollment::create(['student_id' => $student->id, 'classroom_id' => $classroom->id, 'academic_year_id' => $attributes['academic_year_id']]);

                return $student->id;
            },
            'identity_snapshot' => fn (array $attributes) => ['name' => Student::findOrFail($attributes['student_id'])->name,
                'nis' => Student::findOrFail($attributes['student_id'])->nis, 'classroom' => 'X Test 1'],
            'period' => '2026-12-01', 'due_date' => '2026-12-10', 'rate_name' => 'SPP Reguler', 'amount' => 300000,
            'status' => 'unpaid', 'issued_at' => now(), 'revision' => 1,
        ];
    }
}
