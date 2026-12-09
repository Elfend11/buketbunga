@extends('layouts.admin')

@section('content')
<header class="admin-toolbar admin-page-header">
    <div>
        <h1>Live Chat Pelanggan</h1>
        <p class="muted">Satu kartu untuk setiap pelanggan. Buka kartu untuk melihat sesi percakapan dan pesanan terkait secara terpisah.</p>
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

@if($customers->isEmpty())
    <div class="empty-state">
        <h2>Belum ada percakapan</h2>
        <p>Percakapan pelanggan akan muncul di sini setelah mereka memulai chat dari website.</p>
    </div>
@else
    <div class="admin-customer-list">
        @foreach($customers as $customer)
            @php
                $user = $customer['user'];
                $sessions = $customer['sessions'];
                $latestSession = $customer['latest_session'];
                $latestOrder = $customer['latest_order'];
                $hasUnread = $customer['unread_total'] > 0;
                $needsReview = $latestOrder && $latestOrder->status === \App\Models\Order::STATUS_PENDING_OWNER;
            @endphp
            <details class="admin-customer-card {{ $hasUnread ? 'has-unread' : '' }}"
                     @if($search !== '' || $statusFilter) open @endif>
                <summary class="admin-customer-summary">
                    <span class="admin-chat-avatar">{{ $user?->initials() ?? 'PL' }}</span>
                    <span class="admin-customer-main">
                        <span class="admin-customer-top">
                            <strong>{{ $user?->name ?? 'Pelanggan' }}</strong>
                            <span class="admin-counter">{{ $customer['session_count'] }} sesi</span>
                            @if($needsReview)
                                <span class="admin-status-pill is-required"><span aria-hidden="true"></span>Perlu ditinjau</span>
                            @endif
                        </span>
                        <span class="admin-customer-email">{{ $user?->email }}</span>
                        <span class="admin-customer-preview">{{ $latestSession?->last_message_preview ?: 'Belum ada pesan.' }}</span>
                        <span class="admin-customer-meta">
                            @if($latestSession)
                                <span class="status status--{{ $latestSession->status }}">{{ $latestSession->statusLabel() }}</span>
                            @endif
                            @if($latestOrder)
                                <span>Pesanan terbaru {{ $latestOrder->order_code }} · {{ $latestOrder->statusLabel() }}</span>
                            @endif
                            <span>{{ $sessions->pluck('orders')->flatten()->unique('id')->count() }} pesanan terkait</span>
                        </span>
                    </span>
                    <span class="admin-customer-side">
                        <time>{{ $customer['latest_at'] ? \Illuminate\Support\Carbon::parse($customer['latest_at'])->format('d M H:i') : '' }}</time>
                        @if($hasUnread)
                            <span class="chat-unread">{{ $customer['unread_total'] }}</span>
                        @endif
                        <span class="admin-customer-toggle-label">Lihat sesi</span>
                    </span>
                </summary>

                <div class="admin-customer-sessions">
                    <div class="admin-customer-sessions-heading">
                        <div>
                            <h2>Riwayat sesi pelanggan</h2>
                            <p>Setiap sesi dibuka terpisah agar pesan, status, dan pesanan tidak tercampur.</p>
                        </div>
                        <span class="admin-counter">{{ $sessions->count() }} sesi</span>
                    </div>

                    @foreach($sessions as $session)
                        <article class="admin-chat-session {{ $session->owner_unread_count > 0 ? 'has-unread' : '' }}">
                            <div class="admin-chat-session-main">
                                <div class="admin-chat-session-top">
                                    <strong>Sesi #{{ $session->id }}</strong>
                                    <span class="status status--{{ $session->status }}">{{ $session->statusLabel() }}</span>
                                    @if($session->owner_unread_count > 0)
                                        <span class="chat-unread">{{ $session->owner_unread_count }} baru</span>
                                    @endif
                                </div>
                                <span class="admin-chat-subject">{{ $session->subject ?: 'Konsultasi BLOOMÉ' }}</span>
                                <span class="admin-chat-session-preview">{{ $session->last_message_preview ?: 'Belum ada pesan.' }}</span>
                                <span class="admin-chat-meta">
                                    <span>Dibuka {{ $session->created_at?->format('d M Y, H:i') }}</span>
                                    @if($session->last_message_at)
                                        <span>Pesan terakhir {{ $session->last_message_at->format('d M Y, H:i') }}</span>
                                    @endif
                                </span>
                                @if($session->orders->isNotEmpty())
                                    <div class="admin-chat-session-orders">
                                        @foreach($session->orders as $sessionOrder)
                                            <a class="admin-chat-order-link" href="{{ route('admin.orders.show', $sessionOrder) }}">
                                                <span>{{ $sessionOrder->order_code }}</span>
                                                <small>{{ $sessionOrder->statusLabel() }}</small>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="admin-chat-session-actions">
                                <a class="button button-secondary chat-small-button" href="{{ route('admin.chat.show', $session) }}">Buka sesi</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </details>
        @endforeach
    </div>

    @include('admin.partials.pagination', ['paginator' => $customers, 'label' => 'pelanggan'])
@endif
@endsection
