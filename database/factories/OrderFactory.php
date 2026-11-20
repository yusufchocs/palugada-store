<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_code' => 'ORD-'.Str::upper(Str::random(8)),
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'fulfillment_method' => OrderType::StorePickup,
            'pickup_verification_code' => Order::generatePickupCode(),
            'shipping_tracking_number' => null,
            'recipient_name' => fake()->name(),
            'recipient_phone' => fake()->numerify('08##########'),
            'delivery_address' => null,
            'amount' => fake()->numberBetween(2_000_000, 12_000_000),
            'payment_status' => OrderStatus::Pending,
            'payment_method' => null,
            'midtrans_snap_token' => null,
            'midtrans_transaction_id' => null,
            'booking_verified_at' => null,
            'wa_confirmed' => false,
            'warranty_valid_until' => null,
            'verified_by_admin' => null,
        ];
    }

    /**
     * Indicate that the order will be delivered.
     */
    public function delivery(): static
    {
        return $this->state(fn (array $attributes): array => [
            'fulfillment_method' => OrderType::Delivery,
            'pickup_verification_code' => null,
            'delivery_address' => fake()->streetAddress().', '.fake()->city(),
        ]);
    }

    public function shipping(): static
    {
        return $this->delivery();
    }

    /**
     * Indicate that payment succeeded.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_status' => OrderStatus::Paid,
            'midtrans_snap_token' => Str::random(36),
            'payment_method' => fake()->randomElement(['qris', 'gopay', 'shopeepay', 'bank_transfer']),
            'booking_verified_at' => now(),
        ]);
    }

    public function paidBooked(): static
    {
        return $this->paid();
    }

    /**
     * Indicate that the unit was handed over and the 30 day warranty started.
     */
    public function completed(): static
    {
        return $this->paid()->state(fn (array $attributes): array => [
            'wa_confirmed' => true,
            'warranty_valid_until' => now()->addDays(30)->toDateString(),
            'verified_by_admin' => Admin::factory(),
        ]);
    }

    /**
     * Indicate that payment expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_status' => OrderStatus::Expired,
        ]);
    }
}
