<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'subtotal_cents' => $this->subtotal_cents,
            'discount_cents' => $this->discount_cents,
            'total_cents' => $this->total_cents,
            'items' => $this->items->map(fn (OrderItem $item): array => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'price_cents' => $item->price_cents,
            ])->all(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
