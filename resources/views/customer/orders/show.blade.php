@extends('layouts.app')

@section('content')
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
                                <th>Subtotal</th>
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
                                    <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="muted">Belum ada item pesanan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="order-total-panel">
                    <span>Total pesanan</span>
                    <strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>
                </div>
            </article>

            @if(is_array($order->custom_details) && $order->custom_details !== [])
                <article class="order-panel">
                    <h2>Detail custom bouquet</h2>
                    <dl class="order-definition-list">
                        @foreach($order->custom_details as $key => $value)
                            @if($value !== null && $value !== '')
                                <div>
                                    <dt>{{ ucfirst(str_replace('_', ' ', $key)) }}</dt>
                                    <dd>{{ is_numeric($value) && $key === 'budget' ? 'Rp ' . number_format((float) $value, 0, ',', '.') : $value }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </article>
            @endif

            @if($order->greeting_card_message || $order->customer_note || $order->owner_note)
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
                <p class="muted">Owner mengonfirmasi ketersediaan, harga akhir, pembayaran, dan pengiriman melalui chat.</p>

                @if($order->conversation)
                    <a class="button" href="{{ route('chat.show', $order->conversation) }}">Buka Chat Pesanan</a>
                @endif

                @if($order->status === \App\Models\Order::STATUS_DRAFT)
                    <form method="POST" action="{{ route('orders.confirm', $order) }}" class="order-action-form">
                        @csrf
                        <button class="button" type="submit">Konfirmasi &amp; Kirim ke Owner</button>
                    </form>
                @endif
            </article>

            @if($order->delivery_address || $order->delivery_map_url)
                <article class="order-panel">
                    <h2>Pengantaran</h2>
                    @if($order->delivery_address)
                        <p>{{ $order->delivery_address }}</p>
                    @endif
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
