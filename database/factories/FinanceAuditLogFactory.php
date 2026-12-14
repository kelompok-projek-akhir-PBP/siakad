<?php

namespace Database\Factories;

use App\Models\FinanceAuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceAuditLog>
 */
class FinanceAuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => UserFactory::new(), 'action' => 'bill.cancelled', 'subject_type' => 'spp_bills',
            'subject_id' => SppBillFactory::new(), 'reason' => 'Koreksi nominal', 'before' => [], 'after' => [],
        ];
    }
}
