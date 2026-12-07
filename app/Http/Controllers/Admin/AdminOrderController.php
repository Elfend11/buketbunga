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
        $order->load(['user', 'items.product.category', 'statusHistories', 'conversation']);
        $manageableStatuses = Order::ownerManageableStatuses();

        return view('admin.orders.show', compact('order', 'manageableStatuses'));
    }

    public function updateStatus(Request $request, Order $order, OrderChatService $orderChat)
    {
        $validated = $request->validate([
            'status' => ['required_without:action', 'prohibits:action', 'nullable', 'string', 'in:' . implode(',', array_keys(Order::ownerManageableStatuses()))],
            'action' => ['required_without:status', 'prohibits:status', 'nullable', 'in:accepted,cancelled'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
            'return_to' => ['nullable', 'in:chat,order'],
        ]);

        $ownerNote = isset($validated['owner_note']) && trim((string) $validated['owner_note']) !== ''
            ? trim((string) $validated['owner_note'])
            : null;

        if (isset($validated['action'])) {
            $orderChat->recordOwnerDecision(
                $order,
                Auth::guard('admin')->user(),
                $validated['action'],
                $ownerNote
            );
        } else {
            $orderChat->updateStatusByOwner(
                $order,
                Auth::guard('admin')->user(),
                $validated['status'],
                $ownerNote
            );
        }

        if (($validated['return_to'] ?? null) === 'chat' && $order->conversation_id) {
            return redirect()->route('admin.chat.show', $order->conversation_id)
                ->with('success', 'Status pesanan ' . $order->order_code . ' berhasil diperbarui.');
        }

        return back()->with('success', 'Status pesanan ' . $order->order_code . ' berhasil diperbarui.');
    }

    public function sendQuote(Request $request, Order $order, OrderChatService $orderChat)
    {
        $validated = $request->validate([
            'custom_fee' => [$order->order_type === Order::TYPE_CUSTOM ? 'required' : 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'custom_fee_label' => ['nullable', 'string', 'max:120'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
            'return_to' => ['nullable', 'in:chat,order'],
        ]);

        $orderChat->sendQuoteByOwner(
            $order,
            Auth::guard('admin')->user(),
            (float) ($validated['custom_fee'] ?? 0),
            isset($validated['custom_fee_label']) ? trim((string) $validated['custom_fee_label']) : null,
            isset($validated['owner_note']) && trim((string) $validated['owner_note']) !== ''
                ? trim((string) $validated['owner_note'])
                : null
        );

        if (($validated['return_to'] ?? null) === 'chat' && $order->conversation_id) {
            return redirect()->route('admin.chat.show', $order->conversation_id)
                ->with('success', 'Penawaran ' . $order->order_code . ' telah dikirim ke chat.');
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Penawaran ' . $order->order_code . ' telah dikirim ke chat.');
    }
}
