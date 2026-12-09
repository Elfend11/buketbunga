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
            'delivery_city' => ['nullable', 'string', 'max:100'],
        ]);

        $orderChat->updateDraftOrder($order, Auth::guard('web')->user(), $validated);

        return back()->with('success', 'Draft pesanan ' . $order->order_code . ' berhasil diperbarui.');
    }

    public function confirm(Request $request, Order $order, OrderChatService $orderChat)
    {
        $this->authorize('update', $order);
        $validated = $request->validate([
            'quote_action_token' => ['nullable', 'string', 'max:64'],
            'delivery_city' => ['nullable', 'string', 'max:100'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
        ]);

        $canConfirmDetails = $order->status === Order::STATUS_DRAFT
            || ($order->status === Order::STATUS_ACCEPTED
                && $order->owner_accepted_at
                && !$order->customer_confirmed_at);

        if ($canConfirmDetails) {
            $locationUpdates = [];
            if (array_key_exists('delivery_city', $validated)) {
                $city = trim((string) $validated['delivery_city']);
                $locationUpdates['delivery_city'] = $city !== '' ? $city : null;
            }
            if (array_key_exists('delivery_address', $validated)) {
                $address = trim((string) $validated['delivery_address']);
                $locationUpdates['delivery_address'] = $address !== '' ? $address : null;
            }
            if ($locationUpdates !== []) {
                $order->update($locationUpdates);
            }
        }

        $orderChat->confirmByCustomer(
            $order,
            Auth::guard('web')->user(),
            $validated['quote_action_token'] ?? null
        );

        $message = match (true) {
            $order->status === Order::STATUS_AWAITING_PAYMENT
                => 'Penawaran ' . $order->order_code . ' disetujui.',
            $order->owner_accepted_at && $order->customer_confirmed_at
                => 'Detail pesanan ' . $order->order_code . ' dikonfirmasi. Owner dapat menyiapkan penawaran.',
            default
                => 'Draft ' . $order->order_code . ' dikirim ke owner untuk ditinjau.',
        };

        if ($order->conversation_id) {
            return redirect()->route('chat.show', $order->conversation_id)
                ->with('success', $message);
        }

        return back()->with('success', $message);
    }

    public function requestRevision(Request $request, Order $order, OrderChatService $orderChat)
    {
        $this->authorize('update', $order);
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
            'quote_action_token' => ['required', 'string', 'max:64'],
        ]);

        $orderChat->requestQuoteRevision(
            $order,
            Auth::guard('web')->user(),
            trim($validated['note']),
            $validated['quote_action_token']
        );

        if ($order->conversation_id) {
            return redirect()->route('chat.show', $order->conversation_id)
                ->with('success', 'Permintaan revisi penawaran telah dikirim ke owner.');
        }

        return back()->with('success', 'Permintaan revisi penawaran telah dikirim ke owner.');
    }
}
