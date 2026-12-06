@php
    $isOwner = ($role ?? 'customer') === 'owner';
    $metadata = is_array($message->metadata) ? $message->metadata : [];
    $senderClass = match ($message->sender_type) {
        \App\Models\ConversationMessage::SENDER_CUSTOMER => 'customer',
        \App\Models\ConversationMessage::SENDER_OWNER => 'owner',
        \App\Models\ConversationMessage::SENDER_ASSISTANT => 'assistant',
        default => 'system',
    };
    $senderLabel = match ($message->sender_type) {
        \App\Models\ConversationMessage::SENDER_CUSTOMER => $isOwner ? ($conversation->user->name ?? 'Pelanggan') : 'Kamu',
        \App\Models\ConversationMessage::SENDER_OWNER => 'Owner BLOOMÉ',
        \App\Models\ConversationMessage::SENDER_ASSISTANT => 'Asisten BLOOMÉ',
        default => 'Sistem BLOOMÉ',
    };
@endphp
<article class="chat-message chat-message--{{ $senderClass }}"
         data-message-id="{{ $message->id }}"
         data-message-type="{{ $message->message_type }}">
    <div class="chat-message-meta">
        <span class="chat-sender">{{ $senderLabel }}</span>
        <time datetime="{{ $message->created_at?->toIso8601String() }}">
            {{ $message->created_at?->format('d M Y, H:i') }}
        </time>
    </div>

    @if($message->message_type === \App\Models\ConversationMessage::TYPE_IMAGE && $message->attachment_path)
        <a class="chat-attachment"
           href="{{ $isOwner ? route('admin.chat.attachment', [$conversation, $message]) : route('chat.attachment', [$conversation, $message]) }}"
           target="_blank" rel="noopener noreferrer">
            <img src="{{ $isOwner ? route('admin.chat.attachment', [$conversation, $message]) : route('chat.attachment', [$conversation, $message]) }}"
                 alt="Lampiran foto dari {{ $senderLabel }}" loading="lazy">
            <span>Buka foto ukuran penuh</span>
        </a>
    @endif

    @if($message->body)
        <div class="chat-bubble">
            {!! nl2br(e($message->body)) !!}
        </div>
    @endif

    @if($message->message_type === \App\Models\ConversationMessage::TYPE_LOCATION)
        <div class="chat-location">
            <span class="chat-location-label">{{ $metadata['label'] ?? 'Lokasi Google Maps' }}</span>
            @if(!empty($metadata['address']))
                <p>{{ $metadata['address'] }}</p>
            @endif
            @if(!empty($metadata['maps_url']))
                <a class="button button-secondary chat-small-button"
                   href="{{ $metadata['maps_url'] }}"
                   target="_blank" rel="noopener noreferrer">Buka di Google Maps</a>
            @endif
        </div>
    @endif

    @if($message->message_type === \App\Models\ConversationMessage::TYPE_PRODUCT_CARD)
        @php
            $productMeta = $metadata;
        @endphp
        <div class="chat-product-card">
            @if(!empty($productMeta['image_url']))
                <img src="{{ $productMeta['image_url'] }}" alt="{{ $productMeta['name'] ?? 'Buket BLOOMÉ' }}" loading="lazy">
            @else
                <span class="chat-product-fallback">BLOOMÉ</span>
            @endif
            <div class="chat-product-body">
                <span class="chat-product-category">{{ $productMeta['category'] ?? 'Buket' }}</span>
                <strong>{{ $productMeta['name'] ?? 'Buket BLOOMÉ' }}</strong>
                @if(!empty($productMeta['description']))
                    <p>{{ $productMeta['description'] }}</p>
                @endif
                <span class="chat-product-price">
                    Rp {{ number_format((float) ($productMeta['price'] ?? 0), 0, ',', '.') }}
                </span>
                <div class="chat-product-actions">
                    @if(!empty($productMeta['detail_url']))
                        <a class="button button-secondary chat-small-button" href="{{ $productMeta['detail_url'] }}">Lihat Detail</a>
                    @endif
                    @unless($isOwner)
                        @if(!empty($productMeta['product_id']))
                            <form method="POST" action="{{ route('chat.pick_product', $conversation) }}" data-chat-ajax>
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $productMeta['product_id'] }}">
                                <button class="button chat-small-button" type="submit">Pilih Buket</button>
                            </form>
                        @endif
                    @endunless
                </div>
            </div>
        </div>
    @endif

    @if($message->message_type === \App\Models\ConversationMessage::TYPE_MENU && !empty($metadata['choices']))
        @unless($isOwner)
            <div class="chat-choices" aria-label="Pilihan menu Asisten BLOOMÉ">
                @foreach($metadata['choices'] as $choice)
                    @php
                        $action = $choice['action'] ?? '';
                        $label = $choice['label'] ?? ($choice['key'] ?? 'Pilih');
                        $key = $choice['key'] ?? '';
                    @endphp
                    @if($action === 'open_custom_modal')
                        <a class="button button-secondary chat-small-button" href="{{ route('custom.create') }}">{{ $label }}</a>
                    @else
                        <form method="POST" action="{{ route('chat.menu', $conversation) }}" data-chat-ajax>
                            @csrf
                            <input type="hidden" name="choice" value="{{ $key }}">
                            <button class="button button-secondary chat-small-button" type="submit">{{ $label }}</button>
                        </form>
                    @endif
                @endforeach
            </div>
        @endunless
    @endif

    @if($message->message_type === \App\Models\ConversationMessage::TYPE_ORDER_SUMMARY)
        @php
            $orderMeta = $metadata;
            $orderId = $message->order_id ?? ($orderMeta['order_id'] ?? null);
            $orderUrl = $orderId
                ? ($isOwner ? route('admin.orders.show', $orderId) : route('orders.show', $orderId))
                : null;
        @endphp
        <div class="chat-order-card">
            <div class="chat-order-head">
                <strong>{{ $orderMeta['order_code'] ?? 'Ringkasan pesanan' }}</strong>
                <span class="status status--{{ $orderMeta['status'] ?? 'draft' }}">{{ $orderMeta['status_label'] ?? 'Draft pesanan' }}</span>
            </div>
            @if(!empty($orderMeta['items']) && is_array($orderMeta['items']))
                <ul class="chat-order-items">
                    @foreach($orderMeta['items'] as $item)
                        <li>
                            <span>{{ $item['product_name'] ?? 'Item pesanan' }} × {{ $item['quantity'] ?? 1 }}</span>
                            <strong>Rp {{ number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') }}</strong>
                        </li>
                    @endforeach
                </ul>
            @elseif(!empty($orderMeta['custom_details']))
                <p class="chat-order-custom">
                    {{ $orderMeta['custom_details']['flower_type'] ?? 'Custom bouquet' }}
                    @if(!empty($orderMeta['custom_details']['color_theme']))
                        · {{ $orderMeta['custom_details']['color_theme'] }}
                    @endif
                    @if(!empty($orderMeta['custom_details']['size']))
                        · {{ $orderMeta['custom_details']['size'] }}
                    @endif
                </p>
            @endif
            <div class="chat-order-total">
                <span>Total</span>
                <strong>Rp {{ number_format((float) ($orderMeta['total_amount'] ?? 0), 0, ',', '.') }}</strong>
            </div>
            <div class="chat-product-actions">
                @if($orderUrl)
                    <a class="button button-secondary chat-small-button" href="{{ $orderUrl }}">Lihat Pesanan</a>
                @endif
                @unless($isOwner)
                    @if(($orderMeta['status'] ?? null) === \App\Models\Order::STATUS_DRAFT && $orderId)
                        <form method="POST" action="{{ route('orders.confirm', $orderId) }}">
                            @csrf
                            <button class="button chat-small-button" type="submit">Konfirmasi Pesanan</button>
                        </form>
                    @endif
                @endunless
            </div>
        </div>
    @endif
</article>
