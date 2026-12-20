<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_order_is_created_with_server_side_totals(): void
    {
        $customer = Customer::factory()->create();
        $integration = Product::factory()->create(['unit_price_cents' => 250_000]);
        $migration = Product::factory()->create(['unit_price_cents' => 90_000]);

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $integration->id, 'quantity' => 2],
                ['product_id' => $migration->id, 'quantity' => 1],
            ],
            'tax_rate_basis_points' => 1100,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonPath('data.subtotal', '5900.00')
            ->assertJsonPath('data.tax', '649.00')
            ->assertJsonPath('data.total', '6549.00')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.line_total', '5000.00')
            ->assertJsonPath('data.items.1.line_total', '900.00');

        $this->assertMatchesRegularExpression('/^ORD-\d{4}-\d{4}$/', $response->json('data.number'));
    }

    public function test_an_order_rejects_an_inactive_product(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->inactive()->create();

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.product_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_an_order_rejects_the_same_product_on_two_lines(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors('items.1.product_id');
    }

    public function test_an_order_needs_at_least_one_item(): void
    {
        $customer = Customer::factory()->create();

        $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [],
        ])->assertStatus(422)->assertJsonValidationErrors('items');
    }

    public function test_a_draft_order_can_be_placed_once(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Draft]);

        $this->postJson("/api/orders/{$order->id}/place")
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        $this->assertNotNull($order->fresh()->placed_at);

        $this->postJson("/api/orders/{$order->id}/place")
            ->assertStatus(409)
            ->assertJsonPath('error', 'invalid_status_transition');
    }

    public function test_a_draft_order_can_be_cancelled(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Draft]);

        $this->postJson("/api/orders/{$order->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_orders_can_be_filtered_by_status_and_customer(): void
    {
        $customer = Customer::factory()->create();
        Order::factory()->count(2)->create(['customer_id' => $customer->id, 'status' => OrderStatus::Pending]);
        Order::factory()->create(['status' => OrderStatus::Draft]);

        $this->getJson("/api/orders?status=pending&customer_id={$customer->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'pending');
    }

    public function test_an_order_can_be_fetched_with_its_items_and_customer(): void
    {
        $order = Order::factory()->create();
        $product = Product::factory()->create();
        $order->items()->create([
            'product_id' => $product->id,
            'position' => 1,
            'description' => $product->name,
            'quantity' => 2,
            'unit_price_cents' => 50_000,
            'currency' => 'USD',
            'line_total_cents' => 100_000,
        ]);

        $this->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.items.0.line_total', '1000.00')
            ->assertJsonPath('data.customer.id', $order->customer_id);
    }

    public function test_a_missing_order_returns_a_json_404(): void
    {
        $this->getJson('/api/orders/999999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
