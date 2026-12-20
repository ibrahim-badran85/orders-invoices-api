<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\CurrencyMismatch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\NumberGenerator;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Turns a validated payload into a draft order with its line items.
 *
 * Prices and descriptions are copied from the product at the moment of the
 * order, and every total is recomputed here rather than trusted from the client.
 */
final class CreateOrder
{
    public function __construct(private readonly NumberGenerator $numbers) {}

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function handle(
        Customer $customer,
        array $items,
        int $taxRateBasisPoints = 0,
        ?string $notes = null,
    ): Order {
        return DB::transaction(function () use ($customer, $items, $taxRateBasisPoints, $notes) {
            $products = Product::query()
                ->whereKey(array_column($items, 'product_id'))
                ->get()
                ->keyBy('id');

            $currency = $products->first()->currency;
            $subtotal = Money::zero($currency);
            $lines = [];

            foreach (array_values($items) as $position => $item) {
                $product = $products[$item['product_id']];

                if ($product->currency !== $currency) {
                    throw CurrencyMismatch::acrossItems($currency, $product->currency);
                }

                $quantity = (int) $item['quantity'];
                $lineTotal = $product->unitPrice()->multiply($quantity);
                $subtotal = $subtotal->add($lineTotal);

                $lines[] = [
                    'product_id' => $product->id,
                    'position' => $position + 1,
                    'description' => $product->name,
                    'quantity' => $quantity,
                    'unit_price_cents' => $product->unit_price_cents,
                    'currency' => $currency,
                    'line_total_cents' => $lineTotal->amount,
                ];
            }

            $tax = $subtotal->percentage($taxRateBasisPoints);

            $order = Order::create([
                'number' => $this->numbers->next('order', 'ORD'),
                'customer_id' => $customer->id,
                'status' => OrderStatus::Draft,
                'currency' => $currency,
                'subtotal_cents' => $subtotal->amount,
                'tax_cents' => $tax->amount,
                'total_cents' => $subtotal->add($tax)->amount,
                'tax_rate_basis_points' => $taxRateBasisPoints,
                'notes' => $notes,
            ]);

            $order->items()->createMany($lines);

            return $order->load('items');
        });
    }
}
