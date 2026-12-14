<?php

namespace Database\Factories;

use App\Models\PaymentWebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentWebhookEvent>
 */
class PaymentWebhookEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_key' => hash('sha256', (string) Str::uuid()), 'event_name' => 'payment_session.completed',
            'reference_id' => (string) Str::uuid(), 'gateway_session_id' => 'ps-test',
            'payload' => [], 'status' => 'received',
        ];
    }
}
