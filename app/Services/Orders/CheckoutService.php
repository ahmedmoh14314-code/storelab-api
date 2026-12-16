<?php

namespace App\Services\Orders;

use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function checkout(User $authenticatedUser, array $data, Closure $respond): mixed
    {
        return DB::transaction(function () use ($authenticatedUser, $data, $respond): mixed {

            $user = User::whereKey($authenticatedUser->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->with('items')->first();

            if (! $cart || $cart->items->isEmpty()) {
                return $respond([
                    'error' => 'Your cart is empty.',
                ]);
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
                    return $respond([
                        'error' => 'A product is no longer available.',
                    ]);
                }

                if ($item->quantity < 1 ||
                    $item->quantity > $product->stock_quantity) {
                    return $respond([
                        'error' => 'Insufficient stock for '.$product->name,
                    ]);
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
                    return $respond([
                        'error' => 'Order total exceeds the allowed limit.',
                    ]);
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

            return $respond([
                'order' => $order->load('items.product'),
            ]);

        }, 3);
    }
}
