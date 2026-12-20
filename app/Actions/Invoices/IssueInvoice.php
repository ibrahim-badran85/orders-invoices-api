<?php

namespace App\Actions\Invoices;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\OrderAlreadyInvoiced;
use App\Jobs\SendInvoiceIssued;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\NumberGenerator;
use Illuminate\Support\Facades\DB;

/**
 * Raises an invoice for a pending order and copies the order totals onto it.
 *
 * The invoice is a snapshot: later edits to the order (or to a product price)
 * must not silently change a document that has already been sent out.
 */
final class IssueInvoice
{
    public const PAYMENT_TERM_DAYS = 30;

    public function __construct(private readonly NumberGenerator $numbers) {}

    public function handle(Order $order): Invoice
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($order->status !== OrderStatus::Pending) {
                throw InvalidStatusTransition::invoiceRequiresPendingOrder($order->number, $order->status);
            }

            if ($order->invoice()->exists()) {
                throw OrderAlreadyInvoiced::forOrder($order->number);
            }

            $issuedAt = now();

            $invoice = Invoice::create([
                'number' => $this->numbers->next('invoice', 'INV'),
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'status' => InvoiceStatus::Issued,
                'currency' => $order->currency,
                'subtotal_cents' => $order->subtotal_cents,
                'tax_cents' => $order->tax_cents,
                'total_cents' => $order->total_cents,
                'issued_at' => $issuedAt,
                'due_at' => $issuedAt->copy()->addDays(self::PAYMENT_TERM_DAYS),
            ]);

            // Handed to the delivery worker only after the invoice row is committed,
            // so the worker can never see an event for an invoice that does not exist.
            SendInvoiceIssued::dispatch($invoice)->afterCommit();

            return $invoice;
        });
    }
}
