@extends('layouts.admin')

@section('content')
<div class="admin-toolbar">
    <div>
        <span class="eyebrow">Detail pesanan</span>
        <h1>{{ $order->order_code }}</h1>
        <p class="muted">
            {{ $order->user?->name ?? 'Pelanggan' }}
            @if($order->user?->email) · {{ $order->user->email }} @endif
            · Dibuat {{ $order->created_at?->format('d M Y, H:i') }}
        </p>
    </div>
    <div class="table-actions">
        @if($order->conversation)
            <a class="button button-secondary chat-small-button" href="{{ route('admin.chat.show', $order->conversation) }}">Buka Chat</a>
        @endif
        <a class="button button-secondary chat-small-button" href="{{ route('admin.orders.index') }}">Semua Pesanan</a>
    </div>
</div>

<div class="order-detail-layout">
    <div class="order-detail-main">
        <article class="order-panel">
            <div class="order-panel-head">
                <h2>Item pesanan</h2>
                <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Personalisasi / add-on</th>
                            <th>Qty</th>
                            <th>Harga satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($order->items as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->product_name }}</strong>
                                    @if($item->product)
                                        <div><a class="chat-inline-link" href="{{ route('catalog.show', $item->product->slug) }}" target="_blank" rel="noopener noreferrer">Lihat produk</a></div>
                                    @endif
                                    @if($item->notes)<div class="muted">{{ $item->notes }}</div>@endif
                                </td>
                                <td>
                                    @php
                                        $personalizations = is_array($item->personalization_summary) ? $item->personalization_summary : [];
                                        $addOns = is_array($item->add_ons_summary) ? $item->add_ons_summary : [];
                                    @endphp
                                    @if($personalizations !== [])
                                        <ul class="order-mini-list">
                                            @foreach($personalizations as $personalization)
                                                <li>{{ $personalization['option_name'] ?? 'Opsi' }}: {{ $personalization['value_name'] ?? '-' }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if($addOns !== [])
                                        <ul class="order-mini-list">
                                            @foreach($addOns as $addOn)
                                                <li>{{ $addOn['name'] ?? 'Add-on' }} (+Rp {{ number_format((float) ($addOn['price'] ?? 0), 0, ',', '.') }})</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if($personalizations === [] && $addOns === [])
                                        <span class="muted">Tanpa tambahan.</span>
                                    @endif
                                </td>
                                <td>{{ $item->quantity }}</td>
                                <td>Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">Belum ada item pesanan.</td></tr>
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

        @if($order->delivery_address || $order->delivery_map_url || $order->greeting_card_message || $order->customer_note || $order->owner_note)
            <article class="order-panel">
                <h2>Pengantaran &amp; catatan</h2>
                @if($order->delivery_address)
                    <div class="order-note-box"><strong>Alamat pengantaran</strong><p>{{ $order->delivery_address }}</p></div>
                @endif
                @if($order->delivery_map_url)
                    <p><a class="button button-secondary chat-small-button" href="{{ $order->delivery_map_url }}" target="_blank" rel="noopener noreferrer">Buka Google Maps</a></p>
                @endif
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
            <h2>Perbarui status</h2>
            <form class="form-grid admin-compact-form" method="POST" action="{{ route('admin.orders.status', $order) }}">
                @csrf
                @method('PATCH')
                <label>
                    Status pesanan
                    <select name="status" required>
                        @foreach($manageableStatuses as $value => $label)
                            <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    Total final (opsional)
                    <input type="number" name="total_amount" min="0" step="1000"
                           value="{{ old('total_amount', (float) $order->total_amount) }}">
                </label>
                <label>
                    Catatan owner (opsional)
                    <textarea name="owner_note" maxlength="1000" rows="3">{{ old('owner_note', $order->owner_note) }}</textarea>
                </label>
                <p class="muted">Perubahan status akan otomatis dikirim sebagai pesan sistem di chat pelanggan.</p>
                <button class="button" type="submit">Simpan Status Pesanan</button>
            </form>
        </article>

        <article class="order-panel">
            <h2>Data pelanggan</h2>
            <dl class="order-definition-list">
                <div><dt>Nama</dt><dd>{{ $order->user?->name ?? '-' }}</dd></div>
                <div><dt>Email</dt><dd>{{ $order->user?->email ?? '-' }}</dd></div>
                <div><dt>Telepon</dt><dd>{{ $order->user?->phone ?: '-' }}</dd></div>
                <div><dt>Alamat akun</dt><dd>{{ $order->user?->address ?: '-' }}</dd></div>
            </dl>
        </article>

        <article class="order-panel">
            <h2>Waktu penting</h2>
            <dl class="order-definition-list">
                <div><dt>Dibuat</dt><dd>{{ $order->created_at?->format('d M Y, H:i') ?? '-' }}</dd></div>
                <div><dt>Dikonfirmasi pelanggan</dt><dd>{{ $order->customer_confirmed_at?->format('d M Y, H:i') ?? 'Belum' }}</dd></div>
                <div><dt>Dikonfirmasi owner</dt><dd>{{ $order->owner_confirmed_at?->format('d M Y, H:i') ?? 'Belum' }}</dd></div>
            </dl>
        </article>
    </aside>
</div>
@endsection
