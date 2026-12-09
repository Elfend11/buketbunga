@extends('layouts.admin')

@section('content')
<header class="admin-toolbar admin-page-header">
    <div>
        <span class="eyebrow">Review pesanan · {{ $order->order_type === \App\Models\Order::TYPE_CUSTOM ? 'Custom bouquet' : 'Katalog' }}</span>
        <h1>{{ $order->order_code }}</h1>
        <p class="muted">
            {{ $order->user?->name ?? 'Pelanggan' }}
            @if($order->user?->email) · {{ $order->user->email }} @endif
            · {{ $order->locationLabel() }}
            · Dibuat {{ $order->created_at?->format('d M Y, H:i') }}
        </p>
    </div>
    <div class="table-actions">
        @if($order->conversation)
            <a class="button button-secondary chat-small-button" href="{{ route('admin.chat.show', $order->conversation) }}">Buka Chat Pesanan</a>
        @endif
        <a class="button button-secondary chat-small-button" href="{{ route('admin.orders.index') }}">Semua Pesanan</a>
    </div>
</header>

<div class="order-detail-layout">
    <div class="order-detail-main">
        @include('admin.orders.partials.review-summary', [
            'order' => $order,
            'manageableStatuses' => $manageableStatuses,
            'returnTo' => 'order',
        ])

        <article class="order-panel">
            <h2>Riwayat status</h2>
            <ol class="order-timeline">
                @forelse($order->statusHistories as $history)
                    <li>
                        <span class="order-timeline-dot" aria-hidden="true"></span>
                        <div>
                            <strong>{{ $history->statusLabel() }}</strong>
                            <time datetime="{{ $history->created_at?->toIso8601String() }}">{{ $history->created_at?->format('d M Y, H:i') }}</time>
                            @if($history->note)<p>{{ $history->note }}</p>@endif
                        </div>
                    </li>
                @empty
                    <li class="muted">Belum ada riwayat status.</li>
                @endforelse
            </ol>
        </article>
    </div>

    <aside class="order-detail-side">
        <article class="order-panel">
            <h2>Informasi penawaran</h2>
            <dl class="order-definition-list">
                <div><dt>Status pesanan</dt><dd><span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span></dd></div>
                <div><dt>Status harga</dt><dd>{{ $order->priceStatusLabel() }}</dd></div>
                <div><dt>Lokasi</dt><dd>{{ $order->locationLabel() }}</dd></div>
                <div><dt>Harga final</dt><dd>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</dd></div>
                <div><dt>Dikirim ke customer</dt><dd>{{ $order->quote_sent_at?->format('d M Y, H:i') ?? 'Belum dikirim' }}</dd></div>
                <div><dt>Disetujui customer</dt><dd>{{ $order->quote_accepted_at?->format('d M Y, H:i') ?? 'Belum' }}</dd></div>
                <div><dt>Keputusan owner</dt><dd>
                    @if($order->owner_accepted_at)
                        Diterima · {{ $order->owner_accepted_at->format('d M Y, H:i') }}
                    @elseif($order->owner_rejected_at)
                        Ditolak · {{ $order->owner_rejected_at->format('d M Y, H:i') }}
                    @else
                        Menunggu keputusan
                    @endif
                </dd></div>
                <div><dt>Pengiriman</dt><dd>Menunggu konfirmasi</dd></div>
            </dl>
            @if($order->rejection_reason)
                <p class="order-review-note"><strong>Alasan penolakan:</strong> {{ $order->rejection_reason }}</p>
            @endif
            <p class="muted">Penawaran menjadi tahap pembayaran hanya setelah customer menyetujuinya. Biaya pengiriman tidak dimasukkan sebelum dikonfirmasi.</p>
        </article>

        <article class="order-panel">
            <h2>Riwayat harga</h2>
            <ol class="order-timeline">
                @forelse($order->priceRevisions as $revision)
                    <li>
                        <span class="order-timeline-dot" aria-hidden="true"></span>
                        <div>
                            <strong>
                                Rp {{ number_format((float) ($revision->previous_total ?? 0), 0, ',', '.') }}
                                → Rp {{ number_format((float) $revision->new_total, 0, ',', '.') }}
                            </strong>
                            <time datetime="{{ $revision->created_at?->toIso8601String() }}">{{ $revision->created_at?->format('d M Y, H:i') }}</time>
                            @if($revision->note)<p>{{ $revision->note }}</p>@endif
                        </div>
                    </li>
                @empty
                    <li class="muted">Belum ada perubahan harga pesanan.</li>
                @endforelse
            </ol>
        </article>
    </aside>
</div>
@endsection
