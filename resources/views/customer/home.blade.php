@extends('layouts.app')

@section('content')
@php
    $featuredCards = $featuredProducts->take(4)->map(function ($product) {
        $imagePath = $product->image_path;
        $isStaticImage = is_string($imagePath)
            && (str_starts_with($imagePath, 'demo/') || str_starts_with($imagePath, 'bloome/'));
        $imageExists = $imagePath && (
            $isStaticImage
                ? is_file(public_path('images/' . $imagePath))
                : \Illuminate\Support\Facades\Storage::disk('public')->exists($imagePath)
        );
        return [
            'name' => $product->name,
            'slug' => $product->slug,
            'price' => $product->price,
            'category' => $product->category->name,
            'image_url' => $imageExists
                ? ($isStaticImage
                    ? asset('images/' . $imagePath)
                    : \Illuminate\Support\Facades\Storage::disk('public')->url($imagePath))
                : null,
            'image_alt' => $imageExists ? $product->name : null,
            'href' => route('catalog.show', $product->slug),
            'action_label' => 'Lihat detail',
        ];
    });

@endphp
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">BLOOMÉ — Flowers &amp; Stories</span>
            <h1>Dirangkai untuk momen yang berarti.</h1>
            <p>Temukan buket yang dirangkai dengan detail personal, lalu diskusikan pilihan, ketersediaan, dan pengiriman langsung dengan pemilik.</p>
            <div class="hero-actions">
                <a class="button" href="{{ route('catalog.index') }}">Temukan Buket</a>
            </div>
        </div>
        @if($photoSlides->isNotEmpty())
        <figure class="hero-feature">
            @include('customer.partials.photo-slideshow', [
                'slides' => $photoSlides,
                'label' => 'Rangkaian bunga di beranda',
            ])
            <figcaption class="hero-photo-caption">BLOOMÉ <span>Flowers &amp; Stories</span></figcaption>
        </figure>
        @endif
    </div>
</section>
@if($featuredCards->isNotEmpty())
<section class="section home-featured-section">
    <div class="container">
        <div class="section-heading">
            <div><span class="eyebrow">Pilihan rangkaian</span><h2>Buket unggulan</h2></div>
            <a class="text-link" href="{{ route('catalog.index') }}">Lihat seluruh katalog</a>
        </div>
        <div class="product-grid">
            @foreach($featuredCards as $product)
                <article class="product-card">
                    <a class="product-image" href="{{ $product['href'] }}" aria-label="{{ $product['action_label'] }}: {{ $product['name'] }}">
                        @if($product['image_url'])
                            <img src="{{ $product['image_url'] }}"
                                 alt="{{ $product['image_alt'] }}"
                                 width="768" height="1024" loading="lazy" decoding="async">
                        @else
                            <span class="product-image-fallback">BLOOMÉ</span>
                        @endif
                    </a>
                    <div class="product-card-body">
                        <h3><a href="{{ $product['href'] }}">{{ $product['name'] }}</a></h3>
                        <div class="product-meta">
                            <span class="product-category">{{ $product['category'] }}</span>
                            <span class="product-price">Rp {{ number_format((float) $product['price'], 0, ',', '.') }}</span>
                        </div>
                        <a class="product-card-link" href="{{ $product['href'] }}">{{ $product['action_label'] }}</a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
