<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
    }

    public function test_adding_product_creates_and_increments_cart_item(): void
    {
        $product = $this->createProduct();

        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertCreated()
            ->assertJsonPath('data.quantity', 2);

        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertOk()
            ->assertJsonPath('data.quantity', 5);

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 5,
        ]);
    }

    public function test_inactive_product_is_rejected(): void
    {
        $product = $this->createProduct(10, false);

        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'This product is not available.'
            );
    }

    public function test_insufficient_stock_is_rejected(): void
    {
        $product = $this->createProduct(2);

        $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'Not enough stock available.'
            );
    }

    public function test_cart_item_can_be_updated_and_removed(): void
    {
        $product = $this->createProduct();

        $response = $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertCreated();

        $itemId = $response->json('data.id');

        $this->patchJson("/api/cart/items/{$itemId}", [
            'quantity' => 4,
        ])->assertOk()
            ->assertJsonPath('data.quantity', 4);

        $this->deleteJson("/api/cart/items/{$itemId}")
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Item removed from cart successfully.'
            );

        $this->assertDatabaseMissing('cart_items', [
            'id' => $itemId,
        ]);
    }

    public function test_customer_cannot_modify_another_customers_cart_item(): void
    {
        $product = $this->createProduct();

        $response = $this->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertCreated();

        $itemId = $response->json('data.id');

        Sanctum::actingAs(User::factory()->create());

        $this->patchJson("/api/cart/items/{$itemId}", [
            'quantity' => 5,
        ])->assertNotFound();

        $this->deleteJson("/api/cart/items/{$itemId}")
            ->assertNotFound();

        $this->assertDatabaseHas('cart_items', [
            'id' => $itemId,
            'quantity' => 1,
        ]);
    }

    private function createProduct(
        int $stock = 10,
        bool $active = true
    ): Product {
        return Product::create([
            'name' => 'Wireless Mouse',
            'price' => '25.99',
            'stock_quantity' => $stock,
            'is_active' => $active,
        ]);
    }
}
