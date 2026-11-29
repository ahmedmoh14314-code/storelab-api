<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\OrderController;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderFor(User $user): Order
    {
        return $user->orders()->create([
            'total_amount' => '900.00',
            'shipping_name' => 'Mohamed',
            'shipping_phone' => '0500000000',
            'shipping_address' => 'Istanbul, Turkey',
        ]);
    }

    public function test_customer_cannot_see_another_customers_order(): void
    {
        $ahmed = User::factory()->create();
        $mohamed = User::factory()->create();

        $order = $this->createOrderFor($ahmed);

        Sanctum::actingAs($ahmed);

        $this->getJson("/api/orders/{$order->id}")
            ->assertOk();

        Sanctum::actingAs($mohamed);

        $this->getJson("/api/orders/{$order->id}")
            ->assertNotFound();

        $this->getJson('/api/orders')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_customer_cannot_access_admin_orders(): void
    {
        $customer = User::factory()->create();

        Sanctum::actingAs($customer);

        $this->getJson('/api/admin/orders')
            ->assertForbidden();
    }

    public function test_admin_can_list_orders(): void
    {
        $customer = User::factory()->create();

        $order = $this->createOrderFor($customer);

        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $order->id);
    }

    public function test_order_status_follows_allowed_transitions(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrderFor($customer);

        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        Sanctum::actingAs($admin);

        $url = "/api/admin/orders/{$order->id}/status";

        // Cannot skip processing
        $this->patchJson($url, [
            'status' => 'shipped',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending',
        ]);

        // pending -> processing
        $this->patchJson($url, [
            'status' => 'processing',
        ])->assertOk();

        // processing -> shipped
        $this->patchJson($url, [
            'status' => 'shipped',
        ])->assertOk();

        // shipped -> delivered
        $this->patchJson($url, [
            'status' => 'delivered',
        ])->assertOk();

        // Cannot move backwards
        $this->patchJson($url, [
            'status' => 'processing',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'delivered',
        ]);
    }

    public function test_stale_order_status_update_returns_conflict(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrderFor($customer);

        // A previously loaded copy of the order
        $staleOrder = Order::findOrFail($order->id);

        // Another operation changes the current status
        $order->status = 'processing';
        $order->save();

        $request = Request::create(
            "/api/admin/orders/{$order->id}/status",
            'PATCH',
            ['status' => 'processing']
        );

        $response = app(
            OrderController::class
        )->updateStatus($request, $staleOrder);

        $this->assertSame(409, $response->getStatusCode());

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'processing',
        ]);
    }
}
