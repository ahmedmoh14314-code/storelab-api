<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();

        $admin->forceFill([
            'role' => 'admin',
        ])->save();

        Sanctum::actingAs($admin);
    }

    public function test_admin_can_replace_product_categories(): void
    {
        $product = $this->createProduct();

        $electronics = Category::create(['name' => 'Electronics']);
        $gaming = Category::create(['name' => 'Gaming']);
        $accessories = Category::create(['name' => 'Accessories']);

        $product->categories()->attach([
            $electronics->id,
            $gaming->id,
        ]);

        $response = $this->putJson(
            "/api/products/{$product->id}/categories",
            [
                'category_ids' => [
                    $gaming->id,
                    $accessories->id,
                ],
            ]
        );

        $response->assertOk()
            ->assertJsonPath(
                'message',
                'Product categories updated successfully'
            );

        $this->assertEqualsCanonicalizing(
            [$gaming->id, $accessories->id],
            $product->fresh()->categories->pluck('id')->all()
        );

        $this->assertEqualsCanonicalizing(
            [$gaming->id, $accessories->id],
            collect($response->json('data.categories'))
                ->pluck('id')
                ->all()
        );
    }

    public function test_admin_can_remove_all_categories(): void
    {
        $product = $this->createProduct();
        $category = Category::create(['name' => 'Electronics']);

        $product->categories()->attach($category->id);

        $response = $this->putJson(
            "/api/products/{$product->id}/categories",
            ['category_ids' => []]
        );

        $response->assertOk()
            ->assertJsonPath('data.categories', []);

        $this->assertCount(
            0,
            $product->fresh()->categories
        );
    }

    public function test_invalid_category_is_rejected(): void
    {
        $product = $this->createProduct();
        $category = Category::create(['name' => 'Electronics']);

        $product->categories()->attach($category->id);

        $response = $this->putJson(
            "/api/products/{$product->id}/categories",
            ['category_ids' => [9999999]]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('category_ids.0');

        $this->assertEquals(
            [$category->id],
            $product->fresh()->categories->pluck('id')->all()
        );
    }

    public function test_duplicate_categories_are_rejected(): void
    {
        $product = $this->createProduct();
        $category = Category::create(['name' => 'Gaming']);

        $response = $this->putJson(
            "/api/products/{$product->id}/categories",
            [
                'category_ids' => [
                    $category->id,
                    $category->id,
                ],
            ]
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('category_ids.0');

        $this->assertCount(
            0,
            $product->fresh()->categories
        );
    }

    public function test_customer_cannot_change_product_categories(): void
    {
        $customer = User::factory()->create();

        $customer->forceFill([
            'role' => 'customer',
        ])->save();

        Sanctum::actingAs($customer);

        $product = $this->createProduct();
        $category = Category::create(['name' => 'Gaming']);

        $response = $this->putJson(
            "/api/products/{$product->id}/categories",
            ['category_ids' => [$category->id]]
        );

        $response->assertForbidden();

        $this->assertCount(
            0,
            $product->fresh()->categories
        );
    }

    private function createProduct(): Product
    {
        return Product::create([
            'name' => 'Gaming Keyboard',
            'description' => 'Mechanical keyboard',
            'price' => '49.99',
            'stock_quantity' => 10,
            'is_active' => true,
        ]);
    }
}
