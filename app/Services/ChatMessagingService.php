<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Order;
use App\Models\Product;
use App\Rules\SafeGoogleMapsUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatMessagingService
{
    public function createMessage(Conversation $conversation, array $attributes): ConversationMessage
    {
        return DB::transaction(function () use ($conversation, $attributes) {
            $senderType = $attributes['sender_type'];
            $messageType = $attributes['message_type'] ?? ConversationMessage::TYPE_TEXT;

            $message = $conversation->messages()->create([
                'sender_type' => $senderType,
                'sender_id' => $attributes['sender_id'] ?? null,
                'message_type' => $messageType,
                'body' => $attributes['body'] ?? null,
                'metadata' => $attributes['metadata'] ?? null,
                'attachment_path' => $attributes['attachment_path'] ?? null,
                'product_id' => $attributes['product_id'] ?? null,
                'order_id' => $attributes['order_id'] ?? null,
            ]);

            $preview = $this->buildPreview($message);

            $updates = [
                'last_message_at' => $message->created_at ?? now(),
                'last_message_preview' => $preview,
            ];

            if ($senderType === ConversationMessage::SENDER_CUSTOMER) {
                $updates['owner_unread_count'] = $conversation->owner_unread_count + 1;
            } elseif (in_array($senderType, [ConversationMessage::SENDER_OWNER, ConversationMessage::SENDER_ASSISTANT, ConversationMessage::SENDER_SYSTEM], true)) {
                $updates['customer_unread_count'] = $conversation->customer_unread_count + 1;
            }

            if ($senderType === ConversationMessage::SENDER_OWNER) {
                $updates['admin_id'] = $attributes['sender_id'] ?? $conversation->admin_id;
                if ($conversation->status !== Conversation::STATUS_RESOLVED) {
                    $updates['status'] = Conversation::STATUS_OWNER_ACTIVE;
                }
            }

            $conversation->update($updates);
            $conversation->refresh();

            return $message;
        });
    }

    public function buildMapsUrl(?string $address, ?string $mapsUrl): ?string
    {
        $mapsUrl = is_string($mapsUrl) ? trim($mapsUrl) : '';
        if ($mapsUrl !== '') {
            return SafeGoogleMapsUrl::isValidMapsUrl($mapsUrl) ? $mapsUrl : null;
        }

        $address = is_string($address) ? trim($address) : '';
        if ($address === '') {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($address);
    }

    public function sendProductCard(Conversation $conversation, Product $product, string $senderType, ?int $senderId = null, ?string $introText = null): ConversationMessage
    {
        $product->loadMissing('category');

        return $this->createMessage($conversation, [
            'sender_type' => $senderType,
            'sender_id' => $senderId,
            'message_type' => ConversationMessage::TYPE_PRODUCT_CARD,
            'body' => $introText,
            'product_id' => $product->id,
            'metadata' => [
                'product_id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => (float) $product->price,
                'description' => Str::limit((string) $product->description, 140),
                'category' => $product->category?->name ?? 'Buket',
                'is_available' => (bool) $product->is_available,
                'image_url' => $this->resolvePublicProductImageUrl($product->image_path),
                'detail_url' => route('catalog.show', $product->slug),
            ],
        ]);
    }

    public function sendOrderSummary(Conversation $conversation, Order $order, string $senderType = ConversationMessage::SENDER_SYSTEM, ?int $senderId = null, ?string $caption = null): ConversationMessage
    {
        $order->loadMissing('items');

        return $this->createMessage($conversation, [
            'sender_type' => $senderType,
            'sender_id' => $senderId,
            'message_type' => ConversationMessage::TYPE_ORDER_SUMMARY,
            'body' => $caption ?? ('Ringkasan pesanan ' . $order->order_code),
            'order_id' => $order->id,
            'metadata' => [
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'order_type' => $order->order_type,
                'status' => $order->status,
                'status_label' => $order->statusLabel(),
                'total_amount' => (float) $order->total_amount,
                'custom_details' => $order->custom_details,
                'greeting_card_message' => $order->greeting_card_message,
                'customer_note' => $order->customer_note,
                'items' => $order->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => (float) $item->subtotal,
                    'personalization_summary' => $item->personalization_summary ?? [],
                    'add_ons_summary' => $item->add_ons_summary ?? [],
                    'notes' => $item->notes,
                ])->values()->all(),
            ],
        ]);
    }

    public function markReadForCustomer(Conversation $conversation): void
    {
        $conversation->messages()
            ->where('sender_type', '!=', ConversationMessage::SENDER_CUSTOMER)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($conversation->customer_unread_count > 0) {
            $conversation->update(['customer_unread_count' => 0]);
        }
    }

    public function markReadForOwner(Conversation $conversation): void
    {
        $conversation->messages()
            ->where('sender_type', ConversationMessage::SENDER_CUSTOMER)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($conversation->owner_unread_count > 0) {
            $conversation->update(['owner_unread_count' => 0]);
        }
    }

    public function serializeMessage(ConversationMessage $message, string $viewerRole = 'customer'): array
    {
        $attachmentUrl = null;
        if ($message->attachment_path) {
            $attachmentUrl = $viewerRole === 'owner'
                ? route('admin.chat.attachment', [$message->conversation_id, $message->id])
                : route('chat.attachment', [$message->conversation_id, $message->id]);
        }

        return [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'sender_label' => match ($message->sender_type) {
                ConversationMessage::SENDER_CUSTOMER => 'Pelanggan',
                ConversationMessage::SENDER_OWNER => 'Owner BLOOMÉ',
                ConversationMessage::SENDER_ASSISTANT => 'Asisten BLOOMÉ',
                default => 'Sistem BLOOMÉ',
            },
            'message_type' => $message->message_type,
            'body' => $message->body,
            'metadata' => $message->metadata ?? [],
            'attachment_url' => $attachmentUrl,
            'product_id' => $message->product_id,
            'order_id' => $message->order_id,
            'read_at' => $message->read_at?->toIso8601String(),
            'time_label' => $message->created_at?->format('H:i') ?? '',
            'date_label' => $message->created_at?->format('d M Y') ?? '',
        ];
    }

    public function resolvePublicProductImageUrl(?string $imagePath): ?string
    {
        if (!is_string($imagePath) || trim($imagePath) === '') {
            return null;
        }

        $isStatic = str_starts_with($imagePath, 'demo/') || str_starts_with($imagePath, 'bloome/');
        if ($isStatic) {
            return is_file(public_path('images/' . $imagePath)) ? asset('images/' . $imagePath) : null;
        }

        return Storage::disk('public')->exists($imagePath)
            ? Storage::disk('public')->url($imagePath)
            : null;
    }

    private function buildPreview(ConversationMessage $message): string
    {
        return match ($message->message_type) {
            ConversationMessage::TYPE_IMAGE => Str::limit($message->body ?: 'Mengirim foto', 120),
            ConversationMessage::TYPE_LOCATION => Str::limit('Lokasi: ' . ($message->metadata['label'] ?? $message->metadata['address'] ?? 'Google Maps'), 120),
            ConversationMessage::TYPE_PRODUCT_CARD => Str::limit('Produk: ' . ($message->metadata['name'] ?? 'Buket BLOOMÉ'), 120),
            ConversationMessage::TYPE_ORDER_SUMMARY => Str::limit('Pesanan ' . ($message->metadata['order_code'] ?? ''), 120),
            ConversationMessage::TYPE_MENU => 'Menu layanan Asisten BLOOMÉ',
            default => Str::limit((string) ($message->body ?? ''), 120),
        };
    }
}
