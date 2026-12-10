<?php

namespace Database\Factories;

use App\Models\AcademicAuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicAuditLog>
 */
class AcademicAuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => UserFactory::new(), 'action' => 'report.published', 'subject_type' => 'report_card', 'subject_id' => ReportCardFactory::new(),
        ];
    }
}
