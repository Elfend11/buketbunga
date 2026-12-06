@extends('layouts.admin')

@section('content')
<div class="admin-chat-workspace"
     data-chat-shell
     data-role="owner"
     data-messages-url="{{ route('admin.chat.messages', $conversation) }}"
     data-last-id="{{ $messages->last()?->id ?? 0 }}"
     data-poll-interval="4000">

    <section class="admin-chat-main">
        <div class="admin-toolbar admin-chat-toolbar">
            <div>
                <span class="eyebrow">Live chat owner</span>
                <h1>{{ $conversation->subject ?: 'Percakapan BLOOMÉ' }}</h1>
                <p class="muted">
                    {{ $conversation->user?->name ?? 'Pelanggan' }}
                    @if($conversation->user?->email) · {{ $conversation->user->email }} @endif
                </p>
            </div>
            <div class="chat-head-actions">
                <span class="status status--{{ $conversation->status }}" data-chat-status>{{ $conversation->statusLabel() }}</span>
                <a class="button button-secondary chat-small-button" href="{{ route('admin.chat.index') }}">Semua Chat</a>
            </div>
        </div>

        <div class="chat-messages admin-chat-messages" data-chat-messages role="log" aria-live="polite" aria-relevant="additions">
            @foreach($messages as $message)
                @include('partials.chat-message', [
                    'message' => $message,
                    'role' => 'owner',
                    'conversation' => $conversation,
                ])
            @endforeach
        </div>

        <div class="chat-composer">
            @if($errors->any())
                <div class="alert alert-error">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form class="chat-form" method="POST" action="{{ route('admin.chat.reply', $conversation) }}" data-chat-ajax>
                @csrf
                <label class="chat-form-field">
                    <span>Balas sebagai owner</span>
                    <textarea name="body" rows="2" maxlength="2000" required
                              placeholder="Tulis balasan untuk pelanggan..."></textarea>
                </label>
                <div class="chat-form-actions">
                    <span class="chat-form-hint">Balasan akan mengubah status menjadi terhubung dengan owner.</span>
                    <button class="button" type="submit">Kirim Balasan</button>
                </div>
            </form>

            <div class="chat-tools">
                <form class="chat-form chat-form--inline" method="POST"
                      action="{{ route('admin.chat.image', $conversation) }}"
                      enctype="multipart/form-data" data-chat-ajax>
                    @csrf
                    <label class="chat-file-field">
                        <span>Kirim foto</span>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp"
                               required data-image-input>
                    </label>
                    <div class="chat-upload" data-image-preview-wrap hidden>
                        <img class="chat-image-preview" data-image-preview alt="Pratinjau foto yang akan dikirim">
                        <div class="chat-upload-meta">
                            <span class="chat-upload-name" data-image-name></span>
                            <button class="chat-upload-remove" type="button" data-image-clear>Hapus foto</button>
                        </div>
                    </div>
                    <label class="chat-form-field chat-form-field--compact">
                        <span>Keterangan (opsional)</span>
                        <input type="text" name="caption" maxlength="500" placeholder="Contoh: contoh wrapping">
                    </label>
                    <button class="button button-secondary chat-small-button" type="submit">Kirim Foto</button>
                </form>

                <form class="chat-form chat-form--inline" method="POST"
                      action="{{ route('admin.chat.product', $conversation) }}" data-chat-ajax>
                    @csrf
                    <label class="chat-form-field chat-form-field--compact">
                        <span>Kirim kartu produk</span>
                        <select name="product_id" required>
                            <option value="">Pilih produk katalog</option>
                            @foreach($catalogProducts as $product)
                                <option value="{{ $product->id }}">{{ $product->name }} — Rp {{ number_format((float) $product->price, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="chat-form-field chat-form-field--compact">
                        <span>Pengantar (opsional)</span>
                        <input type="text" name="intro" maxlength="500" placeholder="Rekomendasi dari owner BLOOMÉ:">
                    </label>
                    <button class="button button-secondary chat-small-button" type="submit">Kirim Produk</button>
                </form>

                <details class="chat-location-details">
                    <summary class="button button-secondary chat-small-button">Kirim Lokasi Toko / Pengantaran</summary>
                    <form class="chat-form chat-location-form" method="POST"
                          action="{{ route('admin.chat.location', $conversation) }}" data-chat-ajax>
                        @csrf
                        <fieldset class="chat-radio-group">
                            <legend>Jenis lokasi</legend>
                            <label><input type="radio" name="location_type" value="store" checked> Lokasi toko</label>
                            <label><input type="radio" name="location_type" value="delivery"> Lokasi pengantaran</label>
                        </fieldset>
                        <label class="chat-form-field">
                            <span>Label lokasi (opsional)</span>
                            <input type="text" name="label" maxlength="120" placeholder="Contoh: Toko BLOOMÉ Samarinda">
                        </label>
                        <label class="chat-form-field">
                            <span>Alamat</span>
                            <textarea name="address" rows="2" maxlength="500" placeholder="Alamat toko atau titik pengantaran">{{ $storeAddress }}</textarea>
                        </label>
                        <label class="chat-form-field">
                            <span>Tautan Google Maps (opsional)</span>
                            <input type="url" name="maps_url" maxlength="500" placeholder="https://maps.google.com/...">
                        </label>
                        <button class="button chat-small-button" type="submit">Kirim Lokasi</button>
                    </form>
                </details>
            </div>
        </div>
    </section>

    <aside class="admin-chat-side">
        <article class="admin-side-card">
            <h2>Status percakapan</h2>
            <form class="form-grid admin-compact-form" method="POST" action="{{ route('admin.chat.status', $conversation) }}">
                @csrf
                @method('PATCH')
                <label>
                    Ubah status
                    <select name="status" required>
                        <option value="{{ \App\Models\Conversation::STATUS_OWNER_ACTIVE }}" @selected($conversation->status === \App\Models\Conversation::STATUS_OWNER_ACTIVE)>Terhubung dengan owner</option>
                        <option value="{{ \App\Models\Conversation::STATUS_RESOLVED }}" @selected($conversation->status === \App\Models\Conversation::STATUS_RESOLVED)>Selesai</option>
                    </select>
                </label>
                <button class="button button-secondary chat-small-button" type="submit">Perbarui Status</button>
            </form>
        </article>

        <article class="admin-side-card">
            <h2>Data pelanggan</h2>
            <dl class="order-definition-list">
                <div><dt>Nama</dt><dd>{{ $conversation->user?->name ?? '-' }}</dd></div>
                <div><dt>Email</dt><dd>{{ $conversation->user?->email ?? '-' }}</dd></div>
                <div><dt>Telepon</dt><dd>{{ $conversation->user?->phone ?: '-' }}</dd></div>
                <div><dt>Alamat</dt><dd>{{ $conversation->user?->address ?: '-' }}</dd></div>
            </dl>
        </article>

        <article class="admin-side-card">
            <div class="chat-sidebar-title-row">
                <h2>Pesanan</h2>
                <a class="chat-inline-link" href="{{ route('admin.orders.index') }}">Semua</a>
            </div>
            @forelse($orders as $order)
                <div class="admin-order-block">
                    <div class="admin-order-block-head">
                        <a class="chat-inline-link" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_code }}</a>
                        <span class="status status--{{ $order->status }}">{{ $order->statusLabel() }}</span>
                    </div>
                    <p class="muted">{{ $order->items->count() }} item · Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</p>
                    <form class="form-grid admin-compact-form" method="POST" action="{{ route('admin.orders.status', $order) }}">
                        @csrf
                        @method('PATCH')
                        <label>
                            Status pesanan
                            <select name="status" required>
                                @foreach($orderStatuses as $value => $label)
                                    <option value="{{ $value }}" @selected($order->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Total final (opsional)
                            <input type="number" name="total_amount" min="0" step="1000" value="{{ old('total_amount') }}" placeholder="Kosongkan jika tetap">
                        </label>
                        <label>
                            Catatan owner (opsional)
                            <textarea name="owner_note" maxlength="1000" rows="2"></textarea>
                        </label>
                        <button class="button button-secondary chat-small-button" type="submit">Simpan Status Pesanan</button>
                    </form>
                </div>
            @empty
                <p class="muted">Belum ada pesanan terkait percakapan ini.</p>
            @endforelse
        </article>
    </aside>
</div>
@endsection
