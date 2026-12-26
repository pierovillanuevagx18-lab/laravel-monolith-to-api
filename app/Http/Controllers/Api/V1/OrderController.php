<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateOrder;
use App\Exceptions\OrderRejected;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;

class OrderController
{
    public function store(StoreOrderRequest $request, CreateOrder $createOrder): JsonResponse
    {
        try {
            $order = $createOrder->handle(
                $request->validated('email'),
                $request->validated('items'),
                $request->validated('coupon'),
            );
        } catch (OrderRejected $rejection) {
            return response()->json(['message' => $rejection->getMessage()], 422);
        }

        return OrderResource::make($order)
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('v1.orders.show', $order));
    }

    public function show(Order $order): OrderResource
    {
        return OrderResource::make($order->load('items'));
    }
}
