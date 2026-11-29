<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request): JsonResponse
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data): JsonResponse {

            $user = User::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->with('items')->first();

            if (! $cart || $cart->items->isEmpty()) {
                return response()->json([
                    'message' => 'Your cart is empty.',
                ], 422);
            }

            $products = Product::query()
                ->whereIn('id', $cart->items->pluck('product_id')->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $totalCents = 0;

            foreach ($cart->items as $item) {
                $product = $products->get($item->product_id);

                if (! $product || ! $product->is_active) {
                    return response()->json([
                        'message' => 'A product is no longer available.',
                    ], 422);
                }

                if ($item->quantity < 1 ||
                    $item->quantity > $product->stock_quantity) {
                    return response()->json([
                        'message' => 'Insufficient stock for '.$product->name,
                    ], 422);
                }

                [$whole, $fraction] = array_pad(
                    explode('.', (string) $product->price, 2),
                    2,
                    '00'
                );

                $unitCents = ((int) $whole * 100)
                    + (int) str_pad($fraction, 2, '0');

                if ($unitCents > intdiv(
                    9_999_999_999 - $totalCents,
                    $item->quantity
                )) {
                    return response()->json([
                        'message' => 'Order total exceeds the allowed limit.',
                    ], 422);
                }

                $totalCents += $unitCents * $item->quantity;

                $lines[] = [
                    'product' => $product,
                    'quantity' => $item->quantity,
                ];
            }

            // Create the order
            $order = $user->orders()->create([
                'total_amount' => sprintf(
                    '%d.%02d',
                    intdiv($totalCents, 100),
                    $totalCents % 100
                ),
                'shipping_name' => $data['shipping_name'],
                'shipping_phone' => $data['shipping_phone'],
                'shipping_address' => $data['shipping_address'],
            ]);

            foreach ($lines as $line) {
                $product = $line['product'];
                $quantity = $line['quantity'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                ]);

                $product->decrement('stock_quantity', $quantity);
            }

            // Clear the cart
            $cart->items()->delete();

            return response()->json([
                'message' => 'Order placed successfully.',
                'data' => $order->load('items.product'),
            ], 201);

        }, 3);
    }
}
