@extends('layouts.admin')

@section('content')
<div class="admin-toolbar">
    <div>
        <h1>Manajemen Pesanan</h1>
        <p class="muted">Konfirmasi pesanan pelanggan, tetapkan harga final, dan perbarui status produksi/pengiriman.</p>
    </div>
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
                    <th>Total</th>
                    <th>Status</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                    <tr>
                        <td><strong>{{ $order->order_code }}</strong></td>
                        <td>
                            {{ $order->user?->name ?? '-' }}
                            @if($order->user?->email)<div class="muted">{{ $order->user->email }}</div>@endif
                        </td>
                        <td>{{ $order->order_type === \App\Models\Order::TYPE_CUSTOM ? 'Custom' : 'Katalog' }}</td>
                        <td>{{ $order->items->count() }}</td>
                        <td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        <td><span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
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

    @if($orders->hasPages())
        <nav class="catalog-pagination" aria-label="Navigasi halaman pesanan">
            <div>
                @if($orders->onFirstPage())
                    <span aria-disabled="true">Sebelumnya</span>
                @else
                    <a href="{{ $orders->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                @endif
                <span aria-current="page">Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>
                @if($orders->hasMorePages())
                    <a href="{{ $orders->nextPageUrl() }}" rel="next">Berikutnya</a>
                @else
                    <span aria-disabled="true">Berikutnya</span>
                @endif
            </div>
        </nav>
    @endif
@endif
@endsection
