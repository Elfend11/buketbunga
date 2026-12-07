@extends('layouts.admin')

@section('content')
<header class="admin-toolbar admin-page-header">
    <div>
        <span class="eyebrow">Ringkasan operasional</span>
        <h1>Dashboard BLOOMÉ</h1>
        <p class="muted">Pantau katalog, live chat pelanggan, dan pesanan yang sedang berjalan.</p>
    </div>
    <div class="table-actions">
        <a class="button button-secondary chat-small-button" href="{{ route('admin.chat.index') }}">Buka Live Chat</a>
        <a class="button chat-small-button" href="{{ route('admin.orders.index') }}">Kelola Pesanan</a>
    </div>
</header>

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
</div>

<div class="admin-dashboard-grid">
    <section class="admin-side-card admin-dashboard-panel">
        <header class="admin-dashboard-panel-heading">
            <div>
                <span class="eyebrow">Aktivitas pelanggan</span>
                <h2>Percakapan terbaru</h2>
                <p>Pesan masuk dan status penanganannya.</p>
            </div>
            <a class="admin-dashboard-view-all" href="{{ route('admin.chat.index') }}">
                Semua chat
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
        </header>
        <div class="admin-dashboard-list">
            @forelse($recentConversations as $conversation)
                <a class="admin-dashboard-row" href="{{ route('admin.chat.show', $conversation) }}">
                    <span class="admin-dashboard-row-main">
                        <span class="admin-dashboard-avatar" aria-hidden="true">{{ $conversation->user?->initials() ?? 'PL' }}</span>
                        <span class="admin-dashboard-row-copy">
                            <span class="admin-dashboard-row-title">
                                <strong>{{ $conversation->user?->name ?? 'Pelanggan' }}</strong>
                                @if($conversation->owner_unread_count > 0)
                                    <span class="admin-dashboard-unread">{{ $conversation->owner_unread_count }} belum dibaca</span>
                                @endif
                            </span>
                            <small>{{ $conversation->last_message_preview ?: $conversation->subject ?: 'Belum ada pesan.' }}</small>
                        </span>
                    </span>
                    <span class="admin-dashboard-row-meta">
                        <span class="status status--{{ $conversation->status }}">{{ $conversation->statusLabel() }}</span>
                        @if($conversation->last_message_at)
                            <time datetime="{{ $conversation->last_message_at->toIso8601String() }}">{{ $conversation->last_message_at->diffForHumans() }}</time>
                        @endif
                        <svg class="admin-dashboard-row-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                </a>
            @empty
                <div class="admin-dashboard-empty">
                    <strong>Belum ada percakapan</strong>
                    <span>Chat pelanggan akan muncul di sini.</span>
                </div>
            @endforelse
        </div>
    </section>

    <section class="admin-side-card admin-dashboard-panel">
        <header class="admin-dashboard-panel-heading">
            <div>
                <span class="eyebrow">Aktivitas toko</span>
                <h2>Pesanan terbaru</h2>
                <p>Nilai pesanan dan status pemrosesan.</p>
            </div>
            <a class="admin-dashboard-view-all" href="{{ route('admin.orders.index') }}">
                Semua pesanan
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
        </header>
        <div class="admin-dashboard-list">
            @forelse($recentOrders as $order)
                <a class="admin-dashboard-row" href="{{ route('admin.orders.show', $order) }}">
                    <span class="admin-dashboard-row-main">
                        <span class="admin-dashboard-order-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M5 4h14l1 16H4L5 4Z"/><path d="M9 8a3 3 0 0 0 6 0"/></svg>
                        </span>
                        <span class="admin-dashboard-row-copy">
                            <strong>{{ $order->order_code }}</strong>
                            <small>{{ $order->user?->name ?? 'Pelanggan' }}</small>
                            <span class="admin-dashboard-order-total">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                        </span>
                    </span>
                    <span class="admin-dashboard-row-meta">
                        <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
                        <time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->diffForHumans() }}</time>
                        <svg class="admin-dashboard-row-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                </a>
            @empty
                <div class="admin-dashboard-empty">
                    <strong>Belum ada pesanan</strong>
                    <span>Pesanan terbaru akan muncul di sini.</span>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
