<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Menampilkan Landing Page Florist BLOOMÉ
     * Task ID: ARC-006 / UX-014
     */
    public function index()
    {
        // 6 produk buket unggulan yang sedang aktif
        $featuredProducts = Product::visibleInCatalog()
            ->with('category')
            ->latest()
            ->take(6)
            ->get();

        // Kategori buket untuk showcase
        $categories = Category::active()
            ->withCount([
                'products as available_products_count' => fn ($query) => $query->where('is_available', true),
            ])
            ->get();

        return view('customer.home', compact('featuredProducts', 'categories'));
    }
}

