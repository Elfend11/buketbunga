<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class CatalogPhotoService
{
    public function slides(int $limit = 5): Collection
    {
        return Product::visibleInCatalog()
            ->with('images')
            ->latest()
            ->get()
            ->flatMap(function (Product $product) {
                $paths = collect([$product->image_path])
                    ->merge($product->images->sortByDesc('is_primary')->pluck('image_path'))
                    ->filter(fn ($path) => is_string($path) && trim($path) !== '')
                    ->unique()
                    ->values();

                return $paths->map(fn (string $path) => [
                    'url' => Product::imageUrlForPath($path),
                    'alt' => $product->name,
                ]);
            })
            ->filter(fn (array $slide) => is_string($slide['url']) && $slide['url'] !== '')
            ->unique('url')
            ->take(max(0, $limit))
            ->values();
    }
}
