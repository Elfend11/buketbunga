<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\PriceEstimatorService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CatalogController extends Controller
{
    /**
     * Menampilkan Seluruh Etalase Katalog Produk dengan Filter Kategori & Pengurutan
     * Task ID: ARC-006 / UX-015
     */
    public function index(Request $request)
    {
        $categories = Category::active()->orderBy('name')->get();

        $query = Product::query()
            ->whereHas('category', fn ($query) => $query->active())
            ->with('category');
        $hasCatalogProducts = (clone $query)->exists();
        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';

        // Filter berdasarkan kategori
        if ($request->filled('kategori')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->kategori);
            });
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%')
                    ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', '%' . $search . '%'));
            });
        }

        // Pengurutan harga / terbaru
        $sort = $request->get('sort', 'terbaru');
        match ($sort) {
            'termurah' => $query->orderBy('price', 'asc'),
            'termahal' => $query->orderBy('price', 'desc'),
            default => $query->latest(),
        };

        $products = $query->paginate(9)->withQueryString();
        $isDemoCatalog = false;

        if (
            !$hasCatalogProducts
            && config('catalog.demo_enabled')
            && in_array(config('app.env'), ['local', 'development'], true)
        ) {
            $demoCategory = $categories->firstWhere('slug', config('catalog.demo_category.slug'));

            if (!$demoCategory) {
                $demoCategory = new Category([
                    'name' => config('catalog.demo_category.name'),
                    'slug' => config('catalog.demo_category.slug'),
                    'is_active' => true,
                ]);
                $categories = $categories->push($demoCategory)->sortBy('name')->values();
            }

            $demoProducts = $this->demoProducts($demoCategory);
            $demoCategory->setAttribute('available_products_count', $demoProducts->count());

            if ($request->filled('kategori')) {
                $demoProducts = $demoProducts
                    ->filter(fn (Product $product) => $product->category->slug === $request->input('kategori'))
                    ->values();
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $demoProducts = $demoProducts
                    ->filter(function (Product $product) use ($needle) {
                        return str_contains(mb_strtolower($product->name), $needle)
                            || str_contains(mb_strtolower((string) $product->description), $needle)
                            || str_contains(mb_strtolower($product->category->name), $needle);
                    })
                    ->values();
            }

            $demoProducts = match ($sort) {
                'termurah' => $demoProducts->sortBy('price')->values(),
                'termahal' => $demoProducts->sortByDesc('price')->values(),
                default => $demoProducts->values(),
            };

            $perPage = 9;
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $products = (new LengthAwarePaginator(
                $demoProducts->forPage($currentPage, $perPage)->values(),
                $demoProducts->count(),
                $perPage,
                $currentPage,
                ['path' => $request->url()]
            ))->withQueryString();
            $isDemoCatalog = true;
        }

        $visualGallery = config('catalog.visual_gallery');

        return view('customer.catalog.index', compact('products', 'categories', 'isDemoCatalog', 'visualGallery'));
    }

    private function demoProducts(Category $category): Collection
    {
        return collect(config('catalog.demo_products'))
            ->filter(fn (array $attributes) => str_starts_with($attributes['image_path'], 'bloome/')
                && $attributes['image_path'] !== 'bloome/buket-hadiah-kecantikan.jpeg')
            ->map(function (array $attributes) use ($category) {
                $attributes['category_id'] = $category->getKey();
                $product = new Product($attributes);
                $product->setRelation('category', $category);

                return $product;
            });
    }

    /**
     * Menampilkan Detail Spesifikasi Bunga, Harga, dan Ketersediaan
     * Task ID: ARC-006 / UX-016
     */
    public function show(string $slug)
    {
        $product = Product::with([
            'category',
            'images',
            'personalizationOptions.values' => function ($query) {
                $query->where('is_available', true);
            },
            'addOns' => function ($query) {
                $query->where('is_available', true);
            },
        ])->whereHas('category', fn ($query) => $query->active())
            ->where('slug', $slug)
            ->firstOrFail();

        // 3 rekomendasi buket serupa dari kategori yang sama
        $relatedProducts = Product::visibleInCatalog()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(3)
            ->get();

        $hasRequiredOptions = $product->personalizationOptions
            ->contains(fn ($option) => (bool) $option->is_required);

        $chatOrderUrl = !$product->is_available || $hasRequiredOptions
            ? null
            : route('chat.start', ['product' => $product->slug, 'quantity' => 1]);

        return view('customer.catalog.show', compact(
            'product',
            'relatedProducts',
            'chatOrderUrl',
            'hasRequiredOptions'
        ));
    }

    public function estimate(
        Request $request,
        PriceEstimatorService $estimator,
        string $slug
    ) {
        $product = Product::visibleInCatalog()->with('category')->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'option_value_ids' => ['nullable', 'array'],
            'add_on_ids' => ['nullable', 'array'],
            'add_on_ids.*' => ['integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $product->load(['personalizationOptions.values' => function ($query) {
            $query->where('is_available', true);
        }]);

        $selectedOptionValueIds = collect($validated['option_value_ids'] ?? [])
            ->flatten()
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        foreach ($product->personalizationOptions as $option) {
            if (!$option->is_required) {
                continue;
            }

            $availableValueIds = $option->values->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (!array_intersect($selectedOptionValueIds, $availableValueIds)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'option_value_ids' => 'Pilihan "' . $option->name . '" wajib dipilih.',
                ]);
            }
        }

        $quantity = max(1, min(50, (int) ($validated['quantity'] ?? 1)));
        $estimation = $estimator->estimate(
            $product,
            $selectedOptionValueIds,
            $validated['add_on_ids'] ?? []
        );

        $unitTotal = (float) $estimation['estimated_total'];
        $estimation['quantity'] = $quantity;
        $estimation['unit_estimated_total'] = $unitTotal;
        $estimation['estimated_total'] = $unitTotal * $quantity;
        $estimation['chat_order_url'] = route('chat.start', array_filter([
            'product' => $product->slug,
            'option_value_ids' => collect($estimation['option_values'])->pluck('id')->all(),
            'add_on_ids' => collect($estimation['add_ons'])->pluck('id')->all(),
            'quantity' => $quantity,
            'note' => isset($validated['note']) && trim((string) $validated['note']) !== ''
                ? trim((string) $validated['note'])
                : null,
        ], fn ($value) => $value !== null && $value !== []));

        return response()->json($estimation);
    }
}

