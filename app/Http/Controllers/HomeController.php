<?php

namespace App\Http\Controllers;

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
        $featuredProducts = Product::visibleInCatalog()
            ->with('category')
            ->latest()
            ->take(4)
            ->get();

        return view('customer.home', compact('featuredProducts'));
    }
}

