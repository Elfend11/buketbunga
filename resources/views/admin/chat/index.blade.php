@extends('layouts.admin')

@section('content')
<div class="admin-toolbar">
    <div>
        <h1>Live Chat Pelanggan</h1>
        <p class="muted">Balas percakapan pelanggan, kirim foto/produk, dan bagikan lokasi toko dari satu dashboard.</p>
    </div>
    <span class="admin-counter">{{ $totalUnread }} pesan belum dibaca</span>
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
            <a class="admin-chat-row {{ $item->owner_unread_count > 0 ? 'has-unread' : '' }}"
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

    @if($conversations->hasPages())
        <nav class="catalog-pagination" aria-label="Navigasi halaman chat">
            <div>
                @if($conversations->onFirstPage())
                    <span aria-disabled="true">Sebelumnya</span>
                @else
                    <a href="{{ $conversations->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                @endif
                <span aria-current="page">Halaman {{ $conversations->currentPage() }} dari {{ $conversations->lastPage() }}</span>
                @if($conversations->hasMorePages())
                    <a href="{{ $conversations->nextPageUrl() }}" rel="next">Berikutnya</a>
                @else
                    <span aria-disabled="true">Berikutnya</span>
                @endif
            </div>
        </nav>
    @endif
@endif
@endsection
