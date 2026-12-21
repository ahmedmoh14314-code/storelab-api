<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Services\Orders\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckoutController extends Controller
{
    public function store(
        CheckoutRequest $request,
        CheckoutService $checkoutService
    ): JsonResponse {
        $data = $request->validated();

        try {
            $response = $checkoutService->checkout(
                $request->user(),
                $data,
                function (array $result): JsonResponse {
                    if (isset($result['error'])) {
                        return response()->json([
                            'message' => $result['error'],
                        ], 422);
                    }

                    return response()->json([
                        'message' => 'Order placed successfully.',
                        'data' => $result['order'],
                    ], 201);
                }
            );

            if ($response->getStatusCode() === 201) {
                Log::info('Checkout completed successfully.', [
                    'status' => 201,
                ]);
            } else {
                Log::warning('Checkout was rejected.', [
                    'status' => $response->getStatusCode(),
                ]);
            }

            return $response;

        } catch (Throwable $e) {
            Log::error('Checkout failed unexpectedly.', [
                'exception_type' => get_class($e),
            ]);

            throw $e;
        }
    }
}
