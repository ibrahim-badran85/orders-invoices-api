<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Submits a draft order, making it ready to be invoiced.
 */
final class PlaceOrder
{
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if (! $order->status->canTransitionTo(OrderStatus::Pending)) {
                throw InvalidStatusTransition::forOrder($order->number, $order->status, OrderStatus::Pending);
            }

            $order->update([
                'status' => OrderStatus::Pending,
                'placed_at' => now(),
            ]);

            return $order->load('items');
        });
    }
}
