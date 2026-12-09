@php
    $reviewConversation = $order->conversation;
    $quote = is_array($order->quote_snapshot) ? $order->quote_snapshot : [];
    $quoteItems = is_array($quote['items'] ?? null) ? $quote['items'] : [];
    $customDetails = is_array($order->custom_details) ? $order->custom_details : [];
    $isCustomOrder = $order->order_type === \App\Models\Order::TYPE_CUSTOM;
    $returnTo = $returnTo ?? 'order';
    $availableOwnerStatuses = $order->availableOwnerStatuses();
    $statusActionLabel = $order->hasAcceptedQuote() ? 'Tahap pesanan' : 'Tindakan owner';
    $baseSubtotal = (float) ($quote['base_subtotal'] ?? $order->subtotal_amount);
    $customFee = (float) ($quote['custom_fee'] ?? 0);
    $baseProducts = $order->items->sum(fn ($item) => (float) $item->unit_price * (int) $item->quantity);
    $personalizationTotal = $order->items->sum(fn ($item) => (float) $item->personalization_total * (int) $item->quantity);
    $historicalAddOnTotal = $order->items->sum(fn ($item) => (float) $item->add_on_total * (int) $item->quantity);
    $canSendQuote = in_array($order->status, [\App\Models\Order::STATUS_PENDING_OWNER, \App\Models\Order::STATUS_ACCEPTED], true)
        && $order->customer_confirmed_at;
    $canSetPrice = in_array($order->status, [\App\Models\Order::STATUS_PENDING_OWNER, \App\Models\Order::STATUS_ACCEPTED], true)
        && !$order->quote_sent_at;
    $hasSavedFinalPrice = $order->final_price_confirmed_at !== null && !$order->quote_revision_requested_at;
    $showOwnerDecision = in_array($order->status, [
        \App\Models\Order::STATUS_DRAFT,
        \App\Models\Order::STATUS_PENDING_OWNER,
    ], true) && !$order->hasOwnerDecision();
    $canCancelFromDecision = array_key_exists(\App\Models\Order::STATUS_CANCELLED, $availableOwnerStatuses);
    $showOperationalStatus = $availableOwnerStatuses !== [];
    $customDetailLabels = [
        'customer_name' => 'Nama pemesan',
        'flower_type' => 'Jenis bunga',
        'color_theme' => 'Tema warna',
        'size' => 'Ukuran',
        'budget' => 'Budget pelanggan (estimasi)',
        'occasion' => 'Momen',
        'needed_date' => 'Tanggal dibutuhkan',
        'wrapping_request' => 'Wrapping/finishing',
        'reference_product' => 'Referensi katalog',
        'catalog_options' => 'Opsi katalog acuan',
        'reference_price_note' => 'Catatan harga acuan',
        'greeting_card' => 'Teks kartu ucapan',
        'special_notes' => 'Catatan khusus',
        'reference_image_name' => 'Nama foto referensi',
    ];
@endphp

<article class="order-review-card admin-side-card">
    <header class="order-review-heading">
        <div>
            <span class="eyebrow">{{ $isCustomOrder ? 'Custom bouquet' : 'Pesanan katalog' }}</span>
            <h2>{{ $order->order_code }}</h2>
        </div>
        <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
    </header>

    <p class="order-review-price-status">
        Status harga <strong>{{ $order->priceStatusLabel() }}</strong>
        @if($order->quote_sent_at)
            <small> · Penawaran dikirim {{ $order->quote_sent_at->format('d M Y, H:i') }}</small>
        @endif
    </p>
    @if($order->owner_accepted_at)
        <p class="muted">
            Keputusan owner: <strong>Diterima</strong> · {{ $order->owner_accepted_at->format('d M Y, H:i') }}.
            @if($order->customer_confirmed_at)
                Pesanan dapat dilanjutkan ke penawaran harga, pembayaran, lalu tahap Sedang Dibuat.
            @else
                Konfirmasi customer tetap diperlukan sebelum penawaran dapat disiapkan.
            @endif
        </p>
    @elseif($order->owner_rejected_at)
        <p class="muted">
            Keputusan owner: <strong>Ditolak</strong> · {{ $order->owner_rejected_at->format('d M Y, H:i') }}.
            @if($order->rejection_reason)
                Alasan: {{ $order->rejection_reason }}
            @endif
        </p>
    @endif

    <section class="order-review-context" aria-label="Informasi pelanggan dan pengiriman">
        <h3>Customer &amp; pengiriman</h3>
        <p><strong>{{ $order->user?->name ?? data_get($customDetails, 'customer_name', 'Pelanggan') }}</strong></p>
        @if($order->user?->email)<p>{{ $order->user->email }}</p>@endif
        @if($order->user?->phone)<p>{{ $order->user->phone }}</p>@endif
        <p><strong>Lokasi pengantaran:</strong> {{ $order->locationLabel() }}</p>
        @if($order->delivery_address)
            <p><strong>Alamat pengantaran:</strong> {{ $order->delivery_address }}</p>
        @elseif($order->user?->address)
            <p><strong>Alamat akun:</strong> {{ $order->user->address }}</p>
        @else
            <p class="muted">Alamat pengantaran belum diberikan.</p>
        @endif
        @if($order->delivery_map_url)
            <a class="chat-inline-link" href="{{ $order->delivery_map_url }}" target="_blank" rel="noopener noreferrer">Buka titik pengantaran</a>
        @endif
    </section>

    @if($order->items->isNotEmpty())
        <section class="order-review-items" aria-label="Item pesanan">
            <h3>Item &amp; personalisasi</h3>
            @foreach($order->items as $index => $item)
                @php
                    $snapshotItem = $quoteItems[$index] ?? [];
                    $imagePath = $snapshotItem['product_image_path'] ?? $item->product_image_path ?? $item->product?->image_path;
                    $imageUrl = \App\Models\Product::imageUrlForPath($imagePath);
                    $personalizations = is_array($item->personalization_summary) ? $item->personalization_summary : [];
                    $addOns = is_array($item->add_ons_summary) ? $item->add_ons_summary : [];
                @endphp
                <article class="order-review-item">
                    @if($imageUrl)
                        <img src="{{ $imageUrl }}" alt="{{ $item->product_name }}" loading="lazy">
                    @else
                        <span class="order-review-image-fallback" aria-hidden="true">BLOOMÉ</span>
                    @endif
                    <div class="order-review-item-content">
                        <div class="order-review-item-heading">
                            <strong>{{ $item->product_name }}</strong>
                            <span>× {{ $item->quantity }}</span>
                        </div>
                        @if(!$isCustomOrder && $item->product)
                            <span class="order-review-current-availability {{ $item->product->is_available && $item->product->price_confirmed && $item->product->category?->is_active ? 'is-available' : 'is-unavailable' }}">
                                Katalog saat ini:
                                @if(!$item->product->price_confirmed)
                                    harga perlu konfirmasi
                                @elseif(!$item->product->is_available || !$item->product->category?->is_active)
                                    tidak tersedia
                                @else
                                    tersedia
                                @endif
                                @if($item->product->price_confirmed)
                                    · Rp {{ number_format((float) $item->product->price, 0, ',', '.') }} saat ini
                                @endif
                            </span>
                        @elseif(!$isCustomOrder)
                            <span class="order-review-current-availability is-unavailable">Produk tidak lagi terhubung ke katalog aktif.</span>
                        @endif
                        @if($personalizations !== [])
                            <ul class="order-mini-list">
                                @foreach($personalizations as $personalization)
                                    <li>
                                        {{ $personalization['option_name'] ?? 'Opsi' }}: {{ $personalization['value_name'] ?? '-' }}
                                        @if((float) ($personalization['additional_price'] ?? 0) > 0)
                                            <small>+Rp {{ number_format((float) $personalization['additional_price'], 0, ',', '.') }}</small>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if($addOns !== [])
                            <p class="muted">Tambahan historis pada item: {{ collect($addOns)->pluck('name')->filter()->join(', ') }}</p>
                        @endif
                        @if($item->notes)<p class="order-review-note">{{ $item->notes }}</p>@endif
                        @unless($isCustomOrder)
                            @if($quote)
                                <span class="order-review-item-total">Subtotal snapshot Rp {{ number_format((float) ($snapshotItem['subtotal'] ?? $item->subtotal), 0, ',', '.') }}</span>
                            @else
                                <span class="order-review-item-total">Estimasi katalog Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                            @endif
                        @endunless
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    @if($customDetails !== [])
        <section class="order-review-custom" aria-label="Permintaan custom customer">
            <h3>Permintaan &amp; referensi</h3>
            <dl class="order-definition-list">
                @foreach($customDetailLabels as $key => $label)
                    @php
                        $detailValue = $customDetails[$key] ?? null;
                        $detailText = is_array($detailValue)
                            ? collect($detailValue)->map(fn ($part) => is_array($part) ? collect($part)->only(['option_name', 'value_name', 'name'])->filter()->join(': ') : $part)->filter()->join(', ')
                            : $detailValue;
                    @endphp
                    @if($detailText !== null && $detailText !== '')
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>
                                @if($key === 'budget' && is_numeric($detailText))
                                    Rp {{ number_format((float) $detailText, 0, ',', '.') }} <small>(estimasi customer)</small>
                                @else
                                    {{ $detailText }}
                                @endif
                            </dd>
                        </div>
                    @endif
                @endforeach
            </dl>
            @if(data_get($customDetails, 'reference_image_message_id') && $reviewConversation)
                @php($referenceImageUrl = route('admin.chat.attachment', [$reviewConversation, (int) data_get($customDetails, 'reference_image_message_id')]))
                <a class="order-review-reference-image" href="{{ $referenceImageUrl }}" target="_blank" rel="noopener noreferrer">
                    <img src="{{ $referenceImageUrl }}" alt="Foto referensi dari customer" loading="lazy">
                    <span>Lihat foto referensi customer</span>
                </a>
            @endif
        </section>
    @endif
    @if($order->greeting_card_message || $order->customer_note)
        <section class="order-review-custom" aria-label="Catatan customer">
            <h3>Catatan customer</h3>
            @if($order->greeting_card_message)<p><strong>Kartu ucapan:</strong> {{ $order->greeting_card_message }}</p>@endif
            @if($order->customer_note)<p><strong>Catatan:</strong> {{ $order->customer_note }}</p>@endif
        </section>
    @endif

    <section class="order-review-pricing" aria-label="Rincian harga">
        <h3>Rincian harga</h3>
        @if($quote)
            @unless($isCustomOrder)
                <div><span>Harga produk</span><strong>Rp {{ number_format((float) $baseProducts, 0, ',', '.') }}</strong></div>
                @if($personalizationTotal > 0)
                    <div><span>Personalisasi</span><strong>Rp {{ number_format((float) $personalizationTotal, 0, ',', '.') }}</strong></div>
                @endif
                @if($historicalAddOnTotal > 0)
                    <div><span>Tambahan historis</span><strong>Rp {{ number_format((float) $historicalAddOnTotal, 0, ',', '.') }}</strong></div>
                @endif
                <div><span>Subtotal item</span><strong>Rp {{ number_format($baseSubtotal, 0, ',', '.') }}</strong></div>
            @else
                <div><span>Harga dasar produk custom</span><strong>Ditentukan owner</strong></div>
            @endunless
            @if($customFee > 0)
                <div><span>{{ $quote['custom_fee_label'] ?? 'Biaya custom/penyesuaian' }}</span><strong>Rp {{ number_format($customFee, 0, ',', '.') }}</strong></div>
            @endif
            <div class="order-review-unconfirmed"><span>Biaya pengiriman</span><strong>Menunggu konfirmasi</strong></div>
            <div class="order-review-grand-total"><span>Total penawaran</span><strong>Rp {{ number_format((float) ($quote['total_amount'] ?? $order->total_amount), 0, ',', '.') }}</strong></div>
        @elseif($order->isLegacyPriceConfirmed())
            <div><span>Total tercatat pada pesanan lama</span><strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong></div>
        @elseif($isCustomOrder)
            <div><span>Harga custom</span><strong>Menunggu konfirmasi owner</strong></div>
            @if(is_numeric(data_get($customDetails, 'budget')) && (float) data_get($customDetails, 'budget') > 0)
                <div><span>Budget customer (bukan harga final)</span><strong>Rp {{ number_format((float) data_get($customDetails, 'budget'), 0, ',', '.') }}</strong></div>
            @endif
            <div class="order-review-unconfirmed"><span>Biaya pengiriman</span><strong>Menunggu konfirmasi</strong></div>
        @else
            <div><span>Estimasi katalog</span><strong>Rp {{ number_format((float) $order->subtotal_amount, 0, ',', '.') }}</strong></div>
            <div class="order-review-unconfirmed"><span>Biaya pengiriman</span><strong>Menunggu konfirmasi</strong></div>
            <p class="muted">Estimasi katalog belum menjadi penawaran final owner.</p>
        @endif
    </section>

    @if($order->owner_note)
        <p class="order-review-note"><strong>Catatan owner:</strong> {{ $order->owner_note }}</p>
    @endif

    @if($canSetPrice)
        <details class="order-review-quote-form" @if($hasSavedFinalPrice) open @endif>
            <summary>{{ $hasSavedFinalPrice ? 'Harga final tersimpan' : 'Tentukan harga final pesanan' }}</summary>
            <form method="POST" action="{{ route('admin.orders.price', $order) }}" class="form-grid admin-compact-form">
                @csrf
                @method('PATCH')
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
                <label>
                    Harga final pesanan (Rp)
                    <input type="number" name="final_total" min="0.01" max="100000000" step="1000"
                           value="{{ old('final_total', $hasSavedFinalPrice ? (float) $order->total_amount : (float) ($order->subtotal_amount > 0 ? $order->subtotal_amount : data_get($customDetails, 'budget', 0))) }}"
                           required>
                </label>
                <label>
                    Catatan harga (opsional)
                    <textarea name="owner_note" maxlength="1000" rows="2">{{ old('owner_note', $order->owner_note) }}</textarea>
                </label>
                <p class="muted">
                    Harga ini hanya mengubah nilai pesanan, tidak mengubah harga katalog. Setiap perubahan dicatat pada riwayat harga.
                    @if($hasSavedFinalPrice)
                        Harga final tersimpan: Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}.
                    @endif
                </p>
                <button class="button button-secondary" type="submit">Simpan harga final</button>
            </form>
        </details>
    @endif

    @if($canSendQuote)
        <details class="order-review-quote-form" @if($order->quote_revision_requested_at) open @endif>
            <summary>{{ $order->quote_revision_requested_at ? 'Revisi dan kirim penawaran' : 'Susun penawaran owner' }}</summary>
            <form method="POST" action="{{ route('admin.orders.quote', $order) }}" class="form-grid admin-compact-form">
                @csrf
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
                @if($hasSavedFinalPrice)
                    <p class="order-review-note">
                        Penawaran akan memakai harga final tersimpan:
                        <strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>.
                        Ubah lewat formulir harga final di atas bila perlu.
                    </p>
                    <input type="hidden" name="custom_fee" value="0">
                @else
                    <label>
                        {{ $isCustomOrder ? 'Harga final custom (Rp)' : 'Biaya custom/penyesuaian (Rp)' }}
                        <input type="number" name="custom_fee" min="{{ $isCustomOrder ? 1 : -100000000 }}" max="100000000" step="1000"
                               value="{{ old('custom_fee', $isCustomOrder ? '' : ($quote['custom_fee'] ?? 0)) }}"
                               {{ $isCustomOrder ? 'required' : '' }}>
                    </label>
                    <label>
                        Keterangan biaya
                        <input type="text" name="custom_fee_label" maxlength="120"
                               value="{{ old('custom_fee_label', $quote['custom_fee_label'] ?? ($isCustomOrder ? 'Harga buket custom' : '')) }}"
                               placeholder="{{ $isCustomOrder ? 'Contoh: Harga rangkaian custom' : 'Wajib diisi jika ada biaya tambahan' }}">
                    </label>
                @endif
                <label>
                    Catatan untuk customer (opsional)
                    <textarea name="owner_note" maxlength="1000" rows="2">{{ old('owner_note', $order->owner_note) }}</textarea>
                </label>
                <p class="muted">Total dihitung server dari snapshot item dan biaya yang owner tetapkan. Pengiriman belum dihitung dan menunggu konfirmasi.</p>
                <button class="button" type="submit">Kirim penawaran ke chat</button>
            </form>
        </details>
    @elseif($order->status === \App\Models\Order::STATUS_DRAFT)
        <p class="muted">Menunggu customer mengirim draft ini kepada owner untuk ditinjau.</p>
    @elseif($order->status === \App\Models\Order::STATUS_PENDING_OWNER && !$order->customer_confirmed_at)
        <p class="muted">Pesanan lama menunggu konfirmasi customer sebelum penawaran dapat dikirim.</p>
    @elseif($order->status === \App\Models\Order::STATUS_AWAITING_CUSTOMER_APPROVAL)
        <p class="muted">Penawaran telah dikirim. Pesanan belum dapat diproses sebelum customer menyetujuinya.</p>
    @endif

    @if($showOwnerDecision)
        <form class="form-grid admin-compact-form order-review-status-form" method="POST" action="{{ route('admin.orders.status', $order) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="return_to" value="{{ $returnTo }}">
            <label>
                Tindakan owner
                <select name="action" required>
                    <option value="accepted" @selected(old('action', 'accepted') === 'accepted')>Diterima</option>
                    <option value="rejected" @selected(old('action') === 'rejected')>Ditolak</option>
                    @if($canCancelFromDecision)
                        <option value="cancelled" @selected(old('action') === 'cancelled')>Dibatalkan</option>
                    @endif
                </select>
            </label>
            <label>
                Catatan / alasan (opsional)
                <textarea name="owner_note" maxlength="1000" rows="2">{{ old('owner_note', $order->owner_note) }}</textarea>
            </label>
            <p class="muted">Keputusan disimpan sekali. Pesanan yang sudah diterima/ditolak tidak dapat diputuskan ulang. Pilihan Dibatalkan hanya tersedia selama pesanan belum diterima.</p>
            <button class="button button-secondary" type="submit">Simpan keputusan</button>
        </form>
    @elseif($showOperationalStatus)
        <form class="form-grid admin-compact-form order-review-status-form" method="POST" action="{{ route('admin.orders.status', $order) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="return_to" value="{{ $returnTo }}">
            <label>
                {{ $statusActionLabel }}
                <select name="status" required>
                    @foreach($availableOwnerStatuses as $value => $label)
                        <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Catatan owner (opsional)
                <textarea name="owner_note" maxlength="1000" rows="2">{{ old('owner_note', $order->owner_note) }}</textarea>
            </label>
            <button class="button button-secondary" type="submit">Perbarui tahap pesanan</button>
        </form>
    @endif

    <div class="order-review-actions">
        @if($reviewConversation)
            <a class="button button-secondary chat-small-button" href="{{ route('admin.chat.show', $reviewConversation) }}">Kembali ke chat</a>
        @endif
        @if($returnTo === 'chat')
            <a class="chat-inline-link" href="{{ route('admin.orders.show', $order) }}">Detail penuh</a>
        @endif
    </div>
</article>
