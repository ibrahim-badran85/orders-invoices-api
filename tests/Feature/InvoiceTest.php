<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function pendingOrder(int $quantity = 2): Order
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['unit_price_cents' => 250_000]);

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
            'tax_rate_basis_points' => 1100,
        ])->assertCreated();

        $order = Order::findOrFail($response->json('data.id'));
        $this->postJson("/api/orders/{$order->id}/place")->assertOk();

        return $order->fresh();
    }

    public function test_an_invoice_is_issued_from_a_pending_order_with_snapshot_totals(): void
    {
        $order = $this->pendingOrder();

        $response = $this->postJson("/api/orders/{$order->id}/invoice");

        $response->assertCreated()
            ->assertJsonPath('data.status', 'issued')
            ->assertJsonPath('data.order_id', $order->id)
            ->assertJsonPath('data.subtotal', '5000.00')
            ->assertJsonPath('data.tax', '550.00')
            ->assertJsonPath('data.total', '5550.00');

        $this->assertMatchesRegularExpression('/^INV-\d{4}-\d{4}$/', $response->json('data.number'));

        $invoice = Invoice::findOrFail($response->json('data.id'));
        $this->assertSame(30.0, $invoice->issued_at->diffInDays($invoice->due_at));
    }

    public function test_a_draft_order_cannot_be_invoiced(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Draft]);

        $this->postJson("/api/orders/{$order->id}/invoice")
            ->assertStatus(409)
            ->assertJsonPath('error', 'invalid_status_transition');

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_an_order_cannot_be_invoiced_twice(): void
    {
        $order = $this->pendingOrder();

        $this->postJson("/api/orders/{$order->id}/invoice")->assertCreated();

        $this->postJson("/api/orders/{$order->id}/invoice")
            ->assertStatus(409)
            ->assertJsonPath('error', 'order_already_invoiced');

        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_paying_an_invoice_settles_the_order(): void
    {
        $order = $this->pendingOrder();
        $invoiceId = $this->postJson("/api/orders/{$order->id}/invoice")->json('data.id');

        $this->postJson("/api/invoices/{$invoiceId}/pay")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $this->assertNotNull(Invoice::find($invoiceId)->paid_at);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_a_paid_invoice_cannot_be_paid_twice(): void
    {
        $order = $this->pendingOrder();
        $invoiceId = $this->postJson("/api/orders/{$order->id}/invoice")->json('data.id');

        $this->postJson("/api/invoices/{$invoiceId}/pay")->assertOk();

        $this->postJson("/api/invoices/{$invoiceId}/pay")
            ->assertStatus(409)
            ->assertJsonPath('error', 'invalid_status_transition');
    }

    public function test_voiding_an_invoice_cancels_the_order(): void
    {
        $order = $this->pendingOrder();
        $invoiceId = $this->postJson("/api/orders/{$order->id}/invoice")->json('data.id');

        $this->postJson("/api/invoices/{$invoiceId}/void")
            ->assertOk()
            ->assertJsonPath('data.status', 'void');

        $invoice = Invoice::findOrFail($invoiceId);
        $this->assertNotNull($invoice->voided_at);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_an_order_with_an_open_invoice_cannot_be_cancelled_directly(): void
    {
        $order = $this->pendingOrder();
        $this->postJson("/api/orders/{$order->id}/invoice")->assertCreated();

        $this->postJson("/api/orders/{$order->id}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('error', 'order_has_open_invoice');
    }

    public function test_an_invoice_can_be_fetched_with_its_order(): void
    {
        $order = $this->pendingOrder();
        $invoiceId = $this->postJson("/api/orders/{$order->id}/invoice")->json('data.id');

        $this->getJson("/api/invoices/{$invoiceId}")
            ->assertOk()
            ->assertJsonPath('data.status', InvoiceStatus::Issued->value)
            ->assertJsonPath('data.order.id', $order->id)
            ->assertJsonPath('data.order.items.0.quantity', 2);
    }
}
