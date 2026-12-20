<?php

namespace App\Actions\Invoices;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Voids an issued invoice and cancels the order it was raised for.
 *
 * One order carries at most one invoice (enforced by a unique index), so
 * withdrawing the sale cancels the order instead of leaving it open for a
 * second invoice. Re-invoicing would need multiple invoices per order; it is
 * the first thing listed under "what I would do next" in the README.
 */
final class VoidInvoice
{
    public function handle(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            $invoice = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if (! $invoice->status->canTransitionTo(InvoiceStatus::Void)) {
                throw InvalidStatusTransition::forInvoice($invoice->number, $invoice->status, InvoiceStatus::Void);
            }

            $order = Order::query()->whereKey($invoice->order_id)->lockForUpdate()->firstOrFail();

            if (! $order->status->canTransitionTo(OrderStatus::Cancelled)) {
                throw InvalidStatusTransition::forOrder($order->number, $order->status, OrderStatus::Cancelled);
            }

            $invoice->update([
                'status' => InvoiceStatus::Void,
                'voided_at' => now(),
            ]);

            $order->update(['status' => OrderStatus::Cancelled]);

            return $invoice;
        });
    }
}
