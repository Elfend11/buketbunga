<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AddOn;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\PersonalizationOption;
use App\Models\Product;

class AdminDashboardController extends Controller
{
    /**
     * Menyajikan ringkasan master data katalog, chat, dan pesanan.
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
            'unread_chats' => (int) Conversation::sum('owner_unread_count'),
            'active_orders' => Order::whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])->count(),
        ];

        $recentConversations = Conversation::with('user')
            ->orderByDesc('owner_unread_count')
            ->orderByDesc('last_message_at')
            ->take(5)
            ->get();

        $recentOrders = Order::with('user')
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard.index', compact('stats', 'recentConversations', 'recentOrders'));
    }
}

