@extends('layouts.app')

@section('content')
<section class="page-header">
    <div class="container">
        <span class="eyebrow">Akun pelanggan</span>
        <h1>Pesanan Saya</h1>
        <p>Pantau draft, status konfirmasi owner, dan diskusi pesanan yang tersimpan di ruang chat BLOOMÉ.</p>
    </div>
</section>

<section class="container section">
    @if($orders->isEmpty())
        <div class="empty-state">
            <h2>Belum ada pesanan</h2>
            <p>Mulai dari katalog atau custom bouquet. Ringkasan pesanan akan otomatis masuk ke chat untuk dikonfirmasi bersama owner.</p>
            <a class="button" href="{{ route('catalog.index') }}">Jelajahi Katalog</a>
        </div>
    @else
        <div class="order-list">
            @foreach($orders as $order)
                <article class="order-card">
                    <div class="order-card-main">
                        <div class="order-card-head">
                            <div>
                                <span class="eyebrow">{{ $order->order_type === \App\Models\Order::TYPE_CUSTOM ? 'Custom bouquet' : 'Pesanan katalog' }}</span>
                                <h2><a href="{{ route('orders.show', $order) }}">{{ $order->order_code }}</a></h2>
                            </div>
                            <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
                        </div>

                        <p class="order-card-date">
                            Dibuat {{ $order->created_at?->format('d M Y, H:i') }}
                            @if($order->conversation)
                                · <a href="{{ route('chat.show', $order->conversation) }}">Buka chat</a>
                            @endif
                        </p>

                        <ul class="order-card-items">
                            @forelse($order->items->take(3) as $item)
                                <li>
                                    <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                                    <strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                                </li>
                            @empty
                                <li><span>Detail pesanan belum tersedia.</span></li>
                            @endforelse
                            @if($order->items->count() > 3)
                                <li class="muted">+{{ $order->items->count() - 3 }} item lainnya</li>
                            @endif
                        </ul>
                    </div>

                    <div class="order-card-side">
                        <span class="order-card-total-label">Total</span>
                        <strong class="order-card-total">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>
                        <a class="button button-secondary chat-small-button" href="{{ route('orders.show', $order) }}">Lihat Detail</a>
                        @if($order->status === \App\Models\Order::STATUS_DRAFT)
                            <form method="POST" action="{{ route('orders.confirm', $order) }}">
                                @csrf
                                <button class="button chat-small-button" type="submit">Konfirmasi</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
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
</section>
@endsection
