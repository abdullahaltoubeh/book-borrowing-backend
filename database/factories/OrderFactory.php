<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Note: this factory writes rows directly and does NOT touch book stock.
 * Use the OrderService / OrderStatusService for realistic flows.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_number' => Order::generateOrderNumber(),
            'user_id' => User::factory(),
            'status' => OrderStatus::Preparing,
            'payment_status' => PaymentStatus::Unpaid,
            'delivery_address' => fake()->streetAddress(),
            'delivery_city' => 'Damascus',
            'latitude' => 33.5138,
            'longitude' => 36.2765,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_reference' => null,
            'total_amount' => 0,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Sent,
            'sent_at' => now(),
            'stock_deducted_at' => now(),
        ]);
    }

    public function received(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Received,
            'sent_at' => now()->subDay(),
            'received_at' => now(),
            'stock_deducted_at' => now()->subDay(),
        ]);
    }
}
