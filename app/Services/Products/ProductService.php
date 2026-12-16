<?php

namespace App\Services\Products;

use App\Models\Product;
use Illuminate\Http\UploadedFile;

class ProductService
{
    public function __construct(
        private ProductImageService $imageService
    ) {}

    public function create(
        array $data,
        ?UploadedFile $image = null
    ): Product {
        if ($image !== null) {
            $data['image_path'] = $this->imageService->store($image);
        }

        unset($data['image']);

        return Product::create($data);
    }

    public function update(
        Product $product,
        array $data,
        ?UploadedFile $image = null
    ): Product {
        $oldImagePath = $product->image_path;

        if ($image !== null) {
            $data['image_path'] = $this->imageService->store($image);
        }

        unset($data['image']);

        $updated = $product->update($data);

        if ($updated && $image !== null && $oldImagePath) {
            $this->imageService->delete($oldImagePath);
        }

        return $product;
    }

    public function syncCategories(
        Product $product,
        array $categoryIds
    ): Product {
        $product->categories()->sync($categoryIds);

        return $product->load('categories');
    }
}
