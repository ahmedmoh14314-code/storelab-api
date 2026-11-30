<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Seeds the demo store catalog (categories, products and product images)
 * from database/seeders/data/catalog.json. Safe to run more than once.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $dataPath = database_path('seeders/data');
        $catalog = json_decode(File::get($dataPath.'/catalog.json'), true);

        $categoryIds = [];
        foreach ($catalog['categories'] as $name) {
            $categoryIds[$name] = Category::firstOrCreate(['name' => $name])->id;
        }

        foreach ($catalog['products'] as $item) {
            $imagePath = 'products/'.$item['image'];
            Storage::disk('public')->put($imagePath, File::get($dataPath.'/products/'.$item['image']));

            $product = Product::updateOrCreate(
                ['name' => $item['name']],
                [
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'stock_quantity' => $item['stock_quantity'],
                    'is_active' => $item['is_active'],
                    'image_path' => $imagePath,
                ],
            );

            $product->categories()->sync(
                array_map(fn (string $name) => $categoryIds[$name], $item['categories'])
            );
        }
    }
}
