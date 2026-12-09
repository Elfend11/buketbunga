@extends('layouts.app')

@section('content')
@php
    $hasQuote = $order->quote_sent_at && is_array($order->quote_snapshot);
    $hasLegacyPrice = $order->isLegacyPriceConfirmed();
    $isCustomEstimate = $order->order_type === \App\Models\Order::TYPE_CUSTOM && !$hasQuote && !$hasLegacyPrice;
    $canConfirmDetails = $order->status === \App\Models\Order::STATUS_DRAFT
        || ($order->status === \App\Models\Order::STATUS_ACCEPTED
            && $order->owner_accepted_at
            && !$order->customer_confirmed_at);
    $customBudget = data_get($order->custom_details, 'budget');
    $customDetailLabels = [
        'budget' => 'Budget pelanggan (estimasi)',
        'reference_product' => 'Referensi katalog',
        'catalog_options' => 'Opsi katalog',
        'catalog_add_ons' => 'Add-on katalog',
        'reference_price_breakdown' => 'Rincian harga acuan',
        'reference_estimated_total' => 'Estimasi katalog',
        'reference_price_note' => 'Catatan harga',
        'needed_date' => 'Tanggal dibutuhkan',
        'wrapping_request' => 'Wrapping/finishing',
    ];
@endphp
<section class="page-header">
    <div class="container">
        <span class="eyebrow">Detail pesanan</span>
        <h1>{{ $order->order_code }}</h1>
        <p>
            <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
            <span class="muted">Dibuat {{ $order->created_at?->format('d M Y, H:i') }}</span>
        </p>
    </div>
</section>

<section class="container section">
    <div class="order-detail-layout">
        <div class="order-detail-main">
            <article class="order-panel">
                <div class="order-panel-head">
                    <h2>Item pesanan</h2>
                    <span class="product-category">{{ $order->order_type === \App\Models\Order::TYPE_CUSTOM ? 'Custom bouquet' : 'Katalog' }}</span>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Personalisasi / add-on</th>
                                <th>Qty</th>
                                <th>{{ $hasQuote ? 'Harga snapshot' : ($order->order_type === \App\Models\Order::TYPE_CUSTOM ? 'Harga' : 'Estimasi') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($order->items as $item)
                                <tr>
                                    <td>
                                        <strong>{{ $item->product_name }}</strong>
                                        @if($item->product)
                                            <div><a class="chat-inline-link" href="{{ route('catalog.show', $item->product->slug) }}">Lihat produk</a></div>
                                        @endif
                                        @if($item->notes)
                                            <div class="muted">{{ $item->notes }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $personalizations = is_array($item->personalization_summary) ? $item->personalization_summary : [];
                                            $addOns = is_array($item->add_ons_summary) ? $item->add_ons_summary : [];
                                        @endphp
                                        @if($personalizations !== [])
                                            <ul class="order-mini-list">
                                                @foreach($personalizations as $personalization)
                                                    <li>
                                                        {{ $personalization['option_name'] ?? 'Opsi' }}:
                                                        {{ $personalization['value_name'] ?? '-' }}
                                                        @if((float) ($personalization['additional_price'] ?? 0) > 0)
                                                            <small>+Rp {{ number_format((float) $personalization['additional_price'], 0, ',', '.') }}</small>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if($addOns !== [])
                                            <ul class="order-mini-list">
                                                @foreach($addOns as $addOn)
                                                    <li>{{ $addOn['name'] ?? 'Add-on' }} <small>+Rp {{ number_format((float) ($addOn['price'] ?? 0), 0, ',', '.') }}</small></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if($personalizations === [] && $addOns === [])
                                            <span class="muted">Tanpa tambahan.</span>
                                        @endif
                                    </td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>
                                        @if($isCustomEstimate)
                                            <span class="muted">Menunggu konfirmasi harga owner</span>
                                        @elseif($order->order_type === \App\Models\Order::TYPE_CUSTOM)
                                            <span class="muted">Termasuk dalam total penawaran</span>
                                        @else
                                            Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="muted">Belum ada item pesanan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="order-total-panel">
                    <span>
                        @if($hasQuote)
                            Total penawaran
                        @elseif($hasLegacyPrice)
                            Total pesanan lama
                        @elseif($isCustomEstimate)
                            Budget pelanggan (estimasi)
                        @else
                            Estimasi katalog
                        @endif
                    </span>
                    <strong>
                        @if($hasQuote)
                            Rp {{ number_format((float) ($order->quote_snapshot['total_amount'] ?? $order->total_amount), 0, ',', '.') }}
                        @elseif($hasLegacyPrice)
                            Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                        @elseif($isCustomEstimate)
                            {{ is_numeric($customBudget) ? 'Rp ' . number_format((float) $customBudget, 0, ',', '.') : 'Belum ditentukan' }}
                        @else
                            Rp {{ number_format((float) $order->subtotal_amount, 0, ',', '.') }}
                        @endif
                    </strong>
                </div>
                @if($hasQuote)
                    <div class="order-review-pricing customer-quote-breakdown">
                        @unless($order->order_type === \App\Models\Order::TYPE_CUSTOM)
                            <div><span>Subtotal produk &amp; personalisasi</span><strong>Rp {{ number_format((float) ($order->quote_snapshot['base_subtotal'] ?? 0), 0, ',', '.') }}</strong></div>
                        @endunless
                        @if((float) ($order->quote_snapshot['custom_fee'] ?? 0) > 0)
                            <div><span>{{ $order->quote_snapshot['custom_fee_label'] ?? 'Biaya custom/penyesuaian' }}</span><strong>Rp {{ number_format((float) $order->quote_snapshot['custom_fee'], 0, ',', '.') }}</strong></div>
                        @endif
                        <div class="order-review-unconfirmed"><span>Biaya pengiriman</span><strong>Menunggu konfirmasi</strong></div>
                    </div>
                @endif
                @if($isCustomEstimate)
                    <p class="muted">Harga final dan ketersediaan bunga dikonfirmasi owner sebelum pesanan diproses.</p>
                @endif
            </article>

            @if(is_array($order->custom_details) && $order->custom_details !== [])
                <article class="order-panel">
                    <h2>Detail custom bouquet</h2>
                    <dl class="order-definition-list">
                        @foreach($order->custom_details as $key => $value)
                            @if($value !== null && $value !== '')
                                <div>
                                    <dt>{{ $customDetailLabels[$key] ?? ucfirst(str_replace('_', ' ', $key)) }}</dt>
                                    <dd>{{ is_numeric($value) && $key === 'budget' ? 'Rp ' . number_format((float) $value, 0, ',', '.') : $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </article>
            @endif

            @if($order->greeting_card_message || $order->customer_note || $order->owner_note || $order->rejection_reason)
                <article class="order-panel">
                    <h2>Catatan</h2>
                    @if($order->greeting_card_message)
                        <div class="order-note-box"><strong>Kartu ucapan</strong><p>{{ $order->greeting_card_message }}</p></div>
                    @endif
                    @if($order->customer_note)
                        <div class="order-note-box"><strong>Catatan pelanggan</strong><p>{{ $order->customer_note }}</p></div>
                    @endif
                    @if($order->owner_note)
                        <div class="order-note-box"><strong>Catatan owner</strong><p>{{ $order->owner_note }}</p></div>
                    @endif
                    @if($order->rejection_reason)
                        <div class="order-note-box"><strong>Alasan penolakan</strong><p>{{ $order->rejection_reason }}</p></div>
                    @endif
                </article>
            @endif

            <article class="order-panel">
                <h2>Riwayat status</h2>
                <ol class="order-timeline">
                    @forelse($order->statusHistories as $history)
                        <li>
                            <span class="order-timeline-dot" aria-hidden="true"></span>
                            <div>
                                <strong>{{ $history->statusLabel() }}</strong>
                                <time datetime="{{ $history->created_at?->toIso8601String() }}">{{ $history->created_at?->format('d M Y, H:i') }}</time>
                                @if($history->note)<p>{{ $history->note }}</p>@endif
                            </div>
                        </li>
                    @empty
                        <li class="muted">Belum ada riwayat status.</li>
                    @endforelse
                </ol>
            </article>
        </div>

        <aside class="order-detail-side">
            <article class="order-panel">
                <h2>Status &amp; tindakan</h2>
                <p>
                    <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
                </p>
                @if($order->owner_accepted_at)
                    <p class="muted">
                        Owner menerima pesanan pada {{ $order->owner_accepted_at->format('d M Y, H:i') }}.
                        @if($order->customer_confirmed_at)
                            Owner sedang menyiapkan penawaran. Pesanan menunggu persetujuan harga sebelum diproses.
                        @else
                            Konfirmasi customer tetap diperlukan sebelum penawaran dapat disiapkan.
                        @endif
                    </p>
                @endif
                <p class="muted">Owner mengonfirmasi ketersediaan, harga akhir, pembayaran, dan pengiriman melalui chat.</p>

                @if($order->conversation)
                    <a class="button" href="{{ route('chat.show', $order->conversation) }}">Buka Chat Pesanan</a>
                @endif

                @if($canConfirmDetails)
                    <form method="POST" action="{{ route('orders.confirm', $order) }}" class="order-action-form form-grid">
                        @csrf
                        <label>
                            Kota / lokasi pengantaran
                            <input type="text" name="delivery_city" maxlength="100" list="bloome-city-options" value="{{ old('delivery_city', $order->delivery_city) }}" placeholder="Contoh: Samarinda atau Balikpapan">
                        </label>
                        <datalist id="bloome-city-options">
                            <option value="Samarinda"></option>
                            <option value="Balikpapan"></option>
                        </datalist>
                        <button class="button" type="submit">{{ $order->status === \App\Models\Order::STATUS_DRAFT ? 'Kirim Draft ke Owner' : 'Konfirmasi Detail Pesanan' }}</button>
                    </form>
                @endif
                @if($order->status === \App\Models\Order::STATUS_AWAITING_CUSTOMER_APPROVAL && $hasQuote)
                    <div class="order-quote-actions">
                        <form method="POST" action="{{ route('orders.confirm', $order) }}" class="order-action-form">
                            @csrf
                            <input type="hidden" name="quote_action_token" value="{{ $order->quoteActionToken() }}">
                            <button class="button" type="submit">Setujui Penawaran</button>
                        </form>
                        <form method="POST" action="{{ route('orders.revision', $order) }}" class="form-grid order-action-form">
                            @csrf
                            <input type="hidden" name="quote_action_token" value="{{ $order->quoteActionToken() }}">
                            <label>
                                Minta revisi
                                <textarea name="note" rows="3" maxlength="1000" required placeholder="Jelaskan bagian penawaran yang ingin disesuaikan"></textarea>
                            </label>
                            <button class="button button-secondary" type="submit">Kirim Permintaan Revisi</button>
                        </form>
                    </div>
                @elseif($order->status === \App\Models\Order::STATUS_AWAITING_CUSTOMER_APPROVAL)
                    <p class="muted">Penawaran belum tersedia. Hubungi owner melalui chat.</p>
                @endif
            </article>

            @if($order->delivery_city || $order->delivery_address || $order->delivery_map_url)
                <article class="order-panel">
                    <h2>Pengantaran</h2>
                    <dl class="order-definition-list">
                        <div><dt>Kota / lokasi</dt><dd>{{ $order->locationLabel() }}</dd></div>
                        @if($order->delivery_address)
                            <div><dt>Alamat</dt><dd>{{ $order->delivery_address }}</dd></div>
                        @endif
                    </dl>
                    @if($order->delivery_map_url)
                        <a class="button button-secondary chat-small-button" href="{{ $order->delivery_map_url }}" target="_blank" rel="noopener noreferrer">Buka Google Maps</a>
                    @endif
                </article>
            @endif

            @if($order->status === \App\Models\Order::STATUS_DRAFT)
                <article class="order-panel">
                    <h2>Ubah draft</h2>
                    <form class="form-grid order-draft-form" method="POST" action="{{ route('orders.update_draft', $order) }}">
                        @csrf
                        @method('PATCH')
                        @if($order->order_type === \App\Models\Order::TYPE_CATALOG && $order->items->first())
                            <label>
                                Jumlah buket
                                <input type="number" name="quantity" min="1" max="50" value="{{ old('quantity', $order->items->first()->quantity) }}">
                            </label>
                        @endif
                        <label>
                            Pesan kartu ucapan
                            <textarea name="greeting_card_message" maxlength="500">{{ old('greeting_card_message', $order->greeting_card_message) }}</textarea>
                        </label>
                        <label>
                            Catatan untuk owner
                            <textarea name="customer_note" maxlength="1000">{{ old('customer_note', $order->customer_note) }}</textarea>
                        </label>
                        <label>
                            Kota / lokasi pengantaran
                            <input type="text" name="delivery_city" maxlength="100" list="bloome-city-options-draft" value="{{ old('delivery_city', $order->delivery_city) }}" placeholder="Contoh: Samarinda atau Balikpapan">
                        </label>
                        <datalist id="bloome-city-options-draft">
                            <option value="Samarinda"></option>
                            <option value="Balikpapan"></option>
                        </datalist>
                        <label>
                            Alamat pengantaran
                            <textarea name="delivery_address" maxlength="500">{{ old('delivery_address', $order->delivery_address) }}</textarea>
                        </label>
                        <button class="button button-secondary" type="submit">Simpan Perubahan Draft</button>
                    </form>
                </article>
            @endif
        </aside>
    </div>
</section>
@endsection
