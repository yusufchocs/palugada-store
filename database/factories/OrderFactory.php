<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * A proof is waiting for the cashier.
     */
    public function inReview(): static
    {
        return $this->state(fn (): array => [
            'status' => OrderStatus::PaymentReview,
            'payment_method' => PaymentMethod::Transfer,
            'payment_proof' => 'payment-proofs/test/'.Str::random(12).'.webp',
            'proof_uploaded_at' => now(),
        ]);
    }

    /**
     * Define the model's default state: waiting for payment.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'PLG-'.Str::upper(Str::random(10)),
            'user_id' => User::factory(),
            'status' => OrderStatus::PendingPayment,
            'total' => fake()->numberBetween(15, 200) * 100_000,
            'payment_due_at' => now()->addDay(),
        ];
    }
}
