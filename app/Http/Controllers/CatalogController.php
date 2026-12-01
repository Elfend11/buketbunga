<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\PriceEstimatorService;
use App\Services\WhatsAppLinkGeneratorService;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /**
     * Menampilkan Seluruh Etalase Katalog Produk dengan Filter Kategori & Pengurutan
     * Task ID: ARC-006 / UX-015
     */
    public function index(Request $request)
    {
        $categories = Category::active()->orderBy('name')->get();

        $query = Product::visibleInCatalog()->with('category');

        // Filter berdasarkan kategori
        if ($request->filled('kategori')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->kategori);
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

        return view('customer.catalog.index', compact('products', 'categories'));
    }

    /**
     * Menampilkan Detail Spesifikasi Bunga, Harga, dan Ketersediaan
     * Task ID: ARC-006 / UX-016
     */
    public function show(string $slug, WhatsAppLinkGeneratorService $whatsapp)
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
        ])->visibleInCatalog()->where('slug', $slug)->firstOrFail();

        // 3 rekomendasi buket serupa dari kategori yang sama
        $relatedProducts = Product::visibleInCatalog()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(3)
            ->get();

        $hasRequiredOptions = $product->personalizationOptions
            ->contains(fn ($option) => (bool) $option->is_required);

        $whatsappUrl = $hasRequiredOptions
            ? null
            : $whatsapp->generateCatalogOrderLink(
                $product,
                [],
                [],
                (float) $product->price
            );

        return view('customer.catalog.show', compact(
            'product',
            'relatedProducts',
            'whatsappUrl',
            'hasRequiredOptions'
        ));
    }

    public function estimate(
        Request $request,
        PriceEstimatorService $estimator,
        WhatsAppLinkGeneratorService $whatsapp,
        string $slug
    ) {
        $product = Product::visibleInCatalog()->with('category')->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'option_value_ids' => ['nullable', 'array'],
            'add_on_ids' => ['nullable', 'array'],
            'add_on_ids.*' => ['integer'],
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

        $estimation = $estimator->estimate(
            $product,
            $selectedOptionValueIds,
            $validated['add_on_ids'] ?? []
        );

        $optionNames = collect($estimation['option_values'])->pluck('name')->all();
        $addOnNames = collect($estimation['add_ons'])->pluck('name')->all();
        $whatsappUrl = $whatsapp->generateCatalogOrderLink(
            $product,
            $optionNames,
            $addOnNames,
            (float) $estimation['estimated_total'],
            $validated['note'] ?? null
        );

        $estimation['whatsapp_url'] = $whatsappUrl;

        return response()->json($estimation);
    }
}

