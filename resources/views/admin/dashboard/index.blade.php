@extends('layouts.admin')

@section('content')
<header class="admin-toolbar admin-page-header">
    <div>
        <span class="eyebrow">Ringkasan operasional</span>
        <h1>Dashboard BLOOMÉ</h1>
        <p class="muted">Pantau pesanan, rekap lokasi, produk best seller, dan aktivitas pelanggan.</p>
    </div>
    <div class="table-actions">
        <a class="button button-secondary chat-small-button" href="{{ route('admin.chat.index') }}">Buka Live Chat</a>
        <a class="button chat-small-button" href="{{ route('admin.orders.index') }}">Kelola Pesanan</a>
    </div>
</header>

<form class="admin-filter-form admin-filter-form--reports" method="GET" action="{{ route('admin.dashboard') }}">
    <label>
        Lokasi pesanan
        <select name="location">
            <option value="">Semua lokasi</option>
            @foreach($report['location_options'] as $locationOption)
                @php($locationValue = $locationOption === \App\Models\Order::UNASSIGNED_LOCATION_LABEL ? '__unassigned' : $locationOption)
                <option value="{{ $locationValue }}" @selected(($filters['location'] ?? '') === $locationValue)>{{ $locationOption }}</option>
            @endforeach
        </select>
    </label>
    <label>
        Tanggal mulai
        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
    </label>
    <label>
        Tanggal akhir
        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
    </label>
    <button class="button" type="submit">Terapkan filter</button>
    @if(($filters['location'] ?? null) || ($filters['date_from'] ?? null) || ($filters['date_to'] ?? null))
        <a class="chat-inline-link" href="{{ route('admin.dashboard') }}">Reset filter</a>
    @endif
</form>

<div class="stat-grid stat-grid--admin">
    <article class="stat-card">
        <strong>{{ $stats['total_orders'] }}</strong>
        <span>Total pesanan pada periode/filter</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['sale_orders'] }}</strong>
        <span>Pesanan penjualan aktual</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['units_sold'] }}</strong>
        <span>Unit produk terjual</span>
    </article>
    <article class="stat-card">
        <strong>Rp {{ number_format((float) $stats['sales_revenue'], 0, ',', '.') }}</strong>
        <span>Nilai item pesanan penjualan</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['accepted_orders'] }}</strong>
        <span>Pesanan diterima owner</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['crafting_orders'] }}</strong>
        <span>Sedang dibuat</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['completed_orders'] }}</strong>
        <span>Selesai</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['rejected_orders'] }}</strong>
        <span>Ditolak</span>
    </article>
    <article class="stat-card">
        <strong>{{ $stats['unread_chats'] }}</strong>
        <span>Pesan chat belum dibaca</span>
    </article>
</div>

<div class="admin-dashboard-grid">
    <section class="admin-side-card admin-dashboard-panel">
        <header class="admin-dashboard-panel-heading">
            <div>
                <span class="eyebrow">Statistik status</span>
                <h2>Rekap status pesanan</h2>
                <p>Jumlah pesanan pada setiap status, sesuai filter aktif.</p>
            </div>
        </header>
        <ul class="admin-recap-status-list">
            @foreach($report['status_breakdown'] as $statusRow)
                <li>
                    <span class="status status--{{ $statusRow['status'] }}">{{ $statusRow['label'] }}</span>
                    <strong>{{ $statusRow['count'] }}</strong>
                </li>
            @endforeach
        </ul>
        <p class="admin-recap-note">
            Penjualan aktual dihitung dari status Diterima, Menunggu pembayaran, Diproses, Sedang Dibuat,
            Siap dikirim atau diambil, dan Selesai. Status Ditolak dan Dibatalkan selalu dikeluarkan.
        </p>
    </section>

    <section class="admin-side-card admin-dashboard-panel">
        <header class="admin-dashboard-panel-heading">
            <div>
                <span class="eyebrow">Produk terlaris</span>
                <h2>Best seller</h2>
                <p>Berdasarkan jumlah unit pada pesanan penjualan aktual.</p>
            </div>
        </header>
        <div class="admin-dashboard-list">
            @forelse($report['best_sellers'] as $bestSeller)
                <div class="admin-dashboard-row admin-recap-best-row">
                    <span class="admin-dashboard-row-main">
                        <span class="admin-recap-rank">{{ $loop->iteration }}</span>
                        <span class="admin-dashboard-row-copy">
                            <strong>{{ $bestSeller['product_name'] }}</strong>
                            <small>{{ $bestSeller['orders_count'] }} pesanan · Rp {{ number_format((float) $bestSeller['revenue'], 0, ',', '.') }}</small>
                        </span>
                    </span>
                    <span class="admin-dashboard-row-meta">
                        <strong class="admin-recap-units">{{ $bestSeller['units_sold'] }} unit</strong>
                    </span>
                </div>
            @empty
                <div class="admin-dashboard-empty">
                    <strong>Belum ada penjualan</strong>
                    <span>Best seller muncul setelah ada pesanan yang diterima/diproses.</span>
                </div>
            @endforelse
        </div>
    </section>
</div>

<section class="admin-side-card admin-recap-panel">
    <header class="admin-dashboard-panel-heading">
        <div>
            <span class="eyebrow">Rekap per lokasi</span>
            <h2>Pemesanan berdasarkan lokasi</h2>
            <p>Dikelompokkan dari kota/lokasi pengantaran yang dicantumkan pelanggan pada pesanan.</p>
        </div>
    </header>

    <div class="admin-recap-location-grid">
        @forelse($report['locations'] as $location)
            <article class="admin-recap-location-card">
                <header>
                    <div>
                        <span class="eyebrow">Lokasi</span>
                        <h3>{{ $location['label'] }}</h3>
                    </div>
                    <span class="admin-counter">{{ $location['orders_count'] }} pesanan</span>
                </header>
                <dl class="admin-recap-metrics">
                    <div><dt>Pesanan penjualan</dt><dd>{{ $location['sales_count'] }}</dd></div>
                    <div>
                        <dt>Produk terbanyak</dt>
                        <dd>
                            @if($location['best_seller'])
                                {{ $location['best_seller']['product_name'] }}
                                <small>({{ $location['best_seller']['units_sold'] }} unit)</small>
                            @else
                                Belum ada penjualan
                            @endif
                        </dd>
                    </div>
                </dl>
                <div class="admin-recap-order-list">
                    @forelse($location['orders'] as $locationOrder)
                        <a href="{{ route('admin.orders.show', $locationOrder) }}">
                            <span>
                                <strong>{{ $locationOrder->order_code }}</strong>
                                <small>{{ $locationOrder->user?->name ?? 'Pelanggan' }} · {{ $locationOrder->created_at?->format('d M Y') }}</small>
                            </span>
                            <span class="status status--{{ $locationOrder->status }}">{{ $locationOrder->statusLabel() }}</span>
                        </a>
                    @empty
                        <p class="muted">Tidak ada pesanan pada filter ini.</p>
                    @endforelse
                </div>
                <a class="chat-inline-link" href="{{ route('admin.orders.index', ['location' => $location['key']]) }}">Lihat semua pesanan lokasi ini</a>
            </article>
        @empty
            <div class="admin-dashboard-empty">
                <strong>Belum ada data lokasi</strong>
                <span>Lokasi akan tampil setelah pelanggan mengisi kota/lokasi pengantaran.</span>
            </div>
        @endforelse
    </div>
</section>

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
                            <small>{{ $order->user?->name ?? 'Pelanggan' }} · {{ $order->locationLabel() }}</small>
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
