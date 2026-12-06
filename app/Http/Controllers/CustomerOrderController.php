<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderChatService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerOrderController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {
        $orders = Order::where('user_id', Auth::guard('web')->id())
            ->with(['items', 'conversation'])
            ->latest()
            ->paginate(12);

        return view('customer.orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);

        $order->load(['items.product', 'statusHistories', 'conversation']);

        return view('customer.orders.show', compact('order'));
    }

    public function updateDraft(Request $request, Order $order, OrderChatService $orderChat)
    {
        $this->authorize('update', $order);

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'greeting_card_message' => ['nullable', 'string', 'max:500'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
        ]);

        $orderChat->updateDraftOrder($order, Auth::guard('web')->user(), $validated);

        return back()->with('success', 'Draft pesanan ' . $order->order_code . ' berhasil diperbarui.');
    }

    public function confirm(Order $order, OrderChatService $orderChat)
    {
        $this->authorize('update', $order);

        $orderChat->confirmByCustomer($order, Auth::guard('web')->user());

        if ($order->conversation_id) {
            return redirect()->route('chat.show', $order->conversation_id)
                ->with('success', 'Pesanan ' . $order->order_code . ' dikonfirmasi dan diteruskan ke owner.');
        }

        return back()->with('success', 'Pesanan ' . $order->order_code . ' dikonfirmasi.');
    }
}
