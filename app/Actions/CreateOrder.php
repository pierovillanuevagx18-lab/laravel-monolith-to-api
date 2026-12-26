<?php

namespace App\Actions;

use App\Exceptions\OrderRejected;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/** The rules for creating an order. It knows nothing about HTTP. */
class CreateOrder
{
    /**
     * @param  list<array{product_id: int, quantity: int}>  $items
     *
     * @throws OrderRejected
     */
    public function handle(string $email, array $items, ?string $couponCode = null): Order
    {
        // Everything or nothing. The retries cover deadlocks between two orders.
        return DB::transaction(function () use ($email, $items, $couponCode): Order {
            $quantities = [];
            foreach ($items as $item) {
                $quantities[$item['product_id']] = ($quantities[$item['product_id']] ?? 0) + $item['quantity'];
            }

            // Lock the rows, always in the same order, so nobody sells this stock meanwhile.
            $products = Product::query()
                ->whereKey(array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $lines = [];
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId) ?? throw OrderRejected::unknownProduct();
                if ($product->stock < $quantity) {
                    throw OrderRejected::noStock($product->name);
                }
                $product->decrement('stock', $quantity);
                $subtotal += $product->price_cents * $quantity;
                $lines[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'price_cents' => $product->price_cents,
                ];
            }

            $discount = $this->discount($subtotal, $couponCode);
            $order = Order::query()->create([
                'email' => $email,
                'subtotal_cents' => $subtotal,
                'discount_cents' => $discount,
                'total_cents' => $subtotal - $discount,
            ]);
            $order->items()->createMany($lines);

            return $order->load('items');
        }, attempts: 3);
    }

    private function discount(int $subtotal, ?string $code): int
    {
        if ($code === null || $code === '') {
            return 0;
        }
        $coupon = Coupon::query()->where('code', $code)->where('active', true)->first()
            ?? throw OrderRejected::invalidCoupon();

        return intdiv($subtotal * $coupon->percent + 50, 100);
    }
}
