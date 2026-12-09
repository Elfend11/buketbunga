<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPriceRevision;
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
        if (!$product->is_available || !$product->price_confirmed) {
            throw ValidationException::withMessages([
                'product' => 'Harga dan ketersediaan produk belum dikonfirmasi.',
            ]);
        }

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
                'product_image_path' => $product->image_path,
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
        $catalogReference = is_array($details['catalog_reference_details'] ?? null)
            ? $details['catalog_reference_details']
            : [];
        $neededDate = isset($details['needed_date']) ? trim((string) $details['needed_date']) : null;
        $wrappingRequest = isset($details['wrapping_request']) ? trim((string) $details['wrapping_request']) : null;
        $referenceImagePath = $details['reference_image_path'] ?? null;
        $referenceImageName = $details['reference_image_name'] ?? null;

        $customDetails = [
            'customer_name' => trim((string) ($details['customer_name'] ?? $user->name)),
            'flower_type' => trim((string) ($details['flower_type'] ?? '')),
            'color_theme' => trim((string) ($details['color_theme'] ?? '')),
            'size' => trim((string) ($details['size'] ?? '')),
            'budget' => $budget > 0 ? $budget : null,
            'occasion' => trim((string) ($details['occasion'] ?? '')),
            'needed_date' => $neededDate !== '' ? $neededDate : null,
            'wrapping_request' => $wrappingRequest !== '' ? $wrappingRequest : null,
            'greeting_card' => $greetingCard !== '' ? $greetingCard : null,
            'special_notes' => $specialNotes !== '' ? $specialNotes : null,
            'reference_product' => $catalogReference['reference_product'] ?? null,
            'catalog_options' => $catalogReference['catalog_options'] ?? null,
            'reference_price_breakdown' => $catalogReference['reference_price_breakdown'] ?? null,
            'reference_estimated_total' => $catalogReference['reference_estimated_total'] ?? null,
            'reference_price_note' => $catalogReference['reference_price_note'] ?? null,
            'reference_image_name' => $referenceImageName,
        ];

        return DB::transaction(function () use (
            $user,
            $conversation,
            $customDetails,
            $budget,
            $greetingCard,
            $specialNotes,
            $referenceImagePath
        ) {
            $order = Order::create([
                'order_code' => $this->generateOrderCode(),
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'order_type' => Order::TYPE_CUSTOM,
                'status' => Order::STATUS_DRAFT,
                'subtotal_amount' => 0,
                'total_amount' => 0,
                'custom_details' => $customDetails,
                'greeting_card_message' => $greetingCard !== '' ? $greetingCard : null,
                'customer_note' => $specialNotes !== '' ? $specialNotes : null,
            ]);

            $title = 'Custom Bouquet (' . ($customDetails['flower_type'] ?: 'Pilihan bunga') . ')';
            $order->items()->create([
                'product_id' => null,
                'product_name' => Str::limit($title, 150),
                'unit_price' => 0,
                'quantity' => 1,
                'personalization_summary' => array_filter([
                    $customDetails['color_theme'] ? ['option_name' => 'Warna', 'value_name' => $customDetails['color_theme'], 'additional_price' => 0] : null,
                    $customDetails['size'] ? ['option_name' => 'Ukuran', 'value_name' => $customDetails['size'], 'additional_price' => 0] : null,
                ]),
                'add_ons_summary' => [],
                'personalization_total' => 0,
                'add_on_total' => 0,
                'subtotal' => 0,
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

            $referenceImageMessage = null;
            if ($referenceImagePath) {
                $referenceImageMessage = $this->messaging->createMessage($conversation, [
                    'sender_type' => ConversationMessage::SENDER_CUSTOMER,
                    'sender_id' => $user->id,
                    'message_type' => ConversationMessage::TYPE_IMAGE,
                    'body' => 'Foto referensi custom bouquet',
                    'attachment_path' => $referenceImagePath,
                ]);
                $customDetails = $order->custom_details ?? [];
                $customDetails['reference_image_message_id'] = $referenceImageMessage->id;
                $order->update(['custom_details' => $customDetails]);
            }

            $this->messaging->sendOrderSummary(
                $conversation,
                $order,
                ConversationMessage::SENDER_SYSTEM,
                null,
                'Ringkasan custom bouquet ' . $order->order_code . ' siap ditinjau.',
                $referenceImageMessage
            );

            return $order;
        });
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
            if (array_key_exists('delivery_city', $data)) {
                $city = trim((string) $data['delivery_city']);
                $order->delivery_city = $city !== '' ? $city : null;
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

    public function confirmByCustomer(Order $order, User $user, ?string $quoteActionToken = null): Order
    {
        if ((int) $order->user_id !== (int) $user->id) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan ini tidak dapat dikonfirmasi oleh akun tersebut.',
            ]);
        }

        if ($order->quote_sent_at && !$this->matchesQuoteActionToken($order, $quoteActionToken)) {
            throw ValidationException::withMessages([
                'order' => 'Penawaran telah berubah. Muat ulang halaman untuk meninjau penawaran terbaru.',
            ]);
        }

        if ($order->status === Order::STATUS_AWAITING_PAYMENT && $order->quote_accepted_at) {
            return $order;
        }

        if ($order->status === Order::STATUS_ACCEPTED
            && $order->owner_accepted_at
            && !$order->customer_confirmed_at) {
            $confirmed = DB::transaction(function () use ($order, $user) {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

                if ($lockedOrder->status !== Order::STATUS_ACCEPTED
                    || !$lockedOrder->owner_accepted_at
                    || $lockedOrder->customer_confirmed_at) {
                    return false;
                }

                $lockedOrder->update(['customer_confirmed_at' => now()]);

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'changed_by_type' => 'user',
                    'changed_by_id' => $user->id,
                    'from_status' => Order::STATUS_ACCEPTED,
                    'to_status' => Order::STATUS_ACCEPTED,
                    'note' => 'Pelanggan mengonfirmasi detail pesanan setelah diterima owner.',
                ]);

                return true;
            });

            $order->refresh();

            if ($confirmed && $order->conversation) {
                $this->messaging->createMessage($order->conversation, [
                    'sender_type' => ConversationMessage::SENDER_SYSTEM,
                    'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
                    'order_id' => $order->id,
                    'body' => 'Pelanggan mengonfirmasi detail pesanan ' . $order->order_code . '. Owner dapat menyiapkan penawaran harga.',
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

        if ($order->status === Order::STATUS_AWAITING_CUSTOMER_APPROVAL && $order->quote_sent_at) {
            $accepted = DB::transaction(function () use ($order, $user, $quoteActionToken) {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
                if (!$this->matchesQuoteActionToken($lockedOrder, $quoteActionToken)) {
                    throw ValidationException::withMessages([
                        'order' => 'Penawaran telah berubah. Muat ulang halaman untuk meninjau penawaran terbaru.',
                    ]);
                }
                if ($lockedOrder->status === Order::STATUS_AWAITING_PAYMENT && $lockedOrder->quote_accepted_at) {
                    return false;
                }
                if ($lockedOrder->status !== Order::STATUS_AWAITING_CUSTOMER_APPROVAL || !$lockedOrder->quote_sent_at) {
                    throw ValidationException::withMessages([
                        'order' => 'Penawaran ini sudah tidak menunggu persetujuan.',
                    ]);
                }

                $fromStatus = $lockedOrder->status;
                $snapshot = $lockedOrder->quote_snapshot ?? [];
                $snapshot['status'] = 'accepted';
                $snapshot['accepted_at'] = now()->toIso8601String();

                $lockedOrder->update([
                    'status' => Order::STATUS_AWAITING_PAYMENT,
                    'quote_snapshot' => $snapshot,
                    'quote_accepted_at' => now(),
                ]);

                OrderStatusHistory::create([
                    'order_id' => $lockedOrder->id,
                    'changed_by_type' => 'user',
                    'changed_by_id' => $user->id,
                    'from_status' => $fromStatus,
                    'to_status' => Order::STATUS_AWAITING_PAYMENT,
                    'note' => 'Pelanggan menyetujui penawaran harga owner.',
                ]);

                return true;
            });

            $order->refresh();
            if ($accepted && $order->conversation) {
                $this->messaging->createMessage($order->conversation, [
                    'sender_type' => ConversationMessage::SENDER_SYSTEM,
                    'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
                    'order_id' => $order->id,
                    'body' => 'Pelanggan menyetujui penawaran ' . $order->order_code . '. Status pesanan: ' . $order->statusLabel() . '.',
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

        if ($order->status !== Order::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan ini tidak sedang menunggu konfirmasi customer.',
            ]);
        }

        $submitted = DB::transaction(function () use ($order, $user) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== Order::STATUS_DRAFT) {
                return false;
            }

            $fromStatus = $lockedOrder->status;
            $lockedOrder->update([
                'status' => Order::STATUS_PENDING_OWNER,
                'customer_confirmed_at' => now(),
            ]);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'changed_by_type' => 'user',
                'changed_by_id' => $user->id,
                'from_status' => $fromStatus,
                'to_status' => Order::STATUS_PENDING_OWNER,
                'note' => 'Pelanggan menyetujui detail pesanan dan meneruskan ke owner.',
            ]);

            if ($lockedOrder->conversation && $lockedOrder->conversation->status === Conversation::STATUS_BOT_ACTIVE) {
                $lockedOrder->conversation->update([
                    'status' => Conversation::STATUS_WAITING_OWNER,
                    'bot_state' => 'owner_handoff',
                ]);
            }

            return true;
        });

        $order->refresh();

        if ($submitted && $order->conversation) {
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

    public function requestQuoteRevision(
        Order $order,
        User $user,
        string $note,
        ?string $quoteActionToken = null
    ): Order
    {
        if ((int) $order->user_id !== (int) $user->id
            || $order->status !== Order::STATUS_AWAITING_CUSTOMER_APPROVAL
            || !$order->quote_sent_at
            || !$this->matchesQuoteActionToken($order, $quoteActionToken)) {
            throw ValidationException::withMessages([
                'order' => 'Penawaran ini sudah berubah atau tidak dapat diminta revisi. Muat ulang halaman.',
            ]);
        }

        DB::transaction(function () use ($order, $user, $note, $quoteActionToken) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== Order::STATUS_AWAITING_CUSTOMER_APPROVAL
                || !$lockedOrder->quote_sent_at
                || !$this->matchesQuoteActionToken($lockedOrder, $quoteActionToken)) {
                throw ValidationException::withMessages([
                    'order' => 'Penawaran ini sudah berubah atau tidak dapat diminta revisi. Muat ulang halaman.',
                ]);
            }

            $fromStatus = $lockedOrder->status;
            $lockedOrder->update([
                'status' => Order::STATUS_PENDING_OWNER,
                'quote_revision_requested_at' => now(),
            ]);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'changed_by_type' => 'user',
                'changed_by_id' => $user->id,
                'from_status' => $fromStatus,
                'to_status' => Order::STATUS_PENDING_OWNER,
                'note' => 'Pelanggan meminta revisi penawaran: ' . $note,
            ]);
        });

        $order->refresh();
        if ($order->conversation) {
            $this->messaging->createMessage($order->conversation, [
                'sender_type' => ConversationMessage::SENDER_CUSTOMER,
                'sender_id' => $user->id,
                'message_type' => ConversationMessage::TYPE_TEXT,
                'body' => 'Permintaan revisi penawaran ' . $order->order_code . ': ' . $note,
                'order_id' => $order->id,
            ]);
        }

        return $order;
    }

    public function sendQuoteByOwner(
        Order $order,
        Admin $admin,
        float $customFee,
        ?string $customFeeLabel,
        ?string $ownerNote = null,
        ?float $finalTotal = null
    ): Order {
        $order->loadMissing(['items.product.category']);
        $items = $order->items;
        $baseSubtotal = $order->order_type === Order::TYPE_CUSTOM
            ? 0.0
            : round((float) $items->sum(fn (OrderItem $item) => (float) $item->subtotal), 2);

        if ($order->order_type === Order::TYPE_CATALOG && $items->isEmpty()) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan katalog tidak memiliki item yang dapat ditawarkan.',
            ]);
        }

        if ($order->order_type === Order::TYPE_CATALOG) {
            foreach ($items as $item) {
                if (!$item->product
                    || !$item->product->is_available
                    || !$item->product->price_confirmed
                    || !$item->product->category?->is_active) {
                    throw ValidationException::withMessages([
                        'order' => 'Produk katalog tidak tersedia atau belum terkonfirmasi. Hubungi customer untuk alternatif sebelum mengirim penawaran.',
                    ]);
                }
            }
        }

        $savedFinalTotal = !$order->quote_revision_requested_at
            && $order->final_price_confirmed_at
            && (float) $order->total_amount > 0
            ? round((float) $order->total_amount, 2)
            : null;
        $requestedFinalTotal = $finalTotal !== null ? round($finalTotal, 2) : null;
        $total = $requestedFinalTotal ?? $savedFinalTotal ?? round($baseSubtotal + $customFee, 2);

        if ($total <= 0) {
            throw ValidationException::withMessages([
                'custom_fee' => 'Total penawaran harus lebih dari Rp 0.',
            ]);
        }

        $usesFinalTotal = $requestedFinalTotal !== null || $savedFinalTotal !== null;
        if ($usesFinalTotal) {
            $customFee = round($total - $baseSubtotal, 2);
        }

        if ($usesFinalTotal && round($customFee, 2) != 0.0 && trim((string) $customFeeLabel) === '') {
            $customFeeLabel = 'Penyesuaian harga final owner';
        }

        if (round($customFee, 2) != 0.0 && trim((string) $customFeeLabel) === '') {
            throw ValidationException::withMessages([
                'custom_fee_label' => 'Jelaskan biaya custom atau penyesuaian sebelum mengirim penawaran.',
            ]);
        }

        $quoteAt = now();
        $quoteSnapshot = [
            'quote_id' => (string) Str::uuid(),
            'currency' => 'IDR',
            'status' => 'awaiting_customer_approval',
            'sent_at' => $quoteAt->toIso8601String(),
            'items' => $items->map(fn (OrderItem $item) => [
                'product_name' => $item->product_name,
                'product_image_path' => $item->product_image_path ?: $item->product?->image_path,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'personalization_total' => (float) $item->personalization_total,
                'add_on_total' => (float) $item->add_on_total,
                'subtotal' => (float) $item->subtotal,
                'personalization_summary' => $item->personalization_summary ?? [],
                'add_ons_summary' => $item->add_ons_summary ?? [],
                'notes' => $item->notes,
            ])->values()->all(),
            'base_subtotal' => $baseSubtotal,
            'custom_fee' => round($customFee, 2),
            'custom_fee_label' => round($customFee, 2) != 0.0 ? trim((string) $customFeeLabel) : null,
            'delivery_fee' => null,
            'delivery_fee_label' => 'Menunggu konfirmasi',
            'total_amount' => $total,
            'owner_note' => $ownerNote,
        ];

        DB::transaction(function () use ($order, $admin, $baseSubtotal, $total, $ownerNote, $quoteSnapshot, $quoteAt): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (!in_array($lockedOrder->status, [Order::STATUS_PENDING_OWNER, Order::STATUS_ACCEPTED], true)
                || !$lockedOrder->customer_confirmed_at) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan harus diterima/dikirim customer untuk ditinjau sebelum owner mengirim penawaran.',
                ]);
            }

            $fromStatus = $lockedOrder->status;
            $previousTotal = round((float) $lockedOrder->total_amount, 2);

            $lockedOrder->update([
                'status' => Order::STATUS_AWAITING_CUSTOMER_APPROVAL,
                'subtotal_amount' => $baseSubtotal,
                'total_amount' => $total,
                'quote_snapshot' => $quoteSnapshot,
                'quote_sent_at' => $quoteAt,
                'quote_revision_requested_at' => null,
                'owner_confirmed_at' => $quoteAt,
                'owner_accepted_at' => $lockedOrder->owner_accepted_at ?? $quoteAt,
                'final_price_confirmed_at' => $quoteAt,
                'owner_note' => $ownerNote,
            ]);

            if ($previousTotal !== round($total, 2)) {
                OrderPriceRevision::create([
                    'order_id' => $lockedOrder->id,
                    'changed_by_type' => 'admin',
                    'changed_by_id' => $admin->id,
                    'previous_total' => $previousTotal,
                    'new_total' => $total,
                    'note' => $ownerNote ?: 'Harga final ditetapkan saat penawaran dikirim.',
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'changed_by_type' => 'admin',
                'changed_by_id' => $admin->id,
                'from_status' => $fromStatus,
                'to_status' => Order::STATUS_AWAITING_CUSTOMER_APPROVAL,
                'note' => 'Owner mengirim penawaran harga untuk persetujuan customer.',
            ]);
        });

        $order->refresh();
        if ($order->conversation) {
            $this->messaging->sendOrderSummary(
                $order->conversation,
                $order,
                ConversationMessage::SENDER_OWNER,
                $admin->id,
                'Penawaran ' . $order->order_code . ' siap ditinjau. Silakan setujui atau minta revisi.'
            );
        }

        return $order;
    }

    public function updateFinalPriceByOwner(
        Order $order,
        Admin $admin,
        float $finalTotal,
        ?string $ownerNote = null
    ): Order {
        if ($finalTotal <= 0) {
            throw ValidationException::withMessages([
                'final_total' => 'Harga final harus lebih dari Rp 0.',
            ]);
        }

        DB::transaction(function () use ($order, $admin, $finalTotal, $ownerNote): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (!in_array($lockedOrder->status, [Order::STATUS_PENDING_OWNER, Order::STATUS_ACCEPTED], true)) {
                throw ValidationException::withMessages([
                    'final_total' => 'Harga final hanya dapat diubah sebelum penawaran dikirim.',
                ]);
            }

            if ($lockedOrder->quote_sent_at && !$lockedOrder->quote_accepted_at) {
                throw ValidationException::withMessages([
                    'final_total' => 'Penawaran sudah dikirim. Gunakan revisi penawaran untuk mengubah harga.',
                ]);
            }

            $previousTotal = round((float) $lockedOrder->total_amount, 2);
            if ($previousTotal === round($finalTotal, 2)) {
                return;
            }

            $lockedOrder->update([
                'total_amount' => round($finalTotal, 2),
                'final_price_confirmed_at' => now(),
                'owner_note' => $ownerNote ?? $lockedOrder->owner_note,
            ]);

            OrderPriceRevision::create([
                'order_id' => $lockedOrder->id,
                'changed_by_type' => 'admin',
                'changed_by_id' => $admin->id,
                'previous_total' => $previousTotal,
                'new_total' => round($finalTotal, 2),
                'note' => $ownerNote ?: 'Harga final pesanan disesuaikan owner.',
            ]);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'changed_by_type' => 'admin',
                'changed_by_id' => $admin->id,
                'from_status' => $lockedOrder->status,
                'to_status' => $lockedOrder->status,
                'note' => 'Harga final pesanan disimpan: Rp ' . number_format($finalTotal, 0, ',', '.') . '.',
            ]);
        });

        return $order->refresh();
    }

    public function updateStatusByOwner(Order $order, Admin $admin, string $newStatus, ?string $ownerNote = null): Order
    {
        $allowed = array_keys(Order::ownerManageableStatuses());
        if (!in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status pesanan tidak valid.']);
        }

        if ($order->quote_sent_at && !$order->quote_accepted_at
            && !in_array($newStatus, [Order::STATUS_CANCELLED, Order::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Pesanan tidak dapat diproses sebelum customer menyetujui penawaran.',
            ]);
        }
        if (!array_key_exists($newStatus, $order->availableOwnerStatuses())) {
            throw ValidationException::withMessages([
                'status' => 'Perubahan tahap pesanan tidak sesuai urutan workflow.',
            ]);
        }

        DB::transaction(function () use ($order, $admin, $newStatus, $ownerNote) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->quote_sent_at && !$lockedOrder->quote_accepted_at
                && !in_array($newStatus, [Order::STATUS_CANCELLED, Order::STATUS_REJECTED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pesanan tidak dapat diproses sebelum customer menyetujui penawaran.',
                ]);
            }
            if (!array_key_exists($newStatus, $lockedOrder->availableOwnerStatuses())) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan tahap pesanan tidak sesuai urutan workflow.',
                ]);
            }
            $fromStatus = $lockedOrder->status;
            $updates = ['status' => $newStatus];

            if ($ownerNote !== null) {
                $updates['owner_note'] = $ownerNote;
            }
            if ($newStatus === Order::STATUS_CANCELLED
                && $lockedOrder->quote_sent_at
                && !$lockedOrder->quote_accepted_at) {
                $quoteSnapshot = $lockedOrder->quote_snapshot ?? [];
                $quoteSnapshot['status'] = 'cancelled';
                $quoteSnapshot['cancelled_at'] = now()->toIso8601String();
                $updates['quote_snapshot'] = $quoteSnapshot;
            }
            if ($newStatus !== Order::STATUS_CANCELLED && !$lockedOrder->owner_confirmed_at) {
                $updates['owner_confirmed_at'] = now();
            }

            $lockedOrder->update($updates);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'changed_by_type' => 'admin',
                'changed_by_id' => $admin->id,
                'from_status' => $fromStatus,
                'to_status' => $newStatus,
                'note' => $ownerNote ?: ('Status diperbarui owner menjadi ' . (Order::STATUS_LABELS[$newStatus] ?? $newStatus)),
            ]);
        });

        $order->refresh();

        if ($order->conversation) {
            $noteText = $ownerNote ? ' Catatan owner: ' . $ownerNote : '';

            $this->messaging->createMessage($order->conversation, [
                'sender_type' => ConversationMessage::SENDER_SYSTEM,
                'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
                'order_id' => $order->id,
                'body' => 'Status pesanan ' . $order->order_code . ' diperbarui menjadi: ' . $order->statusLabel() . '.' . $noteText,
                'metadata' => [
                    'order_id' => $order->id,
                    'order_code' => $order->order_code,
                    'status' => $order->status,
                    'status_label' => $order->statusLabel(),
                    'total_amount' => (float) $order->total_amount,
                    'price_status' => $order->priceStatusLabel(),
                ],
            ]);
        }

        return $order;
    }

    public function recordOwnerDecision(Order $order, Admin $admin, string $action, ?string $ownerNote = null): Order
    {
        if (!in_array($action, ['accepted', 'rejected'], true)) {
            throw ValidationException::withMessages(['action' => 'Keputusan owner tidak valid.']);
        }

        $decisionAt = now();
        $targetStatus = $action === 'accepted' ? Order::STATUS_ACCEPTED : Order::STATUS_REJECTED;

        DB::transaction(function () use ($order, $admin, $action, $ownerNote, $decisionAt, $targetStatus): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (!in_array($lockedOrder->status, [Order::STATUS_DRAFT, Order::STATUS_PENDING_OWNER], true)) {
                throw ValidationException::withMessages([
                    'action' => 'Pesanan ini sudah diputuskan atau tidak berada pada tahap yang dapat diputuskan owner.',
                ]);
            }

            if ($lockedOrder->hasOwnerDecision()) {
                throw ValidationException::withMessages([
                    'action' => 'Keputusan owner untuk pesanan ini sudah tercatat dan tidak dapat diubah.',
                ]);
            }

            $fromStatus = $lockedOrder->status;
            $updates = [
                'status' => $targetStatus,
                'owner_note' => $ownerNote ?? $lockedOrder->owner_note,
            ];

            if ($action === 'accepted') {
                $updates['owner_accepted_at'] = $decisionAt;
            } else {
                $updates['owner_rejected_at'] = $decisionAt;
                $updates['rejection_reason'] = $ownerNote;
                if ($lockedOrder->quote_sent_at) {
                    $snapshot = $lockedOrder->quote_snapshot ?? [];
                    $snapshot['status'] = 'rejected';
                    $snapshot['rejected_at'] = $decisionAt->toIso8601String();
                    $updates['quote_snapshot'] = $snapshot;
                }
            }

            $lockedOrder->update($updates);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'changed_by_type' => 'admin',
                'changed_by_id' => $admin->id,
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'note' => $ownerNote ?: ($action === 'accepted'
                    ? 'Owner menerima pesanan.'
                    : 'Owner menolak pesanan.'),
            ]);
        });

        $order->refresh();
        if ($order->conversation) {
            $message = $action === 'accepted'
                ? 'Owner menerima pesanan ' . $order->order_code . '. Pesanan dapat dilanjutkan ke penawaran harga dan tahap Sedang Dibuat.'
                : 'Owner menolak pesanan ' . $order->order_code . '.';

            if ($ownerNote) {
                $message .= ' Catatan owner: ' . $ownerNote;
            }

            $this->messaging->createMessage($order->conversation, [
                'sender_type' => ConversationMessage::SENDER_SYSTEM,
                'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
                'order_id' => $order->id,
                'body' => $message,
                'metadata' => [
                    'order_id' => $order->id,
                    'order_code' => $order->order_code,
                    'status' => $order->status,
                    'status_label' => $order->statusLabel(),
                    'owner_decision' => $action,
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

    private function matchesQuoteActionToken(Order $order, ?string $quoteActionToken): bool
    {
        $currentToken = $order->quoteActionToken();

        return is_string($quoteActionToken)
            && is_string($currentToken)
            && hash_equals($currentToken, $quoteActionToken);
    }
}
