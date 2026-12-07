<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\CatalogPhotoService;
use App\Services\PriceEstimatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    /**
     * Menampilkan Seluruh Etalase Katalog Produk dengan Filter Kategori & Pengurutan
     * Task ID: ARC-006 / UX-015
     */
    public function index(Request $request, CatalogPhotoService $catalogPhotoService)
    {
        $categories = Category::active()->orderBy('name')->get();

        $query = Product::query()
            ->whereHas('category', fn ($query) => $query->active())
            ->with(['category', 'images']);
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
            'termurah' => $query->where('price_confirmed', true)->orderBy('price', 'asc'),
            'termahal' => $query->where('price_confirmed', true)->orderBy('price', 'desc'),
            default => $query->latest(),
        };

        $products = $query->paginate(9)->withQueryString();
        $catalogPhotos = $catalogPhotoService->slides(15);
        $photoSlides = $catalogPhotos->take(5)->values();

        return view('customer.catalog.index', compact('products', 'categories', 'catalogPhotos', 'photoSlides'));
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

        $chatOrderUrl = !$product->is_available || !$product->price_confirmed || $hasRequiredOptions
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
            'add_on_ids' => ['prohibited'],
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
            []
        );

        $unitTotal = (float) $estimation['estimated_total'];
        unset($estimation['add_on_total'], $estimation['add_ons']);
        $estimation['quantity'] = $quantity;
        $estimation['unit_estimated_total'] = $unitTotal;
        $estimation['estimated_total'] = $unitTotal * $quantity;
        $intentId = (string) Str::uuid();
        $intents = $request->session()->get('catalog_order_intents', []);
        $intents[$intentId] = [
            'product' => $product->slug,
            'option_value_ids' => collect($estimation['option_values'])->pluck('id')->all(),
            'quantity' => $quantity,
            'note' => isset($validated['note']) && trim((string) $validated['note']) !== ''
                ? trim((string) $validated['note'])
                : null,
        ];
        $request->session()->put(
            'catalog_order_intents',
            array_slice($intents, -5, null, true)
        );
        $estimation['chat_order_url'] = route('chat.start', [
            'product' => $product->slug,
            'intent' => $intentId,
        ]);

        return response()->json($estimation);
    }
}

