@extends('layouts.app')

@section('content')
@php
    $galleryImages = $product->images;
    $primaryImage = $galleryImages->first(fn ($image) => $image->is_primary) ?? $galleryImages->first();
    $imageUrl = $primaryImage?->image_url ?? $product->image_url;
@endphp
<section class="page-header">
    <div class="container">
        <span class="eyebrow">Konfirmasi pilihan</span>
        <h1>Pesanan katalog</h1>
        <p>Tinjau pilihan ini sebelum draft dikirim ke ruang chat owner.</p>
    </div>
</section>

<section class="container section">
    <article class="order-panel">
        <div class="order-panel-head">
            <h2>{{ $product->name }}</h2>
            <span class="product-category">{{ $product->category->name }}</span>
        </div>
        @if($imageUrl)
            <img class="order-review-product-image" src="{{ $imageUrl }}" alt="{{ $product->name }}">
        @endif
        <p>{{ $product->description }}</p>
        <dl class="order-definition-list">
            <div>
                <dt>Jumlah</dt>
                <dd>{{ $quantity }} buket</dd>
            </div>
            <div>
                <dt>Harga dasar per buket</dt>
                <dd>Rp {{ number_format((float) $estimate['base_price'], 0, ',', '.') }}</dd>
            </div>
            @if($selectedOptions->isNotEmpty())
                <div>
                    <dt>Personalisasi</dt>
                    <dd>
                        @foreach($selectedOptions as $option)
                            <span>{{ $option['option_name'] }}: {{ $option['value_name'] }}</span>
                            @if((float) $option['additional_price'] > 0)
                                <small>+Rp {{ number_format((float) $option['additional_price'], 0, ',', '.') }}</small>
                            @endif
                            @unless($loop->last)<br>@endunless
                        @endforeach
                    </dd>
                </div>
            @endif
            <div>
                <dt>Estimasi pilihan</dt>
                <dd><strong>Rp {{ number_format((float) $estimate['total'], 0, ',', '.') }}</strong></dd>
            </div>
            @if($note !== '')
                <div>
                    <dt>Catatan</dt>
                    <dd>{{ $note }}</dd>
                </div>
            @endif
        </dl>
        <p class="muted">Ini masih estimasi. Harga dan ketersediaan final dikirim owner sebagai penawaran yang perlu kamu setujui.</p>

        <form method="POST" action="{{ route('chat.order.create') }}" class="order-action-form">
            @csrf
            <input type="hidden" name="product" value="{{ $product->slug }}">
            @if($intentId)
                <input type="hidden" name="intent" value="{{ $intentId }}">
            @endif
            <input type="hidden" name="quantity" value="{{ $quantity }}">
            @foreach($optionIds as $optionId)
                <input type="hidden" name="option_value_ids[]" value="{{ $optionId }}">
            @endforeach
            @if($note !== '')
                <input type="hidden" name="note" value="{{ $note }}">
            @endif
            <button class="button" type="submit">Kirim Draft ke Chat</button>
            <a class="button button-secondary" href="{{ route('catalog.show', $product->slug) }}">Kembali ke Produk</a>
        </form>
    </article>
</section>
@endsection
