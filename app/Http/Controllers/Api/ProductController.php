<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\StoreProductRequest;
use App\Http\Requests\Products\SyncProductCategoriesRequest;
use App\Http\Requests\Products\UpdateProductRequest;
use App\Models\Product;
use App\Services\Products\ProductService;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::with('categories')
            ->where('is_active', true)
            ->get();

        return response()->json([
            'data' => $products,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $product = Product::with('categories')
            ->where('is_active', true)
            ->findOrFail($id);

        return response()->json([
            'data' => $product,
        ]);
    }

    public function store(
        StoreProductRequest $request,
        ProductService $productService
    ): JsonResponse {
        $data = $request->validated();

        $product = $productService->create(
            $data,
            $request->hasFile('image')
                ? $request->file('image')
                : null
        );

        return response()->json([
            'message' => 'Product created successfully',
            'data' => $product,
        ], 201);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        ProductService $productService
    ): JsonResponse {

        $data = $request->validated();

        $productService->update(
            $product,
            $data,
            $request->hasFile('image')
                ? $request->file('image')
                : null
        );

        return response()->json([
            'message' => 'Product updated successfully',
            'data' => $product,
        ]);
    }

    public function syncCategories(
        SyncProductCategoriesRequest $request,
        Product $product,
        ProductService $productService
    ): JsonResponse {
        $data = $request->validated();

        $product = $productService->syncCategories(
            $product,
            $data['category_ids']
        );

        return response()->json([
            'message' => 'Product categories updated successfully',
            'data' => $product,
        ]);
    }
}
