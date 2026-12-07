<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CatalogPhotoService;

class HomeController extends Controller
{
    /**
     * Menampilkan Landing Page Florist BLOOMÉ
     * Task ID: ARC-006 / UX-014
     */
    public function index(CatalogPhotoService $catalogPhotoService)
    {
        $featuredProducts = Product::visibleInCatalog()
            ->with('category')
            ->latest()
            ->take(4)
            ->get();
        $photoSlides = $catalogPhotoService->slides(5);

        return view('customer.home', compact('featuredProducts', 'photoSlides'));
    }
}

