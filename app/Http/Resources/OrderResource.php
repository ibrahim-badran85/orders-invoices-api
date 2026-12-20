<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status->value,
            'customer_id' => $this->customer_id,
            'currency' => $this->currency,
            'subtotal' => $this->subtotal()->toDecimalString(),
            'tax' => $this->tax()->toDecimalString(),
            'total' => $this->total()->toDecimalString(),
            'tax_rate_basis_points' => $this->tax_rate_basis_points,
            'notes' => $this->notes,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'invoice' => new InvoiceResource($this->whenLoaded('invoice')),
        ];
    }
}
