<?php

namespace App\Services\Orders;

use App\Models\Order;

class OrderService
{
    public function canTransition(
        string $currentStatus,
        string $newStatus
    ): bool {
        $allowedTransitions = [
            'pending' => 'processing',
            'processing' => 'shipped',
            'shipped' => 'delivered',
        ];

        return ($allowedTransitions[$currentStatus] ?? null) === $newStatus;
    }

    public function updateStatus(Order $order, string $newStatus): string
    {
        $currentStatus = $order->status;

        if (! $this->canTransition($currentStatus, $newStatus)) {
            return 'invalid_transition';
        }

        $updated = Order::query()
            ->whereKey($order->id)
            ->where('status', $currentStatus)
            ->update([
                'status' => $newStatus,
            ]);

        if ($updated !== 1) {
            return 'conflict';
        }

        $order->refresh();

        return 'updated';
    }
}
