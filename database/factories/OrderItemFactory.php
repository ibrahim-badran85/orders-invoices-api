<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 5);
        $unitPrice = fake()->numberBetween(5_000, 100_000);

        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'position' => 1,
            'description' => ucfirst(fake()->words(3, true)),
            'quantity' => $quantity,
            'unit_price_cents' => $unitPrice,
            'currency' => 'USD',
            'line_total_cents' => $unitPrice * $quantity,
        ];
    }
}
