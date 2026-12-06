<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderChatService
{
    public function __construct(
        private PriceEstimatorService $estimator,
        private ChatMessagingService $messaging,
    ) {
    }

    public function createCatalogDraftOrder(
        User $user,
        Conversation $conversation,
        Product $product,
        array $optionValueIds = [],
        array $addOnIds = [],
        int $quantity = 1,
        ?string $note = null
    ): Order {
        $product->load(['personalizationOptions.values' => fn ($query) => $query->where('is_available', true), 'addOns' => fn ($query) => $query->where('is_available', true)]);

        $selectedOptionValueIds = collect($optionValueIds)
            ->flatten()
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        foreach ($product->personalizationOptions as $option) {
            if (!$option->is_required) {
                continue;
            }
            $availableValueIds = $option->values->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (!array_intersect($selectedOptionValueIds, $availableValueIds)) {
                throw ValidationException::withMessages([
                    'option_value_ids' => 'Pilihan "' . $option->name . '" wajib dipilih sebelum memesan.',
                ]);
            }
        }

        $estimation = $this->estimator->estimate($product, $selectedOptionValueIds, $addOnIds);
        $quantity = max(1, min(50, $quantity));
        $unitCalculated = (float) $estimation['estimated_total'];
        $subtotal = $unitCalculated * $quantity;

        $optionSummary = $product->personalizationOptions
            ->flatMap(function ($option) use ($selectedOptionValueIds) {
                return $option->values
                    ->whereIn('id', $selectedOptionValueIds)
                    ->map(fn ($val) => [
                        'id' => $val->id,
                        'option_name' => $option->name,
                        'value_name' => $val->value_name,
                        'additional_price' => (float) $val->additional_price,
                    ]);
            })
            ->values()
            ->all();

        $order = DB::transaction(function () use ($user, $conversation, $product, $estimation, $optionSummary, $quantity, $subtotal, $note) {
            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'order_type' => Order::TYPE_CATALOG,
                'status' => Order::STATUS_DRAFT,
                'subtotal_amount' => $subtotal,
                'total_amount' => $subtotal,
                'customer_note' => $note,
            ]);

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => (float) $product->price,
                'quantity' => $quantity,
                'personalization_summary' => $optionSummary,
                'add_ons_summary' => $estimation['add_ons']->all(),
                'personalization_total' => (float) $estimation['personalization_total'],
                'add_on_total' => (float) $estimation['add_on_total'],
                'subtotal' => $subtotal,
                'notes' => $note,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by_type' => 'user',
                'changed_by_id' => $user->id,
                'from_status' => null,
                'to_status' => Order::STATUS_DRAFT,
                'note' => 'Draft pesanan dibuat dari katalog produk.',
            ]);

            return $order;
        });

        $this->messaging->sendOrderSummary(
            $conversation,
            $order,
            ConversationMessage::SENDER_SYSTEM,
            null,
            'Produk "' . $product->name . '" dimasukkan ke draft pesanan ' . $order->order_code . '.'
        );

        return $order;
    }

    public function createCustomDraftOrder(User $user, Conversation $conversation, array $details): Order
    {
        $budget = isset($details['budget']) && is_numeric($details['budget']) ? max(0, (float) $details['budget']) : 0.0;
        $greetingCard = isset($details['greeting_card']) ? trim((string) $details['greeting_card']) : null;
        $specialNotes = isset($details['special_notes']) ? trim((string) $details['special_notes']) : null;

        $customDetails = [
            'flower_type' => trim((string) ($details['flower_type'] ?? '')),
            'color_theme' => trim((string) ($details['color_theme'] ?? '')),
            'size' => trim((string) ($details['size'] ?? '')),
            'budget' => $budget > 0 ? $budget : null,
            'greeting_card' => $greetingCard !== '' ? $greetingCard : null,
            'special_notes' => $specialNotes !== '' ? $specialNotes : null,
        ];

        $order = DB::transaction(function () use ($user, $conversation, $customDetails, $budget, $greetingCard, $specialNotes) {
            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'order_type' => Order::TYPE_CUSTOM,
                'status' => Order::STATUS_DRAFT,
                'subtotal_amount' => $budget,
                'total_amount' => $budget,
                'custom_details' => $customDetails,
                'greeting_card_message' => $greetingCard !== '' ? $greetingCard : null,
                'customer_note' => $specialNotes !== '' ? $specialNotes : null,
            ]);

            $title = 'Custom Bouquet (' . ($customDetails['flower_type'] ?: 'Pilihan bunga') . ')';
            $order->items()->create([
                'product_id' => null,
                'product_name' => Str::limit($title, 150),
                'unit_price' => $budget,
                'quantity' => 1,
                'personalization_summary' => array_filter([
                    $customDetails['color_theme'] ? ['option_name' => 'Warna', 'value_name' => $customDetails['color_theme'], 'additional_price' => 0] : null,
                    $customDetails['size'] ? ['option_name' => 'Ukuran', 'value_name' => $customDetails['size'], 'additional_price' => 0] : null,
                ]),
                'add_ons_summary' => [],
                'personalization_total' => 0,
                'add_on_total' => 0,
                'subtotal' => $budget,
                'notes' => $specialNotes !== '' ? $specialNotes : null,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by_type' => 'user',
                'changed_by_id' => $user->id,
                'from_status' => null,
                'to_status' => Order::STATUS_DRAFT,
                'note' => 'Draft pesanan custom bouquet dibuat melalui chat.',
            ]);

            return $order;
        });

        $this->messaging->sendOrderSummary(
            $conversation,
            $order,
            ConversationMessage::SENDER_SYSTEM,
            null,
            'Ringkasan custom bouquet ' . $order->order_code . ' siap ditinjau.'
        );

        return $order;
    }

    public function updateDraftOrder(Order $order, User $user, array $data): Order
    {
        if ($order->status !== Order::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan yang sudah dikonfirmasi tidak dapat diubah dari draft pelanggan.',
            ]);
        }

        DB::transaction(function () use ($order, $data) {
            if ($order->order_type === Order::TYPE_CATALOG) {
                $item = $order->items()->first();
                if ($item && isset($data['quantity'])) {
                    $qty = max(1, min(50, (int) $data['quantity']));
                    $unitFull = (float) $item->unit_price + (float) $item->personalization_total + (float) $item->add_on_total;
                    $newSubtotal = $unitFull * $qty;
                    $item->update([
                        'quantity' => $qty,
                        'subtotal' => $newSubtotal,
                        'notes' => $data['customer_note'] ?? $item->notes,
                    ]);
                    $order->subtotal_amount = $newSubtotal;
                    $order->total_amount = $newSubtotal;
                }
            }

            if (array_key_exists('customer_note', $data)) {
                $order->customer_note = $data['customer_note'];
            }
            if (array_key_exists('greeting_card_message', $data)) {
                $order->greeting_card_message = $data['greeting_card_message'];
            }
            if (array_key_exists('delivery_address', $data)) {
                $order->delivery_address = $data['delivery_address'];
            }

            $order->save();
        });

        $order->refresh();

        if ($order->conversation) {
            $this->messaging->sendOrderSummary(
                $order->conversation,
                $order,
                ConversationMessage::SENDER_SYSTEM,
                null,
                'Draft pesanan ' . $order->order_code . ' diperbarui oleh pelanggan.'
            );
        }

        return $order;
    }

    public function confirmByCustomer(Order $order, User $user): Order
    {
        if ($order->status !== Order::STATUS_DRAFT) {
            return $order;
        }

        DB::transaction(function () use ($order, $user) {
            $fromStatus = $order->status;
            $order->update([
                'status' => Order::STATUS_PENDING_OWNER,
                'customer_confirmed_at' => now(),
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by_type' => 'user',
                'changed_by_id' => $user->id,
                'from_status' => $fromStatus,
                'to_status' => Order::STATUS_PENDING_OWNER,
                'note' => 'Pelanggan menyetujui detail pesanan dan meneruskan ke owner.',
            ]);

            if ($order->conversation && $order->conversation->status === Conversation::STATUS_BOT_ACTIVE) {
                $order->conversation->update([
                    'status' => Conversation::STATUS_WAITING_OWNER,
                    'bot_state' => 'owner_handoff',
                ]);
            }
        });

        $order->refresh();

        if ($order->conversation) {
            $this->messaging->createMessage($order->conversation, [
                'sender_type' => ConversationMessage::SENDER_SYSTEM,
                'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
                'order_id' => $order->id,
                'body' => 'Pesanan ' . $order->order_code . ' telah dikonfirmasi pelanggan. Status: ' . $order->statusLabel() . '.',
                'metadata' => [
                    'order_id' => $order->id,
                    'order_code' => $order->order_code,
                    'status' => $order->status,
                    'status_label' => $order->statusLabel(),
                ],
            ]);
        }

        return $order;
    }

    public function updateStatusByOwner(Order $order, Admin $admin, string $newStatus, ?float $confirmedTotal = null, ?string $ownerNote = null): Order
    {
        $allowed = array_keys(Order::ownerManageableStatuses());
        if (!in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status pesanan tidak valid.']);
        }

        DB::transaction(function () use ($order, $admin, $newStatus, $confirmedTotal, $ownerNote) {
            $fromStatus = $order->status;
            $updates = ['status' => $newStatus];

            if ($confirmedTotal !== null && $confirmedTotal >= 0) {
                $updates['total_amount'] = $confirmedTotal;
            }
            if ($ownerNote !== null) {
                $updates['owner_note'] = $ownerNote;
            }
            if ($newStatus !== Order::STATUS_PENDING_OWNER && $newStatus !== Order::STATUS_CANCELLED && !$order->owner_confirmed_at) {
                $updates['owner_confirmed_at'] = now();
            }

            $order->update($updates);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'changed_by_type' => 'admin',
                'changed_by_id' => $admin->id,
                'from_status' => $fromStatus,
                'to_status' => $newStatus,
                'note' => $ownerNote ?: ('Status diperbarui owner menjadi ' . (Order::STATUS_LABELS[$newStatus] ?? $newStatus)),
            ]);
        });

        $order->refresh();

        if ($order->conversation) {
            $priceText = $confirmedTotal !== null
                ? ' Total dikonfirmasi: Rp ' . number_format((float) $order->total_amount, 0, ',', '.') . '.'
                : '';
            $noteText = $ownerNote ? ' Catatan owner: ' . $ownerNote : '';

            $this->messaging->createMessage($order->conversation, [
                'sender_type' => ConversationMessage::SENDER_SYSTEM,
                'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
                'order_id' => $order->id,
                'body' => 'Status pesanan ' . $order->order_code . ' diperbarui menjadi: ' . $order->statusLabel() . '.' . $priceText . $noteText,
                'metadata' => [
                    'order_id' => $order->id,
                    'order_code' => $order->order_code,
                    'status' => $order->status,
                    'status_label' => $order->statusLabel(),
                    'total_amount' => (float) $order->total_amount,
                ],
            ]);
        }

        return $order;
    }

    private function generateOrderCode(): string
    {
        $prefix = 'BLM-' . now()->format('Ym') . '-';
        $count = Order::where('order_code', 'like', $prefix . '%')->count() + 1;

        do {
            $code = $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $exists = Order::where('order_code', $code)->exists();
            $count++;
        } while ($exists);

        return $code;
    }
}
