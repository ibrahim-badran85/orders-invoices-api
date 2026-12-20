<?php

namespace App\Actions\Invoices;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Marks an issued invoice as paid and settles the order behind it.
 */
final class RecordInvoicePayment
{
    public function handle(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            $invoice = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if (! $invoice->status->canTransitionTo(InvoiceStatus::Paid)) {
                throw InvalidStatusTransition::forInvoice($invoice->number, $invoice->status, InvoiceStatus::Paid);
            }

            $order = Order::query()->whereKey($invoice->order_id)->lockForUpdate()->firstOrFail();

            if (! $order->status->canTransitionTo(OrderStatus::Paid)) {
                throw InvalidStatusTransition::forOrder($order->number, $order->status, OrderStatus::Paid);
            }

            $invoice->update([
                'status' => InvoiceStatus::Paid,
                'paid_at' => now(),
            ]);

            $order->update(['status' => OrderStatus::Paid]);

            return $invoice;
        });
    }
}
