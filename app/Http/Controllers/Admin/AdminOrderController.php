<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['user', 'items', 'conversation'])
            ->latest();

        $statusFilter = $request->query('status');
        if (is_string($statusFilter) && array_key_exists($statusFilter, Order::STATUS_LABELS)) {
            $query->where('status', $statusFilter);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('order_code', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    });
            });
        }

        $orders = $query->paginate(15)->withQueryString();
        $statuses = Order::STATUS_LABELS;

        return view('admin.orders.index', compact('orders', 'statuses', 'statusFilter', 'search'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product', 'statusHistories', 'conversation']);
        $manageableStatuses = Order::ownerManageableStatuses();

        return view('admin.orders.show', compact('order', 'manageableStatuses'));
    }

    public function updateStatus(Request $request, Order $order, OrderChatService $orderChat)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', array_keys(Order::ownerManageableStatuses()))],
            'total_amount' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $confirmedTotal = $request->filled('total_amount') ? (float) $validated['total_amount'] : null;

        $orderChat->updateStatusByOwner(
            $order,
            Auth::guard('admin')->user(),
            $validated['status'],
            $confirmedTotal,
            isset($validated['owner_note']) && trim((string) $validated['owner_note']) !== ''
                ? trim((string) $validated['owner_note'])
                : null
        );

        return back()->with('success', 'Status pesanan ' . $order->order_code . ' berhasil diperbarui.');
    }
}
