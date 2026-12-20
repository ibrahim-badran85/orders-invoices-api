<?php

namespace App\Http\Controllers\Api;

use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListOrdersRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(ListOrdersRequest $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->with('customer')
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->validated('customer_id'), fn ($query, $customerId) => $query->where('customer_id', $customerId))
            ->orderByDesc('id')
            ->paginate($request->perPage());

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request, CreateOrder $createOrder): JsonResponse
    {
        $order = $createOrder->handle(
            customer: Customer::query()->findOrFail($request->validated('customer_id')),
            items: $request->validated('items'),
            taxRateBasisPoints: (int) ($request->validated('tax_rate_basis_points') ?? 0),
            notes: $request->validated('notes'),
        );

        return OrderResource::make($order->load('customer'))
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function show(Order $order): OrderResource
    {
        return OrderResource::make(
            $order->load('customer', 'items.product', 'invoice')
        );
    }

    public function place(Order $order, PlaceOrder $placeOrder): OrderResource
    {
        return OrderResource::make($placeOrder->handle($order)->load('customer', 'invoice'));
    }

    public function cancel(Order $order, CancelOrder $cancelOrder): OrderResource
    {
        return OrderResource::make($cancelOrder->handle($order)->load('customer', 'invoice'));
    }
}
