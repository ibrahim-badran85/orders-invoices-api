<?php

namespace App\Jobs;

use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Publishes an `invoice.issued` event to the delivery worker
 * (github.com/ibrahim-badran85/invoice-delivery-service).
 *
 * The two services are deliberately decoupled: this job owns the retry, the
 * worker owns the email. If the worker is down the invoice still exists, the
 * event is retried, and the event id makes a duplicate delivery a no-op on the
 * other side. With no DELIVERY_WEBHOOK_URL set, the job does nothing, so the
 * API runs on its own.
 */
final class SendInvoiceIssued implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 30];

    public function __construct(public readonly Invoice $invoice) {}

    public function handle(): void
    {
        $url = config('services.delivery.url');

        if (! is_string($url) || $url === '') {
            return;
        }

        $invoice = $this->invoice->loadMissing(['customer', 'order.items']);

        $response = Http::timeout((int) config('services.delivery.timeout', 5))
            ->acceptJson()
            ->asJson()
            ->post($url, [
                'eventId' => 'evt-'.$invoice->number,
                'type' => 'invoice.issued',
                'occurredAt' => $invoice->issued_at?->toIso8601String(),
                'invoice' => [
                    'number' => $invoice->number,
                    'orderNumber' => $invoice->order->number,
                    'currency' => $invoice->currency,
                    'subtotalCents' => $invoice->subtotal_cents,
                    'taxCents' => $invoice->tax_cents,
                    'totalCents' => $invoice->total_cents,
                    'issuedAt' => $invoice->issued_at?->toIso8601String(),
                    'dueAt' => $invoice->due_at?->toIso8601String(),
                    'customer' => [
                        'name' => $invoice->customer->name,
                        'email' => $invoice->customer->email,
                        'company' => $invoice->customer->company,
                    ],
                    'items' => $invoice->order->items->map(fn ($item) => [
                        'description' => $item->description,
                        'quantity' => $item->quantity,
                        'unitPriceCents' => $item->unit_price_cents,
                        'lineTotalCents' => $item->line_total_cents,
                    ])->all(),
                ],
            ]);

        if ($response->failed()) {
            Log::warning('Delivery worker rejected the invoice event.', [
                'invoice' => $invoice->number,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            // On a real queue the throw hands the event to the retry policy above.
            // Under the sync driver the job runs inside the HTTP request that issued
            // the invoice, so a delivery outage must not turn into a failed invoice:
            // the invoice is the system of record, the email is downstream of it.
            if ($this->job?->getConnectionName() === 'sync') {
                return;
            }

            $response->throw();
        }
    }
}
