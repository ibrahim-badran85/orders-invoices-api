<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => 'ORD-'.now()->format('Y').'-'.fake()->unique()->numerify('#####'),
            'customer_id' => Customer::factory(),
            'status' => OrderStatus::Draft,
            'currency' => 'USD',
            'subtotal_cents' => 0,
            'tax_cents' => 0,
            'total_cents' => 0,
            'tax_rate_basis_points' => 0,
            'notes' => null,
            'placed_at' => null,
        ];
    }
}
