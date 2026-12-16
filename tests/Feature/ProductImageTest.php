<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $admin = User::factory()->create();

        $admin->forceFill([
            'role' => 'admin',
        ])->save();

        Sanctum::actingAs($admin);
    }

    public function test_admin_can_create_product_with_image(): void
    {
        $response = $this->post('/api/products', [
            'name' => 'Wireless Mouse',
            'price' => '25.99',
            'stock_quantity' => 10,
            'image' => UploadedFile::fake()->image('mouse.jpg'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Product created successfully');

        $path = $response->json('data.image_path');

        $this->assertIsString($path);

        Storage::disk('public')->assertExists($path);

        $this->assertDatabaseHas('products', [
            'id' => $response->json('data.id'),
            'image_path' => $path,
        ]);
    }

    public function test_updating_image_deletes_old_file(): void
    {
        $oldPath = 'products/old-mouse.jpg';

        Storage::disk('public')->put($oldPath, 'old image');

        $product = $this->createProduct($oldPath);

        $response = $this->patch('/api/products/'.$product->id, [
            'image' => UploadedFile::fake()->image('new-mouse.jpg'),
        ]);

        $response->assertOk();

        $newPath = $response->json('data.image_path');

        $this->assertIsString($newPath);
        $this->assertNotSame($oldPath, $newPath);

        Storage::disk('public')->assertExists($newPath);
        Storage::disk('public')->assertMissing($oldPath);

        $this->assertSame(
            $newPath,
            $product->fresh()->image_path
        );
    }

    public function test_updating_without_image_keeps_old_image(): void
    {
        $oldPath = 'products/old-mouse.jpg';

        Storage::disk('public')->put($oldPath, 'old image');

        $product = $this->createProduct($oldPath);

        $response = $this->patch('/api/products/'.$product->id, [
            'price' => '39.99',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.image_path', $oldPath);

        Storage::disk('public')->assertExists($oldPath);

        $this->assertSame(
            $oldPath,
            $product->fresh()->image_path
        );

        $this->assertEquals(
            39.99,
            $product->fresh()->price
        );
    }

    public function test_product_rejects_oversized_image(): void
    {
        $response = $this->withHeader('Accept', 'application/json')
            ->post('/api/products', [
                'name' => 'Wireless Mouse',
                'price' => '25.99',
                'stock_quantity' => 10,
                'image' => UploadedFile::fake()
                    ->image('large.jpg')
                    ->size(3000),
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertDatabaseMissing('products', [
            'name' => 'Wireless Mouse',
        ]);
    }

    private function createProduct(string $imagePath): Product
    {
        return Product::create([
            'name' => 'Wireless Mouse',
            'description' => 'Test product',
            'price' => '25.99',
            'stock_quantity' => 10,
            'is_active' => true,
            'image_path' => $imagePath,
        ]);
    }
}
