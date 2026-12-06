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
                <img data-gallery-main src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($primaryImage->image_path) }}" alt="{{ $product->name }}">
            </div>
            @if($galleryImages->count() > 1)
                <div class="gallery-thumbnails" role="list" aria-label="Pilih foto produk">
                    @foreach($galleryImages as $index => $image)
                        <button type="button"
                                class="gallery-thumbnail"
                                role="listitem"
                                data-gallery-thumb
                                data-image-src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}"
                                data-image-alt="Galeri {{ $product->name }} - foto {{ $index + 1 }}"
                                aria-label="Tampilkan foto {{ $index + 1 }} dari {{ $galleryImages->count() }}"
                                aria-pressed="{{ $image->is_primary || (!$primaryImage->is_primary && $index === 0) ? 'true' : 'false' }}">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="">
                        </button>
                    @endforeach
                </div>
            @endif
        @elseif($product->image_path)
            @php
                $isLocalImage = str_starts_with($product->image_path, 'demo/') || str_starts_with($product->image_path, 'bloome/');
                $productImageUrl = $isLocalImage
                    ? asset('images/' . $product->image_path)
                    : \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path);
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
            {{ $product->is_available ? 'Tersedia untuk dikonfirmasi' : 'Habis untuk sementara' }}
        </p>
        <div class="detail-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</div>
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

        @if($product->is_available)
        <form class="form-grid" data-estimator-form action="{{ route('catalog.estimate', $product->slug) }}" method="POST">
            @csrf
            @foreach($product->personalizationOptions as $option)
                <fieldset>
                    <legend>{{ $option->name }}{{ $option->is_required ? ' (wajib)' : '' }}</legend>
                    @foreach($option->values as $value)
                        @if(in_array($option->type, ['select', 'radio'], true))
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
                </fieldset>
            @endforeach

            @foreach($product->addOns as $addOn)
                @php
                    $addOnImage = $addOn->image_path
                        && \Illuminate\Support\Facades\Storage::disk('public')->exists($addOn->image_path);
                @endphp
                <label class="addon-choice{{ $addOnImage ? ' addon-choice--with-image' : '' }}">
                    <input type="checkbox" name="add_on_ids[]" value="{{ $addOn->id }}">
                    @if($addOnImage)
                        <img class="addon-choice-image" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($addOn->image_path) }}" alt="" loading="lazy">
                    @endif
                    <span>{{ $addOn->name }}</span>
                    <small>+Rp {{ number_format((float) $addOn->price, 0, ',', '.') }}</small>
                    @if($addOn->description)
                        <span class="addon-choice-description">{{ $addOn->description }}</span>
                    @endif
                </label>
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
                            @php $isLocalImage = str_starts_with($related->image_path, 'demo/') || str_starts_with($related->image_path, 'bloome/'); @endphp
                            <img src="{{ $isLocalImage ? asset('images/' . $related->image_path) : \Illuminate\Support\Facades\Storage::disk('public')->url($related->image_path) }}"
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
