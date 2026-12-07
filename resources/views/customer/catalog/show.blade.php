@extends('layouts.app')

@section('content')
<section class="container detail-layout">
    <div>
        @php
            $galleryImages = $product->images;
            $primaryImage = $galleryImages->first(fn ($image) => $image->is_primary) ?? $galleryImages->first();
        @endphp
        @if($primaryImage)
            <div class="gallery-main">
                <img data-gallery-main src="{{ $primaryImage->image_url }}" alt="{{ $product->name }}">
            </div>
            @if($galleryImages->count() > 1)
                <div class="gallery-thumbnails" role="list" aria-label="Pilih foto produk">
                    @foreach($galleryImages as $index => $image)
                        <button type="button"
                                class="gallery-thumbnail"
                                role="listitem"
                                data-gallery-thumb
                                data-image-src="{{ $image->image_url }}"
                                data-image-alt="Galeri {{ $product->name }} - foto {{ $index + 1 }}"
                                aria-label="Tampilkan foto {{ $index + 1 }} dari {{ $galleryImages->count() }}"
                                aria-pressed="{{ $image->is_primary || (!$primaryImage->is_primary && $index === 0) ? 'true' : 'false' }}">
                            <img src="{{ $image->image_url }}" alt="">
                        </button>
                    @endforeach
                </div>
            @endif
        @elseif($product->image_path)
            @php
                $productImageUrl = $product->image_url;
            @endphp
            <div class="gallery-main">
                <img data-gallery-main src="{{ $productImageUrl }}"
                     alt="{{ $product->name }}"
                     width="1200" height="1600">
            </div>
        @else
            <div class="gallery-fallback" role="img" aria-label="Foto {{ $product->name }} belum tersedia">
                <span>BLOOMÉ</span>
            </div>
        @endif
    </div>
    <div class="detail-summary">
        <span class="detail-category">{{ $product->category->name }}</span>
        <h1>{{ $product->name }}</h1>
        <p class="product-status {{ $product->is_available ? 'product-status--available' : 'product-status--unavailable' }}">
            @if(!$product->price_confirmed)
                Harga dan ketersediaan perlu dikonfirmasi
            @else
                {{ $product->is_available ? 'Tersedia untuk dikonfirmasi' : 'Habis untuk sementara' }}
            @endif
        </p>
        <div class="detail-price">
            @if($product->price_confirmed)
                Rp {{ number_format((float) $product->price, 0, ',', '.') }}
            @else
                Harga perlu dikonfirmasi
            @endif
        </div>
        @if($product->description)
            <p class="detail-description">{{ $product->description }}</p>
        @endif

        @if($errors->any())
            <div class="alert alert-error">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @if($product->is_available && $product->price_confirmed)
        <form class="form-grid" data-estimator-form action="{{ route('catalog.estimate', $product->slug) }}" method="POST">
            @csrf
            @foreach($product->personalizationOptions as $option)
                <fieldset>
                    <legend>{{ $option->name }}{{ $option->is_required ? ' (wajib)' : '' }}</legend>
                    @if($option->type === 'select')
                        <label class="catalog-option-select">
                            <span class="sr-only">{{ $option->name }}</span>
                            <select name="option_value_ids[{{ $option->id }}]" @if($option->is_required)required @endif>
                                <option value="">Pilih {{ strtolower($option->name) }}</option>
                                @foreach($option->values as $value)
                                    <option value="{{ $value->id }}">
                                        {{ $value->value_name }}@if((float) $value->additional_price > 0) — +Rp {{ number_format((float) $value->additional_price, 0, ',', '.') }}@endif
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        @foreach($option->values as $value)
                        @if($option->type === 'radio')
                            <label class="choice-row">
                                <input type="radio"
                                       name="option_value_ids[{{ $option->id }}]"
                                       value="{{ $value->id }}">
                                <span>{{ $value->value_name }}</span>
                                @if((float) $value->additional_price > 0)
                                    <small>+Rp {{ number_format((float) $value->additional_price, 0, ',', '.') }}</small>
                                @endif
                            </label>
                        @else
                            <label class="choice-row">
                                <input type="checkbox"
                                       name="option_value_ids[]"
                                       value="{{ $value->id }}">
                                <span>{{ $value->value_name }}</span>
                                @if((float) $value->additional_price > 0)
                                    <small>+Rp {{ number_format((float) $value->additional_price, 0, ',', '.') }}</small>
                                @endif
                            </label>
                        @endif
                        @endforeach
                    @endif
                </fieldset>
            @endforeach

            <label>
                Jumlah buket
                <input type="number" name="quantity" value="1" min="1" max="50">
            </label>

            <label>
                Catatan khusus
                <textarea name="note" maxlength="1000" placeholder="Pesan kartu, warna, atau instruksi khusus"></textarea>
            </label>

            <div class="estimate-panel">
                <div class="estimate-price"><span>Estimasi harga</span><span data-estimated-total>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span></div>
                <p>Lanjutkan pilihan ini ke ruang chat BLOOMÉ untuk konfirmasi dan pemesanan dengan owner.</p>
                <a class="button" data-chat-order-link href="{{ $chatOrderUrl ?? '#' }}" @if(!$chatOrderUrl)aria-disabled="true"@endif>Pesan lewat Chat</a>
                <button class="button button-secondary" type="button" data-estimator-retry hidden>Coba lagi</button>
                <p data-estimator-message class="muted" role="status" aria-live="polite" aria-atomic="true">
                    @if($hasRequiredOptions && !$chatOrderUrl)
                        Pilih personalisasi wajib sebelum melanjutkan ke chat pemesanan.
                    @elseif(!Auth::guard('web')->check())
                        Anda akan diminta masuk atau mendaftar sebelum ruang chat pemesanan dibuka.
                    @endif
                </p>
            </div>
        </form>
        @else
            <div class="unavailable-panel" role="status">
                <p>Rangkaian ini belum tersedia untuk dikonfigurasi atau dipesan sementara waktu.</p>
                <a class="button button-secondary" href="{{ route('catalog.index') }}">Lihat rangkaian lain</a>
            </div>
        @endif
    </div>
</section>

@if($relatedProducts->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="section-heading"><div><span class="eyebrow">Pilihan serupa</span><h2>Buket lainnya</h2></div></div>
        <div class="product-grid">
            @foreach($relatedProducts as $related)
                <article class="product-card">
                    <a class="product-image" href="{{ route('catalog.show', $related->slug) }}">
                        @if($related->image_path)
                                <img src="{{ $related->image_url }}"
                                 alt="{{ $related->name }}"
                                 width="1200" height="1600" loading="lazy" decoding="async">
                        @else
                            <span class="product-image-fallback">BLOOMÉ</span>
                        @endif
                    </a>
                    <div class="product-card-body">
                        <h3><a href="{{ route('catalog.show', $related->slug) }}">{{ $related->name }}</a></h3>
                        <div class="product-meta"><span class="product-category">{{ $related->category->name }}</span><span class="product-price">Rp {{ number_format((float) $related->price, 0, ',', '.') }}</span></div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
