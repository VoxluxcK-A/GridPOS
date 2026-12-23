<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Product::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->boolean('aktif_saja')) {
            $query->where('is_active', true);
        }

        $cari = trim((string) $request->query('cari', ''));
        if ($cari !== '') {
            $query->where(function ($builder) use ($cari) {
                $builder->whereLike('product_name', "%{$cari}%", caseSensitive: false)
                    ->orWhereLike('category', "%{$cari}%", caseSensitive: false);
            });
        }

        return ProductResource::collection($query->get());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request)
    {
        $product = Product::create($request->validated());

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        return new ProductResource($product);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product)
    {
        $product->update($request->validated());

        return new ProductResource($product);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return response()->noContent();
    }
}
