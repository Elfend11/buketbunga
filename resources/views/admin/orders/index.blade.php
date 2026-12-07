@extends('layouts.admin')

@section('content')
<header class="admin-toolbar admin-page-header">
    <div>
        <h1>Manajemen Pesanan</h1>
        <p class="muted">Konfirmasi pesanan pelanggan, tetapkan harga final, dan perbarui status produksi/pengiriman.</p>
    </header>
</div>

<form class="admin-filter-form" method="GET" action="{{ route('admin.orders.index') }}">
    <label>
        Cari kode / pelanggan
        <input type="search" name="q" value="{{ $search }}" placeholder="Kode pesanan, nama, atau email">
    </label>
    <label>
        Status
        <select name="status">
            <option value="">Semua status</option>
            @foreach($statuses as $value => $label)
                <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <button class="button" type="submit">Terapkan</button>
    @if($search !== '' || $statusFilter)
        <a class="chat-inline-link" href="{{ route('admin.orders.index') }}">Reset filter</a>
    @endif
</form>

@if($orders->isEmpty())
    <div class="empty-state">
        <h2>Belum ada pesanan</h2>
        <p>Pesanan akan muncul setelah pelanggan mengonfirmasi draft dari ruang chat.</p>
    </div>
@else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Jenis</th>
                    <th>Item</th>
                    <th>Harga / penawaran</th>
                    <th>Status</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    @php
                        $hasQuote = $order->quote_sent_at && is_array($order->quote_snapshot);
                        $isCustomEstimate = $order->order_type === \App\Models\Order::TYPE_CUSTOM && !$hasQuote && !$order->isLegacyPriceConfirmed();
                        $customBudget = data_get($order->custom_details, 'budget');
                    @endphp
                    <tr>
                        <td><strong>{{ $order->order_code }}</strong></td>
                        <td>
                            {{ $order->user?->name ?? '-' }}
                            @if($order->user?->email)<div class="muted">{{ $order->user->email }}</div>@endif
                        </td>
                        <td>{{ $order->order_type === \App\Models\Order::TYPE_CUSTOM ? 'Custom' : 'Katalog' }}</td>
                        <td>{{ $order->items->count() }}</td>
                        <td>
                            @if($hasQuote)
                                <span class="muted">{{ $order->quote_accepted_at ? 'Harga disetujui' : 'Menunggu persetujuan customer' }}</span><br>
                                Rp {{ number_format((float) ($order->quote_snapshot['total_amount'] ?? $order->total_amount), 0, ',', '.') }}
                            @elseif($order->isLegacyPriceConfirmed())
                                <span class="muted">Total pesanan lama</span><br>
                                Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                            @elseif($isCustomEstimate)
                                <span class="muted">Estimasi budget</span><br>
                                {{ is_numeric($customBudget) ? 'Rp ' . number_format((float) $customBudget, 0, ',', '.') : 'Belum ditentukan' }}
                            @else
                                <span class="muted">Estimasi katalog</span><br>
                                Rp {{ number_format((float) $order->subtotal_amount, 0, ',', '.') }}
                            @endif
                        </td>
                        <td>
                            <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
                            <div class="muted">{{ $order->priceStatusLabel() }}</div>
                        </td>
                        <td>{{ $order->created_at?->format('d M Y, H:i') }}</td>
                        <td>
                            <div class="table-actions">
                                <a class="chat-inline-link" href="{{ route('admin.orders.show', $order) }}">Detail</a>
                                @if($order->conversation)
                                    <a class="chat-inline-link" href="{{ route('admin.chat.show', $order->conversation) }}">Chat</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @include('admin.partials.pagination', ['paginator' => $orders, 'label' => 'pesanan'])
@endif
@endsection
