<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AdminOrderReportService;
use App\Services\OrderChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdminOrderController extends Controller
{
    public function index(Request $request, AdminOrderReportService $reportService)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys(Order::STATUS_LABELS))],
            'location' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $query = Order::with(['user', 'items', 'conversation'])
            ->latest();

        $statusFilter = $validated['status'] ?? null;
        if (is_string($statusFilter) && array_key_exists($statusFilter, Order::STATUS_LABELS)) {
            $query->where('status', $statusFilter);
        }

        $locationFilter = $validated['location'] ?? null;
        if (is_string($locationFilter) && $locationFilter !== '') {
            if ($locationFilter === '__unassigned' || $locationFilter === Order::UNASSIGNED_LOCATION_LABEL) {
                $query->where(function ($builder) {
                    $builder->whereNull('delivery_city')->orWhere('delivery_city', '');
                });
            } else {
                $query->where('delivery_city', $locationFilter);
            }
        }

        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;
        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $search = trim((string) ($validated['q'] ?? ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('order_code', 'like', '%' . $search . '%')
                    ->orWhere('delivery_city', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    });
            });
        }

        $orders = $query->paginate(15)->withQueryString();
        $statuses = Order::STATUS_LABELS;
        $locationOptions = $reportService->locationOptions();

        return view('admin.orders.index', compact(
            'orders',
            'statuses',
            'statusFilter',
            'locationFilter',
            'locationOptions',
            'dateFrom',
            'dateTo',
            'search'
        ));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.product.category', 'statusHistories', 'conversation', 'priceRevisions']);
        $manageableStatuses = Order::ownerManageableStatuses();

        return view('admin.orders.show', compact('order', 'manageableStatuses'));
    }

    public function updateStatus(Request $request, Order $order, OrderChatService $orderChat)
    {
        $validated = $request->validate([
            'status' => ['required_without:action', 'prohibits:action', 'nullable', 'string', 'in:' . implode(',', array_keys(Order::ownerManageableStatuses()))],
            'action' => ['required_without:status', 'prohibits:status', 'nullable', 'in:accepted,rejected,cancelled'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
            'return_to' => ['nullable', 'in:chat,order'],
        ]);

        $ownerNote = isset($validated['owner_note']) && trim((string) $validated['owner_note']) !== ''
            ? trim((string) $validated['owner_note'])
            : null;

        if (($validated['action'] ?? null) === 'cancelled') {
            $orderChat->updateStatusByOwner(
                $order,
                Auth::guard('admin')->user(),
                Order::STATUS_CANCELLED,
                $ownerNote
            );
        } elseif (isset($validated['action'])) {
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

    public function updatePrice(Request $request, Order $order, OrderChatService $orderChat)
    {
        $validated = $request->validate([
            'final_total' => ['required', 'numeric', 'min:0.01', 'max:100000000'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
            'return_to' => ['nullable', 'in:chat,order'],
        ]);

        $orderChat->updateFinalPriceByOwner(
            $order,
            Auth::guard('admin')->user(),
            (float) $validated['final_total'],
            isset($validated['owner_note']) && trim((string) $validated['owner_note']) !== ''
                ? trim((string) $validated['owner_note'])
                : null
        );

        if (($validated['return_to'] ?? null) === 'chat' && $order->conversation_id) {
            return redirect()->route('admin.chat.show', $order->conversation_id)
                ->with('success', 'Harga final pesanan ' . $order->order_code . ' berhasil disimpan.');
        }

        return back()->with('success', 'Harga final pesanan ' . $order->order_code . ' berhasil disimpan.');
    }

    public function sendQuote(Request $request, Order $order, OrderChatService $orderChat)
    {
        $validated = $request->validate([
            'custom_fee' => ['nullable', 'numeric', 'min:-100000000', 'max:100000000'],
            'custom_fee_label' => ['nullable', 'string', 'max:120'],
            'final_total' => ['nullable', 'numeric', 'min:0.01', 'max:100000000'],
            'owner_note' => ['nullable', 'string', 'max:1000'],
            'return_to' => ['nullable', 'in:chat,order'],
        ]);

        $orderChat->sendQuoteByOwner(
            $order,
            Auth::guard('admin')->user(),
            isset($validated['custom_fee']) ? (float) $validated['custom_fee'] : 0.0,
            isset($validated['custom_fee_label']) ? trim((string) $validated['custom_fee_label']) : null,
            isset($validated['owner_note']) && trim((string) $validated['owner_note']) !== ''
                ? trim((string) $validated['owner_note'])
                : null,
            isset($validated['final_total']) ? (float) $validated['final_total'] : null
        );

        if (($validated['return_to'] ?? null) === 'chat' && $order->conversation_id) {
            return redirect()->route('admin.chat.show', $order->conversation_id)
                ->with('success', 'Penawaran ' . $order->order_code . ' telah dikirim ke chat.');
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Penawaran ' . $order->order_code . ' telah dikirim ke chat.');
    }
}
