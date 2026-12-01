@extends('layouts.app')

@section('content')
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">BLOOMÉ — Flowers & Stories</span>
            <h1>Dirangkai untuk momen yang berarti.</h1>
            <p>Temukan buket yang dirangkai dengan detail personal, lalu diskusikan pilihan, ketersediaan, dan pengiriman langsung dengan pemilik.</p>
            <a class="button" href="{{ route('catalog.index') }}">Temukan Buket</a>
        </div>
        <div class="hero-feature" aria-label="Sorotan katalog">
            @if($featuredProducts->first()?->image_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($featuredProducts->first()->image_path) }}" alt="{{ $featuredProducts->first()->name }}">
            @else
                <div class="hero-feature-mark"><span>B</span><small>Flowers & Stories</small></div>
            @endif
        </div>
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
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}" alt="{{ $product->name }}">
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
