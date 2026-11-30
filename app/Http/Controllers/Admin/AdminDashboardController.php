<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\PersonalizationOption;
use App\Models\AddOn;

class AdminDashboardController extends Controller
{
    /**
     * Menyajikan ringkasan master data katalog.
     * Task ID: ARC-006 / UX-026 / BE-061
     */
    public function index()
    {
        $stats = [
            'categories' => Category::count(),
            'products' => Product::count(),
            'available_products' => Product::where('is_available', true)->count(),
            'personalization_options' => PersonalizationOption::count(),
            'add_ons' => AddOn::count(),
        ];

        return view('admin.dashboard.index', compact('stats'));
    }
}

