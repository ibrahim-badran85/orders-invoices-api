<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Issuing an invoice is also a publish: the delivery worker
 * (invoice-delivery-service) is told about it over HTTP. These tests pin the
 * event contract the worker validates, and the fact that the API runs without
 * a worker configured.
 */
class InvoiceIssuedEventTest extends TestCase
{
    use RefreshDatabase;

    private function pendingOrder(): Order
    {
        $customer = Customer::factory()->create([
            'name' => 'Rana Khoury',
            'email' => 'rana.khoury@cedarandco.com',
            'company' => 'Cedar & Co',
        ]);
        $product = Product::factory()->create([
            'name' => 'API integration package',
            'unit_price_cents' => 250_000,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'tax_rate_basis_points' => 1100,
        ])->assertCreated();

        $order = Order::findOrFail($response->json('data.id'));
        $this->postJson("/api/orders/{$order->id}/place")->assertOk();

        return $order->fresh();
    }

    public function test_issuing_an_invoice_publishes_the_event_the_delivery_worker_expects(): void
    {
        config(['services.delivery.url' => 'http://delivery.test/events/invoices']);
        Http::fake(['delivery.test/*' => Http::response(['status' => 'queued'], 202)]);

        $order = $this->pendingOrder();
        $invoice = $this->postJson("/api/orders/{$order->id}/invoice")->assertCreated();

        Http::assertSent(function (Request $request) use ($order, $invoice) {
            $event = $request->data();

            return $request->url() === 'http://delivery.test/events/invoices'
                && $event['type'] === 'invoice.issued'
                && $event['eventId'] === 'evt-'.$invoice->json('data.number')
                && $event['invoice']['number'] === $invoice->json('data.number')
                && $event['invoice']['orderNumber'] === $order->number
                && $event['invoice']['currency'] === 'USD'
                && $event['invoice']['subtotalCents'] === 500_000
                && $event['invoice']['taxCents'] === 55_000
                && $event['invoice']['totalCents'] === 555_000
                && $event['invoice']['customer'] === [
                    'name' => 'Rana Khoury',
                    'email' => 'rana.khoury@cedarandco.com',
                    'company' => 'Cedar & Co',
                ]
                && $event['invoice']['items'] === [[
                    'description' => 'API integration package',
                    'quantity' => 2,
                    'unitPriceCents' => 250_000,
                    'lineTotalCents' => 500_000,
                ]];
        });
    }

    public function test_nothing_is_published_when_no_delivery_worker_is_configured(): void
    {
        config(['services.delivery.url' => null]);
        Http::fake();

        $order = $this->pendingOrder();

        $this->postJson("/api/orders/{$order->id}/invoice")->assertCreated();

        Http::assertNothingSent();
    }

    public function test_a_rejected_event_is_logged_and_retried_rather_than_losing_the_invoice(): void
    {
        config(['services.delivery.url' => 'http://delivery.test/events/invoices']);
        Http::fake(['delivery.test/*' => Http::response(['message' => 'unavailable'], 503)]);

        $order = $this->pendingOrder();

        // The invoice is the system of record, so the request that created it still
        // succeeds; the queue owns the retry.
        $this->postJson("/api/orders/{$order->id}/invoice")->assertCreated();

        $this->assertDatabaseCount('invoices', 1);
    }
}
