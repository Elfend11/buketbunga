@extends('layouts.app')

@section('content')
<section class="page-header">
    <div class="container">
        <h1>Katalog Buket</h1>
        <p>Rangkaian untuk perayaan, ucapan, dan cerita yang ingin disampaikan secara hangat.</p>
    </div>
</section>
<section class="container">
    <div class="catalog-toolbar">
        <form class="filter-form" method="GET">
            <label>Kategori
            <select name="kategori">
                <option value="">Semua kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->slug }}" @selected(request('kategori') === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
            </label>
            <label>Urutan
                <select name="sort">
                    <option value="terbaru" @selected(request('sort', 'terbaru') === 'terbaru')>Terbaru</option>
                    <option value="termurah" @selected(request('sort') === 'termurah')>Harga terendah</option>
                    <option value="termahal" @selected(request('sort') === 'termahal')>Harga tertinggi</option>
                </select>
            </label>
            <button class="button" type="submit">Tampilkan</button>
        </form>
        <span class="catalog-count">{{ $products->total() }} rangkaian</span>
    </div>
    <div class="product-grid">
        @forelse($products as $product)
            <article class="product-card">
                <a class="product-image" href="{{ route('catalog.show', $product->slug) }}">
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
            <div class="empty-state"><p>Tidak ada produk yang cocok. Coba kategori lain.</p></div>
        @endforelse
    </div>
    {{ $products->links() }}
</section>
@endsection
