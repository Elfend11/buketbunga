@extends('layouts.admin')

@section('content')
<header class="admin-toolbar admin-page-header">
    <div>
        <h1>Live Chat Pelanggan</h1>
        <p class="muted">Balas percakapan pelanggan, kirim foto/produk, dan bagikan lokasi toko dari satu dashboard.</p>
    </header>
    <div class="table-actions">
        <span class="admin-counter">{{ $totalUnread }} pesan belum dibaca</span>
        @if($pendingOrderReviews > 0)
            <span class="admin-status-pill is-required"><span aria-hidden="true"></span>{{ $pendingOrderReviews }} pesanan perlu ditinjau</span>
        @endif
    </div>
</div>

<form class="admin-filter-form" method="GET" action="{{ route('admin.chat.index') }}">
    <label>
        Cari pelanggan / pesanan
        <input type="search" name="q" value="{{ $search }}" placeholder="Nama, email, subjek, atau kode pesanan">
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
        <a class="chat-inline-link" href="{{ route('admin.chat.index') }}">Reset filter</a>
    @endif
</form>

@if($conversations->isEmpty())
    <div class="empty-state">
        <h2>Belum ada percakapan</h2>
        <p>Percakapan pelanggan akan muncul di sini setelah mereka memulai chat dari website.</p>
    </div>
@else
    <div class="admin-chat-list">
        @foreach($conversations as $item)
            <a class="admin-chat-row {{ $item->owner_unread_count > 0 ? 'has-unread' : '' }} {{ $item->latestOrder && $item->latestOrder->status === \App\Models\Order::STATUS_PENDING_OWNER ? 'has-order-review' : '' }}"
               href="{{ route('admin.chat.show', $item) }}">
                <span class="admin-chat-avatar">{{ $item->user?->initials() ?? 'PL' }}</span>
                <span class="admin-chat-row-main">
                    <span class="admin-chat-row-top">
                        <strong>{{ $item->user?->name ?? 'Pelanggan' }}</strong>
                        <span class="status status--{{ $item->status }}">{{ $item->statusLabel() }}</span>
                    </span>
                    <span class="admin-chat-subject">{{ $item->subject ?: 'Konsultasi BLOOMÉ' }}</span>
                    <span class="admin-chat-preview">{{ $item->last_message_preview ?: 'Belum ada pesan.' }}</span>
                    <span class="admin-chat-meta">
                        <span>{{ $item->user?->email }}</span>
                        @if($item->latestOrder)
                            <span>Pesanan {{ $item->latestOrder->order_code }} · {{ $item->latestOrder->statusLabel() }}</span>
                            @if($item->latestOrder->status === \App\Models\Order::STATUS_PENDING_OWNER)
                                <span class="admin-status-pill is-required"><span aria-hidden="true"></span>Perlu ditinjau</span>
                            @endif
                        @endif
                    </span>
                </span>
                <span class="admin-chat-row-side">
                    <time>{{ $item->last_message_at?->format('d M H:i') ?? '' }}</time>
                    @if($item->owner_unread_count > 0)
                        <span class="chat-unread">{{ $item->owner_unread_count }}</span>
                    @endif
                </span>
            </a>
        @endforeach
    </div>

    @include('admin.partials.pagination', ['paginator' => $conversations, 'label' => 'chat'])
@endif
@endsection
