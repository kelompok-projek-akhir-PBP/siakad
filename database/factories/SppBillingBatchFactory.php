<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\SppBillingBatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SppBillingBatch>
 */
class SppBillingBatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'request_key' => (string) Str::uuid(), 'period' => '2026-12-01', 'due_date' => '2026-12-10',
            'status' => 'draft', 'created_by' => UserFactory::new(),
            'academic_year_id' => fn () => AcademicYear::create(['name' => fake()->unique()->numerify('####/####'),
                'start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_active' => true])->id,
        ];
    }
}
