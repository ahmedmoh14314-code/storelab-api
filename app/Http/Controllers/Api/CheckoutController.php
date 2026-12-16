<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Services\Orders\CheckoutService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, CheckoutService $checkoutService): JsonResponse
    {
        $data = $request->validated();

        return $checkoutService->checkout($request->user(), $data, function (array $result): JsonResponse {
            if (isset($result['error'])) {
                return response()->json([
                    'message' => $result['error'],
                ], 422);
            }

            return response()->json([
                'message' => 'Order placed successfully.',
                'data' => $result['order'],
            ], 201);
        });
    }
}
