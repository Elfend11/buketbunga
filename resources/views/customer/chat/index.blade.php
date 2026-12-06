@extends('layouts.app')

@section('content')
<section class="chat-page">
    <div class="container chat-shell"
         data-chat-shell
         data-role="customer"
         data-messages-url="{{ route('chat.messages', $conversation) }}"
         data-last-id="{{ $messages->last()?->id ?? 0 }}"
         data-poll-interval="4000">

        <aside class="chat-sidebar" id="customer-chat-sidebar" data-chat-sidebar aria-label="Daftar percakapan dan pesanan">
            <div class="chat-sidebar-head">
                <div>
                    <span class="eyebrow">Ruang chat</span>
                    <strong>{{ Auth::guard('web')->user()->name }}</strong>
                </div>
                <a class="chat-icon-button" href="{{ route('chat.start', ['new' => 1]) }}" title="Mulai percakapan baru" aria-label="Mulai percakapan baru">+</a>
            </div>

            <div class="chat-sidebar-section">
                <h2 class="chat-sidebar-title">Percakapan</h2>
                <div class="chat-conversation-list">
                    @forelse($conversations as $item)
                        <a class="chat-conversation-item {{ $item->id === $conversation->id ? 'is-active' : '' }}"
                           href="{{ route('chat.show', $item) }}">
                            <span class="chat-conversation-subject">{{ $item->subject ?: 'Percakapan BLOOMÉ' }}</span>
                            <span class="chat-conversation-preview">{{ $item->last_message_preview ?: 'Belum ada pesan.' }}</span>
                            <span class="chat-conversation-meta">
                                <span>{{ $item->last_message_at?->format('d M H:i') ?? '' }}</span>
                                @if($item->customer_unread_count > 0)
                                    <span class="chat-unread">{{ $item->customer_unread_count }}</span>
                                @endif
                            </span>
                        </a>
                    @empty
                        <p class="muted">Belum ada percakapan.</p>
                    @endforelse
                </div>
            </div>

            <div class="chat-sidebar-section">
                <div class="chat-sidebar-title-row">
                    <h2 class="chat-sidebar-title">Pesanan</h2>
                    <a class="chat-inline-link" href="{{ route('orders.index') }}">Semua</a>
                </div>
                <div class="chat-order-list">
                    @forelse($orders as $order)
                        <a class="chat-order-item" href="{{ route('orders.show', $order) }}">
                            <span>
                                <strong>{{ $order->order_code }}</strong>
                                <small>{{ $order->statusLabel() }}</small>
                            </span>
                            <span class="chat-order-item-total">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                        </a>
                    @empty
                        <p class="muted">Belum ada draft pesanan di percakapan ini.</p>
                    @endforelse
                </div>
            </div>
        </aside>

        <section class="chat-panel">
            <header class="chat-panel-head">
                <div>
                    <span class="eyebrow">BLOOMÉ — Flowers &amp; Stories</span>
                    <h1>{{ $conversation->subject ?: 'Konsultasi & Pemesanan' }}</h1>
                    <p class="chat-status-line">
                        <span class="status status--{{ $conversation->status }}" data-chat-status>{{ $conversation->statusLabel() }}</span>
                        <span class="muted">Asisten BLOOMÉ membantu memilih buket; owner membalas langsung di chat ini.</span>
                    </p>
                </div>
                <div class="chat-head-actions">
                    <button class="chat-sidebar-toggle" type="button" data-chat-sidebar-toggle
                            aria-expanded="false" aria-controls="customer-chat-sidebar">
                        Percakapan
                    </button>
                    <a class="button button-secondary chat-small-button" href="{{ route('catalog.index') }}">Lihat Katalog</a>
                    <form method="POST" action="{{ route('chat.menu', $conversation) }}" data-chat-ajax>
                        @csrf
                        <input type="hidden" name="choice" value="menu">
                        <button class="button chat-small-button" type="submit">Menu Layanan</button>
                    </form>
                </div>
            </header>

            <div id="chat-vue-root"
                 data-messages-url="{{ route('chat.messages', $conversation) }}"
                 data-conversation-id="{{ $conversation->id }}"
                 data-last-id="{{ $messages->last()?->id ?? 0 }}"
                 data-poll-interval="4000"
                 data-initial-messages='{{ json_encode($messages->map(function ($m) {
                     return [
                         'id' => $m->id,
                         'message_type' => $m->message_type,
                         'sender_type' => $m->sender_type,
                         'body' => $m->body,
                         'created_at' => $m->created_at?->toIso8601String(),
                         'attachment_path' => $m->attachment_path,
                         'attachment_url' => $m->attachment_path ? route('chat.attachment', [$conversation, $m]) : null,
                         'metadata' => is_array($m->metadata) ? $m->metadata : [],
                     ];
                 })) }}'>
            </div>
        </section>
    </div>
</section>
@endsection

@push('scripts')
    @vite(['resources/js/chat.js'])
@endpush
