@php
    $isOwner = ($role ?? 'customer') === 'owner';
    $metadataSource = $messageMetadata ?? $message->metadata;
    $metadata = is_array($metadataSource) ? $metadataSource : [];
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
            $productAvailable = ($productMeta['is_available'] ?? false) === true;
        @endphp
        <div class="chat-product-card">
            @if($productAvailable && !empty($productMeta['image_url']))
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
                @if($productAvailable)
                    <span class="chat-product-availability">{{ $productMeta['availability_label'] ?? 'Tersedia di katalog' }}</span>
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
                @else
                    <span class="chat-product-availability is-unavailable">
                        {{ $productMeta['availability_label'] ?? 'Tidak tersedia di katalog saat ini' }}
                    </span>
                @endif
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
            $quoteSnapshot = is_array($orderMeta['quote_snapshot'] ?? null) ? $orderMeta['quote_snapshot'] : [];
            $isCustomOrder = ($orderMeta['order_type'] ?? null) === \App\Models\Order::TYPE_CUSTOM;
            $hasQuote = isset($quoteSnapshot['total_amount']);
            $hasLegacyPrice = !empty($orderMeta['owner_confirmed_at']) && !$hasQuote;
            $orderUrl = $orderId
                ? ($isOwner ? route('admin.orders.show', $orderId) : route('orders.show', $orderId))
                : null;
        @endphp
        <div class="chat-order-card">
            <div class="chat-order-head">
                <strong>{{ $orderMeta['order_code'] ?? 'Ringkasan pesanan' }}</strong>
                <span class="status status--{{ $orderMeta['status'] ?? 'draft' }}">{{ $orderMeta['status_label'] ?? 'Draft pesanan' }}</span>
            </div>
            @if(!empty($orderMeta['custom_details']))
                <dl class="chat-order-custom-details">
                    @foreach([
                        'customer_name' => 'Nama pemesan',
                        'flower_type' => 'Jenis bunga',
                        'reference_product' => 'Referensi katalog',
                        'catalog_options' => 'Opsi katalog',
                        'catalog_add_ons' => 'Add-on katalog',
                        'reference_price_breakdown' => 'Rincian harga acuan',
                        'reference_estimated_total' => 'Estimasi katalog',
                        'reference_price_note' => 'Catatan harga',
                        'reference_image_name' => 'Foto referensi',
                        'color_theme' => 'Tema warna',
                        'size' => 'Ukuran',
                        'budget' => 'Budget pelanggan (estimasi)',
                        'occasion' => 'Momen',
                        'needed_date' => 'Tanggal dibutuhkan',
                        'wrapping_request' => 'Wrapping/finishing',
                        'greeting_card' => 'Kartu ucapan',
                        'special_notes' => 'Catatan khusus',
                    ] as $key => $label)
                        @if(!empty($orderMeta['custom_details'][$key]))
                            <div><dt>{{ $label }}</dt><dd>{{ $orderMeta['custom_details'][$key] }}</dd></div>
                        @endif
                    @endforeach
                </dl>
                @if(!empty($orderMeta['custom_details']['reference_image_message_id']))
                    @php
                        $referenceImageRoute = $isOwner ? 'admin.chat.attachment' : 'chat.attachment';
                        $referenceImageUrl = route($referenceImageRoute, [
                            $conversation,
                            $orderMeta['custom_details']['reference_image_message_id'],
                        ]);
                    @endphp
                    <a class="chat-order-reference-image"
                       href="{{ $referenceImageUrl }}"
                       target="_blank" rel="noopener noreferrer">
                        <img src="{{ $referenceImageUrl }}" alt="Foto referensi custom bouquet" loading="lazy">
                        <span>Lihat foto referensi</span>
                    </a>
                @endif
            @elseif(!empty($orderMeta['items']) && is_array($orderMeta['items']))
                <ul class="chat-order-items">
                    @foreach($orderMeta['items'] as $item)
                        <li>
                            <span>{{ $item['product_name'] ?? 'Item pesanan' }} × {{ $item['quantity'] ?? 1 }}</span>
                            <strong>
                                @if($isCustomOrder)
                                    Menunggu penawaran
                                @else
                                    Rp {{ number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') }}
                                @endif
                            </strong>
                            @if(!empty($item['personalization_summary']))
                                <small>
                                    @foreach($item['personalization_summary'] as $personalization)
                                        {{ $personalization['option_name'] ?? 'Opsi' }}: {{ $personalization['value_name'] ?? '-' }}@if(!$loop->last), @endif
                                    @endforeach
                                </small>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="chat-order-total">
                @if($hasQuote)
                    <span>Total penawaran · {{ $orderMeta['price_status'] ?? 'Menunggu persetujuan customer' }}</span>
                    <strong>Rp {{ number_format((float) ($quoteSnapshot['total_amount'] ?? $orderMeta['total_amount'] ?? 0), 0, ',', '.') }}</strong>
                @elseif($hasLegacyPrice)
                    <span>Total pesanan lama · {{ $orderMeta['price_status'] ?? 'Harga tercatat' }}</span>
                    <strong>Rp {{ number_format((float) ($orderMeta['total_amount'] ?? 0), 0, ',', '.') }}</strong>
                @elseif($isCustomOrder)
                    <span>Estimasi budget</span>
                    <strong>
                        @if((float) ($orderMeta['custom_details']['budget'] ?? 0) > 0)
                            Rp {{ number_format((float) $orderMeta['custom_details']['budget'], 0, ',', '.') }}
                        @else
                            Belum ditentukan
                        @endif
                    </strong>
                @else
                    <span>Estimasi katalog · belum menjadi penawaran final</span>
                    <strong>Rp {{ number_format((float) ($orderMeta['total_amount'] ?? 0), 0, ',', '.') }}</strong>
                @endif
            </div>
            @if($hasQuote)
                <div class="chat-order-quote-breakdown">
                    @unless($isCustomOrder)
                        <span>Subtotal produk: Rp {{ number_format((float) ($quoteSnapshot['base_subtotal'] ?? 0), 0, ',', '.') }}</span>
                    @endunless
                    @if((float) ($quoteSnapshot['custom_fee'] ?? 0) > 0)
                        <span>{{ $quoteSnapshot['custom_fee_label'] ?? 'Biaya custom/penyesuaian' }}: Rp {{ number_format((float) $quoteSnapshot['custom_fee'], 0, ',', '.') }}</span>
                    @endif
                    <span>Biaya pengiriman: Menunggu konfirmasi</span>
                </div>
                @if(!empty($quoteSnapshot['owner_note']))
                    <p class="chat-order-budget-note">{{ $quoteSnapshot['owner_note'] }}</p>
                @endif
            @elseif($isCustomOrder)
                <p class="chat-order-budget-note">Budget ini hanya acuan. Harga final dikonfirmasi owner sebelum pesanan diproses.</p>
            @endif
            <div class="chat-product-actions">
                @if($orderUrl)
                    <a class="button button-secondary chat-small-button" href="{{ $orderUrl }}">Lihat Pesanan</a>
                @endif
                @unless($isOwner)
                    @if(($orderMeta['status'] ?? null) === \App\Models\Order::STATUS_DRAFT && $orderId)
                        <form method="POST" action="{{ route('orders.confirm', $orderId) }}">
                            @csrf
                            <button class="button chat-small-button" type="submit">Kirim Draft ke Owner</button>
                        </form>
                    @endif
                    @if(($orderMeta['status'] ?? null) === \App\Models\Order::STATUS_AWAITING_CUSTOMER_APPROVAL && $hasQuote && $orderId)
                        <form method="POST" action="{{ route('orders.confirm', $orderId) }}">
                            @csrf
                            <input type="hidden" name="quote_action_token" value="{{ $orderMeta['quote_action_token'] ?? $quoteSnapshot['quote_id'] ?? '' }}">
                            <button class="button chat-small-button" type="submit">Setujui Penawaran</button>
                        </form>
                        <details class="chat-order-revision">
                            <summary class="button button-secondary chat-small-button">Minta Revisi</summary>
                            <form method="POST" action="{{ route('orders.revision', $orderId) }}">
                                @csrf
                                <input type="hidden" name="quote_action_token" value="{{ $orderMeta['quote_action_token'] ?? $quoteSnapshot['quote_id'] ?? '' }}">
                                <label>
                                    Catatan revisi
                                    <textarea name="note" rows="2" maxlength="1000" required placeholder="Jelaskan bagian yang ingin disesuaikan"></textarea>
                                </label>
                                <button class="button button-secondary chat-small-button" type="submit">Kirim Permintaan Revisi</button>
                            </form>
                        </details>
                    @endif
                @endunless
            </div>
        </div>
    @endif
</article>
