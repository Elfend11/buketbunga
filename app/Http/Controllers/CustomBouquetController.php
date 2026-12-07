<?php

namespace App\Http\Controllers;

use App\Models\Product;

class CustomBouquetController extends Controller
{
    public function create()
    {
        $products = Product::query()
            ->whereHas('category', fn ($query) => $query->active())
            ->with([
                'category',
                'personalizationOptions' => fn ($query) => $query->orderBy('name'),
                'personalizationOptions.values' => fn ($query) => $query->where('is_available', true)->orderBy('value_name'),
            ])
            ->orderBy('name')
            ->get();

        $catalogProducts = $products->map(fn (Product $product) => [
            'key' => 'product:' . $product->id,
            'name' => $product->name,
            'category' => $product->category->name,
            'price' => $product->price_confirmed ? (float) $product->price : null,
            'price_confirmed' => $product->price_confirmed,
            'estimate_url' => $product->is_available && $product->price_confirmed
                ? route('catalog.estimate', ['slug' => $product->slug], false)
                : null,
            'options' => $product->personalizationOptions->map(fn ($option) => [
                'id' => $option->id,
                'name' => $option->name,
                'type' => $option->type,
                'is_required' => $option->is_required,
                'values' => $option->values->map(fn ($value) => [
                    'id' => $value->id,
                    'name' => $value->value_name,
                    'additional_price' => (float) $value->additional_price,
                    'color_hex' => $value->color_hex,
                ])->values()->all(),
            ])->values()->all(),
        ])->values();

        return view('customer.custom.create', compact('catalogProducts'));
    }
}
