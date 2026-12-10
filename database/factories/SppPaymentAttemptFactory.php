<?php

namespace Database\Factories;

use App\Models\SppBill;
use App\Models\SppPaymentAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SppPaymentAttempt>
 */
class SppPaymentAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'spp_bill_id' => SppBillFactory::new(), 'reference_id' => (string) Str::uuid(),
            'amount' => fn (array $attributes) => SppBill::findOrFail($attributes['spp_bill_id'])->amount,
            'bill_revision' => fn (array $attributes) => SppBill::findOrFail($attributes['spp_bill_id'])->revision,
            'currency' => 'IDR', 'status' => 'pending', 'gateway_session_id' => 'ps-'.fake()->unique()->bothify('????????????????????????'),
            'checkout_url' => 'https://checkout-staging.xendit.co/sessions/ps-test', 'expires_at' => now()->addMinutes(30),
        ];
    }
}
