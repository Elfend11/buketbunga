<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\PersonalizationOption;
use App\Models\Product;
use App\Services\AdminOrderReportService;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    /**
     * Menyajikan ringkasan master data katalog, chat, pesanan, dan rekap
     * pesanan per lokasi/periode untuk kebutuhan evaluasi pemilik usaha.
     * Task ID: ARC-006 / UX-026 / BE-061
     */
    public function index(Request $request, AdminOrderReportService $reportService)
    {
        $validated = $request->validate([
            'location' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $filters = [
            'location' => $validated['location'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
        ];

        $report = $reportService->build($filters);

        $stats = [
            'categories' => Category::count(),
            'products' => Product::count(),
            'available_products' => Product::where('is_available', true)->count(),
            'personalization_options' => PersonalizationOption::count(),
            'unread_chats' => (int) Conversation::sum('owner_unread_count'),
            'active_orders' => Order::whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED, Order::STATUS_REJECTED])->count(),
        ] + [
            'total_orders' => $report['total_orders'],
            'sale_orders' => $report['sale_orders'],
            'units_sold' => $report['units_sold'],
            'sales_revenue' => $report['sales_revenue'],
            'accepted_orders' => $report['accepted_orders'],
            'rejected_orders' => $report['rejected_orders'],
            'crafting_orders' => $report['crafting_orders'],
            'completed_orders' => $report['completed_orders'],
            'cancelled_orders' => $report['cancelled_orders'],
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

        return view('admin.dashboard.index', compact('stats', 'report', 'recentConversations', 'recentOrders', 'filters'));
    }
}
