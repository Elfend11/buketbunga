@extends('layouts.admin')

@section('content')
<div class="admin-toolbar">
    <div>
        <span class="eyebrow">Ringkasan operasional</span>
        <h1>Dashboard BLOOMÉ</h1>
        <p class="muted">Pantau katalog, live chat pelanggan, dan pesanan yang sedang berjalan.</p>
    </div>
    <div class="table-actions">
        <a class="button button-secondary chat-small-button" href="{{ route('admin.chat.index') }}">Buka Live Chat</a>
        <a class="button chat-small-button" href="{{ route('admin.orders.index') }}">Kelola Pesanan</a>
    </div>
</div>

<div class="stat-grid stat-grid--admin">
    <article class="stat-card">
        <strong>{{ $stats['unread_chats'] }}</strong>
        <span>Pesan chat belum dibaca</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['active_orders'] }}</strong>
        <span>Pesanan aktif</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['categories'] }}</strong>
        <span>Kategori</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['products'] }}</strong>
        <span>Produk</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['available_products'] }}</strong>
        <span>Produk tersedia</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['personalization_options'] }}</strong>
        <span>Opsi personalisasi</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['add_ons'] }}</strong>
        <span>Add-on</span>
    </article>
</div>

<div class="admin-dashboard-grid">
    <article class="admin-side-card">
        <div class="chat-sidebar-title-row">
            <h2>Percakapan terbaru</h2>
            <a class="chat-inline-link" href="{{ route('admin.chat.index') }}">Semua chat</a>
        </div>
        @forelse($recentConversations as $conversation)
            <a class="admin-dashboard-row" href="{{ route('admin.chat.show', $conversation) }}">
                <span>
                    <strong>{{ $conversation->user?->name ?? 'Pelanggan' }}</strong>
                    <small>{{ $conversation->last_message_preview ?: $conversation->subject ?: 'Belum ada pesan.' }}</small>
                </span>
                <span class="admin-dashboard-row-side">
                    @if($conversation->owner_unread_count > 0)
                        <span class="chat-unread">{{ $conversation->owner_unread_count }}</span>
                    @endif
                    <span class="status status--{{ $conversation->status }}">{{ $conversation->statusLabel() }}</span>
                </span>
            </a>
        @empty
            <p class="muted">Belum ada percakapan pelanggan.</p>
        @endforelse
    </article>

    <article class="admin-side-card">
        <div class="chat-sidebar-title-row">
            <h2>Pesanan terbaru</h2>
            <a class="chat-inline-link" href="{{ route('admin.orders.index') }}">Semua pesanan</a>
        </div>
        @forelse($recentOrders as $order)
            <a class="admin-dashboard-row" href="{{ route('admin.orders.show', $order) }}">
                <span>
                    <strong>{{ $order->order_code }}</strong>
                    <small>{{ $order->user?->name ?? 'Pelanggan' }} · Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</small>
                </span>
                <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
            </a>
        @empty
            <p class="muted">Belum ada pesanan pelanggan.</p>
        @endforelse
    </article>
</div>
@endsection
