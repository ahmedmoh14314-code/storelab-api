<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\Orders\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_rejects_empty_cart(): void
    {
        // Create a test customer
        $user = User::factory()->create();

        // Authenticate the customer
        Sanctum::actingAs($user);

        // Send a checkout request
        $response = $this->postJson('/api/checkout', [
            'shipping_name' => 'StoreLab Test',
            'shipping_phone' => '0500000000',
            'shipping_address' => 'Local test address',
        ]);

        // Expect a rejection
        $response->assertStatus(422);

        $response->assertJsonPath(
            'message',
            'Your cart is empty.'
        );

        // Make sure no order was created
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_creates_order_and_updates_inventory(): void
    {
        // 1. Create customer and product
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Wireless Mouse',
            'price' => '450.00',
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        // 2. Authenticate customer
        Sanctum::actingAs($user);

        // 3. Add two items to cart
        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertCreated();

        // 4. Checkout
        $response = $this->postJson('/api/checkout', [
            'shipping_name' => 'Mohamed',
            'shipping_phone' => '0500000000',
            'shipping_address' => 'Istanbul, Turkey',
        ]);

        // 5. Verify successful response
        $response->assertCreated()
            ->assertJsonPath(
                'message',
                'Order placed successfully.'
            );

        // 6. Verify order
        $this->assertDatabaseCount('orders', 1);

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'total_amount' => '900.00',
            'status' => 'pending',
        ]);

        // 7. Verify order items
        $order = $user->orders()->firstOrFail();

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => '450.00',
        ]);

        // 8. Verify remaining stock
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 3,
        ]);

        // 9. Verify cart is empty
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_rejects_insufficient_stock(): void
    {
        // 1. Create customer
        $user = User::factory()->create();

        // 2. Create product with 5 items
        $product = Product::create([
            'name' => 'Wireless Mouse',
            'price' => '450.00',
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        // 3. Add 2 items to cart
        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertCreated();

        // 4. Simulate stock changing before checkout
        $product->update([
            'stock_quantity' => 1,
        ]);

        // 5. Attempt checkout
        $response = $this->postJson('/api/checkout', [
            'shipping_name' => 'Mohamed',
            'shipping_phone' => '0500000000',
            'shipping_address' => 'Istanbul, Turkey',
        ]);

        // 6. Checkout must fail
        $response->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'Insufficient stock for Wireless Mouse'
            );

        // 7. No order or order items created
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);

        // 8. Stock must remain unchanged
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 1,
        ]);

        // 9. Customer's cart must remain intact
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_checkout_replay_cannot_create_second_order(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Wireless Mouse',
            'price' => '450.00',
            'stock_quantity' => 3,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertCreated();

        $shipping = [
            'shipping_name' => 'Mohamed',
            'shipping_phone' => '0500000000',
            'shipping_address' => 'Istanbul, Turkey',
        ];

        // First checkout succeeds
        $this->postJson('/api/checkout', $shipping)
            ->assertCreated();

        // Repeat the checkout
        $this->postJson('/api/checkout', $shipping)
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'Your cart is empty.'
            );

        // Only one order exists
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);

        // Stock was deducted only once
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 1,
        ]);
    }

    public function test_unexpected_checkout_failure_is_logged_and_reported(): void
    {
        Log::spy();
        Exceptions::fake();

        // Simulate an unexpected failure inside the checkout service
        $this->mock(CheckoutService::class, function (MockInterface $mock) {
            $mock->shouldReceive('checkout')
                ->once()
                ->andThrow(new RuntimeException('Simulated checkout failure.'));
        });

        Sanctum::actingAs(User::factory()->create());

        // The exception reaches Laravel's handler and becomes a normal 500 response
        $this->postJson('/api/checkout', [
            'shipping_name' => 'StoreLab Test',
            'shipping_phone' => '0500000000',
            'shipping_address' => 'Local test address',
        ])->assertStatus(500);

        // The controller logs the failure at ERROR level
        Log::shouldHaveReceived('error')
            ->once()
            ->with('Checkout failed unexpectedly.', [
                'exception_type' => RuntimeException::class,
            ]);

        // The exception is re-thrown and reported, not silently swallowed
        Exceptions::assertReported(
            fn (RuntimeException $e) => $e->getMessage() === 'Simulated checkout failure.'
        );

        $this->assertDatabaseCount('orders', 0);
    }
}
