@extends('layouts.app')

@section('content')
@php
    $featuredProduct = $featuredProducts->first();
    $featuredImagePath = $featuredProduct?->image_path;
    $featuredImageIsDemo = is_string($featuredImagePath) && str_starts_with($featuredImagePath, 'demo/');
    $featuredImageExists = $featuredImagePath && (
        $featuredImageIsDemo
            ? is_file(public_path('images/' . $featuredImagePath))
            : \Illuminate\Support\Facades\Storage::disk('public')->exists($featuredImagePath)
    );
    $featuredImageUrl = $featuredImageExists
        ? ($featuredImageIsDemo
            ? asset('images/' . $featuredImagePath)
            : \Illuminate\Support\Facades\Storage::disk('public')->url($featuredImagePath))
        : asset('images/demo/flowers/buket-pastel.webp');
    $featuredImageAlt = $featuredImageExists
        ? ($featuredImageIsDemo
            ? 'Foto demonstrasi untuk ' . $featuredProduct->name . ', bukan foto asli BLOOMÉ'
            : $featuredProduct->name)
        : 'Foto demonstrasi buket mawar bernuansa pastel, bukan foto produk asli BLOOMÉ';
@endphp
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">BLOOMÉ — Flowers & Stories</span>
            <h1>Dirangkai untuk momen yang berarti.</h1>
            <p>Temukan buket yang dirangkai dengan detail personal, lalu diskusikan pilihan, ketersediaan, dan pengiriman langsung dengan pemilik.</p>
            <a class="button" href="{{ route('catalog.index') }}">Temukan Buket</a>
        </div>
        <figure class="hero-feature{{ (!$featuredImageExists || $featuredImageIsDemo) ? ' hero-feature--collage' : '' }}">
            <img src="{{ $featuredImageUrl }}"
                 alt="{{ $featuredImageAlt }}"
                 width="{{ str_ends_with((string) $featuredImagePath, 'mawar-merah.webp') ? 768 : 1600 }}"
                 height="{{ str_ends_with((string) $featuredImagePath, 'mawar-merah.webp') ? 1024 : 900 }}"
                 fetchpriority="high" decoding="async">
            @if(!$featuredImageExists || $featuredImageIsDemo)
                <div class="hero-photo-collage-side">
                    <img src="{{ asset('images/demo/flowers/tulip-closeup.webp') }}"
                         alt="Foto demonstrasi bunga tulip warna-warni"
                         width="1600" height="1200" decoding="async">
                    <img src="{{ asset('images/demo/flowers/mixed-rose-bouquet.webp') }}"
                         alt="Foto demonstrasi buket mawar merah muda dan bunga ungu"
                         width="1038" height="1415" decoding="async">
                </div>
            @endif
            @if(!$featuredImageExists || $featuredImageIsDemo)
                <figcaption class="demo-image-label">Foto demonstrasi · bukan foto asli BLOOMÉ</figcaption>
            @endif
        </figure>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="section-heading">
            <div><span class="eyebrow">Pilihan untuk setiap cerita</span><h2>Temukan koleksi</h2></div>
            <a class="text-link" href="{{ route('catalog.index') }}">Lihat seluruh katalog</a>
        </div>
        <div class="category-grid">
            @forelse($categories as $category)
                <a class="category-card" href="{{ route('catalog.index', ['kategori' => $category->slug]) }}">
                    <h3>{{ $category->name }}</h3>
                    <p>{{ $category->available_products_count }} produk tersedia</p>
                </a>
            @empty
                <p>Belum ada kategori yang terdaftar.</p>
            @endforelse
        </div>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="section-heading">
            <div><span class="eyebrow">Rangkaian pilihan</span><h2>Buket unggulan</h2></div>
        </div>
        <div class="product-grid">
            @forelse($featuredProducts as $product)
                <article class="product-card">
                    <a class="product-image" href="{{ route('catalog.show', $product->slug) }}" aria-label="Lihat {{ $product->name }}">
                        @if($product->image_path)
                            @php $isDemoImage = str_starts_with($product->image_path, 'demo/'); @endphp
                            <img src="{{ $isDemoImage ? asset('images/' . $product->image_path) : \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}"
                                 alt="{{ $isDemoImage ? 'Foto demonstrasi ' . $product->name . ', bukan foto asli BLOOMÉ' : $product->name }}"
                                 loading="lazy" decoding="async">
                            @if($isDemoImage)
                                <span class="demo-image-label" aria-hidden="true">Foto demonstrasi</span>
                            @endif
                        @else
                            <span class="product-image-fallback">BLOOMÉ</span>
                        @endif
                    </a>
                    <div class="product-card-body">
                        <h3><a href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a></h3>
                        <div class="product-meta">
                            <span class="product-category">{{ $product->category->name }}</span>
                            <span class="product-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty-state"><p>Belum ada produk yang tersedia.</p></div>
            @endforelse
        </div>
    </div>
</section>
<section class="section story-section">
    <div class="container story-grid">
        <div class="story-visual" aria-hidden="true"><span>B</span><small>Flowers & Stories</small></div>
        <div class="story-copy">
            <span class="eyebrow">Dibuat personal</span>
            <h2>Setiap rangkaian membawa makna.</h2>
            <p>Pilih buket, sesuaikan detail, dan bicarakan keinginan Anda langsung dengan pemilik. Harga dan ketersediaan akan dikonfirmasi melalui WhatsApp sebelum pengiriman.</p>
            <a class="text-link" href="{{ route('custom.create') }}">Diskusikan rancangan custom</a>
        </div>
    </div>
</section>
@endsection
