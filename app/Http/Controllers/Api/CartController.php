<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $cart = $request->user()
            ->cart()
            ->with('items.product')
            ->first();

        return response()->json([
            'data' => [
                'items' => $cart?->items ?? [],
            ],
        ]);
    }

    public function addItem(
        AddCartItemRequest $request,
        CartService $cartService
    ): JsonResponse {
        $data = $request->validated();

        return $cartService->addItem(
            $request->user(),
            $data,
            function (array $result): JsonResponse {
                if (isset($result['error'])) {
                    return response()->json([
                        'message' => $result['error'],
                    ], 422);
                }

                return response()->json([
                    'message' => 'Product added to cart successfully.',
                    'data' => $result['item'],
                ], $result['created'] ? 201 : 200);
            }
        );
    }

    public function updateItem(
        Request $request,
        int $item,
        CartService $cartService
    ): JsonResponse {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        return $cartService->updateItem(
            $request->user(),
            $item,
            $data,
            function (array $result): JsonResponse {
                if (isset($result['error'])) {
                    return response()->json([
                        'message' => $result['error'],
                    ], 422);
                }

                return response()->json([
                    'message' => 'Cart item updated successfully.',
                    'data' => $result['item'],
                ]);
            }
        );
    }

    public function removeItem(
        Request $request,
        int $item,
        CartService $cartService
    ): JsonResponse {
        return $cartService->removeItem(
            $request->user(),
            $item,
            function (): JsonResponse {
                return response()->json([
                    'message' => 'Item removed from cart successfully.',
                ]);
            }
        );
    }
}
