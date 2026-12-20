<?php

namespace App\Actions\Orders;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\OrderHasOpenInvoice;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a draft or pending order. An order that already carries an issued
 * invoice has to have that invoice voided first, so money and stock never
 * disagree.
 */
final class CancelOrder
{
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $order->status->canTransitionTo(OrderStatus::Cancelled)) {
                throw InvalidStatusTransition::forOrder($order->number, $order->status, OrderStatus::Cancelled);
            }

            $invoice = $order->invoice()->first();

            if ($invoice !== null && $invoice->status !== InvoiceStatus::Void) {
                throw OrderHasOpenInvoice::forOrder($order->number, $invoice->number);
            }

            $order->update(['status' => OrderStatus::Cancelled]);

            return $order->load('items', 'invoice');
        });
    }
}
