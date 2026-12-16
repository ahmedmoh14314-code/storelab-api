<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with('items.product')
            ->latest()
            ->get();

        return response()->json([
            'data' => $orders,
        ]);
    }

    public function show(Request $request, int $order): JsonResponse
    {
        $order = $request->user()
            ->orders()
            ->with('items.product')
            ->findOrFail($order);

        return response()->json([
            'data' => $order,
        ]);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => [
                'required',
                Rule::in(['processing', 'shipped', 'delivered']),
            ],
        ]);

        $result = app(OrderService::class)->updateStatus(
            $order,
            $data['status']
        );

        if ($result === 'invalid_transition') {
            return response()->json([
                'message' => 'Invalid order status transition.',
            ], 422);
        }

        if ($result === 'conflict') {
            return response()->json([
                'message' => 'Order status has changed. Please refresh and retry.',
            ], 409);
        }

        return response()->json([
            'message' => 'Order status updated successfully.',
            'data' => $order,
        ]);
    }

    public function adminIndex(): JsonResponse
    {
        $orders = Order::query()
            ->with(['user:id,name,email', 'items.product'])
            ->latest()
            ->paginate(15);

        return response()->json($orders);
    }
}
