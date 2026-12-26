<?php

namespace App\Http\Controllers\Legacy;

use App\Actions\CreateOrder;
use App\Exceptions\OrderRejected;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The starting point of the migration. `saveOld` keeps its problems on purpose:
 * validation, prices, stock and SQL are mixed, every answer is a 200, and nothing is in
 * a transaction. Delete it once the switch has been on long enough.
 */
class OrderController
{
    public function save(Request $request, CreateOrder $createOrder): JsonResponse
    {
        return config('orders.use_new_code')
            ? $this->saveNew($request, $createOrder)
            : $this->saveOld($request);
    }

    /** An adapter: old questions and old answers, new code in between. */
    private function saveNew(Request $request, CreateOrder $createOrder): JsonResponse
    {
        if (! $request->input('email')) {
            return response()->json(['ok' => 0, 'error' => 'Email is required']);
        }
        if (! is_array($request->input('items')) || $request->input('items') === []) {
            return response()->json(['ok' => 0, 'error' => 'Cart is empty']);
        }

        $items = [];
        foreach ($request->input('items') as $item) {
            if ((int) ($item['qty'] ?? 0) < 1) {
                return response()->json(['ok' => 0, 'error' => 'Invalid quantity']);
            }
            $items[] = ['product_id' => (int) ($item['id'] ?? 0), 'quantity' => (int) $item['qty']];
        }

        try {
            $order = $createOrder->handle($request->input('email'), $items, $request->input('coupon'));
        } catch (OrderRejected $rejection) {
            return response()->json(['ok' => 0, 'error' => $rejection->getMessage()]);
        }

        return response()->json([
            'ok' => 1,
            'id' => $order->id,
            'total' => number_format($order->total_cents / 100, 2, '.', ''),
        ]);
    }

    private function saveOld(Request $request): JsonResponse
    {
        if (! $request->input('email')) {
            return response()->json(['ok' => 0, 'error' => 'Email is required']);
        }
        if (! is_array($request->input('items')) || count($request->input('items')) == 0) {
            return response()->json(['ok' => 0, 'error' => 'Cart is empty']);
        }

        $subtotal = 0;
        $lines = [];
        foreach ($request->input('items') as $item) {
            if ((int) ($item['qty'] ?? 0) < 1) {
                return response()->json(['ok' => 0, 'error' => 'Invalid quantity']);
            }
            $product = DB::table('products')->where('id', (int) ($item['id'] ?? 0))->first();
            if (! $product) {
                return response()->json(['ok' => 0, 'error' => 'Product not found']);
            }
            if ($product->stock < (int) $item['qty']) {
                return response()->json(['ok' => 0, 'error' => 'Not enough stock for '.$product->name]);
            }
            DB::table('products')->where('id', $product->id)
                ->update(['stock' => $product->stock - (int) $item['qty']]);
            $subtotal += $product->price_cents * (int) $item['qty'];
            $lines[] = [
                'product_id' => $product->id,
                'quantity' => (int) $item['qty'],
                'price_cents' => $product->price_cents,
            ];
        }

        $discount = 0;
        if ($request->input('coupon')) {
            $coupon = DB::table('coupons')->where('code', $request->input('coupon'))->first();
            if (! $coupon || ! $coupon->active) {
                return response()->json(['ok' => 0, 'error' => 'Invalid coupon']);
            }
            $discount = (int) round($subtotal * $coupon->percent / 100);
        }

        $orderId = DB::table('orders')->insertGetId([
            'email' => $request->input('email'),
            'subtotal_cents' => $subtotal,
            'discount_cents' => $discount,
            'total_cents' => $subtotal - $discount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach ($lines as $line) {
            DB::table('order_items')->insert($line + ['order_id' => $orderId]);
        }

        return response()->json([
            'ok' => 1,
            'id' => $orderId,
            'total' => number_format(($subtotal - $discount) / 100, 2, '.', ''),
        ]);
    }
}
