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
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($primaryImage->image_path) }}" alt="{{ $product->name }}">
            </div>
            @if($galleryImages->count() > 1)
                <div class="gallery-thumbnails">
                    @foreach($galleryImages as $image)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="Galeri {{ $product->name }}">
                    @endforeach
                </div>
            @endif
        @elseif($product->image_path)
            <div class="gallery-main">
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}" alt="{{ $product->name }}">
            </div>
        @else
            <div class="gallery-fallback" role="img" aria-label="Foto {{ $product->name }} belum tersedia">
                <span>BLOOMÉ</span>
                <small>Foto belum tersedia</small>
            </div>
        @endif
    </div>
    <div class="detail-summary">
        <span class="detail-category">{{ $product->category->name }}</span>
        <h1>{{ $product->name }}</h1>
        <div class="detail-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</div>
        @if($product->description)
            <p class="detail-description">{{ $product->description }}</p>
        @endif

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
                <label>
                    <input type="checkbox" name="add_on_ids[]" value="{{ $addOn->id }}">
                    {{ $addOn->name }} (+Rp {{ number_format((float) $addOn->price, 0, ',', '.') }})
                </label>
            @endforeach

            <label>
                Catatan khusus
                <textarea name="note" maxlength="1000" placeholder="Pesan kartu, warna, atau instruksi khusus"></textarea>
            </label>

            <div class="estimate-panel">
                <div class="estimate-price"><span>Estimasi harga</span><span data-estimated-total>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span></div>
                <p>Harga akhir dikonfirmasi pemilik melalui WhatsApp.</p>
                <a class="button" data-whatsapp-link href="{{ $whatsappUrl ?? '#' }}" target="_blank" rel="noopener" @if(!$whatsappUrl)aria-disabled="true"@endif>Pesan via WhatsApp</a>
                <button class="button button-secondary" type="button" data-estimator-retry hidden>Coba lagi</button>
                <p data-whatsapp-message class="muted" role="status" aria-live="polite" aria-atomic="true">
                    @if($hasRequiredOptions && !$whatsappUrl)
                        Pilih personalisasi wajib sebelum melanjutkan ke WhatsApp.
                    @elseif(!$whatsappUrl)
                        Nomor WhatsApp bisnis belum dikonfigurasi.
                    @endif
                </p>
            </div>
        </form>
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
                        @if($related->image_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($related->image_path) }}" alt="{{ $related->name }}">@else<span class="product-image-fallback">BLOOMÉ</span>@endif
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
