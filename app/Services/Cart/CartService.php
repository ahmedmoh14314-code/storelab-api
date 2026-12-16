<?php

namespace App\Services\Cart;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function addItem(
        User $authenticatedUser,
        array $data,
        Closure $respond
    ): mixed {
        return DB::transaction(function () use ($authenticatedUser, $data, $respond): mixed {
            $user = User::whereKey($authenticatedUser->id)
                ->lockForUpdate()
                ->firstOrFail();

            $product = Product::findOrFail($data['product_id']);

            if (! $product->is_active) {
                return $respond([
                    'error' => 'This product is not available.',
                ]);
            }

            $cart = $user->cart()->firstOrCreate([]);

            $cartItem = $cart->items()
                ->where('product_id', $product->id)
                ->first();

            $newQuantity = ($cartItem?->quantity ?? 0) + $data['quantity'];

            if ($newQuantity > $product->stock_quantity) {
                return $respond([
                    'error' => 'Not enough stock available.',
                ]);
            }

            if ($cartItem) {
                $cartItem->quantity = $newQuantity;
                $cartItem->save();
            } else {
                $cartItem = new CartItem;
                $cartItem->product_id = $product->id;
                $cartItem->quantity = $newQuantity;

                $cart->items()->save($cartItem);
            }

            return $respond([
                'item' => $cartItem->load('product'),
                'created' => $cartItem->wasRecentlyCreated,
            ]);
        });
    }

    public function updateItem(
        User $authenticatedUser,
        int $item,
        array $data,
        Closure $respond
    ): mixed {
        return DB::transaction(function () use ($authenticatedUser, $item, $data, $respond): mixed {
            $user = User::whereKey($authenticatedUser->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->firstOrFail();

            $cartItem = $cart->items()
                ->with('product')
                ->findOrFail($item);

            if (! $cartItem->product->is_active) {
                return $respond([
                    'error' => 'This product is not available.',
                ]);
            }

            if ($data['quantity'] > $cartItem->product->stock_quantity) {
                return $respond([
                    'error' => 'Not enough stock available.',
                ]);
            }

            $cartItem->quantity = $data['quantity'];
            $cartItem->save();

            return $respond([
                'item' => $cartItem->load('product'),
            ]);
        });
    }

    public function removeItem(
        User $authenticatedUser,
        int $item,
        Closure $respond
    ): mixed {
        return DB::transaction(function () use ($authenticatedUser, $item, $respond): mixed {
            $user = User::whereKey($authenticatedUser->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cart = $user->cart()->firstOrFail();

            $cartItem = $cart->items()->findOrFail($item);

            $cartItem->delete();

            return $respond();
        });
    }
}
