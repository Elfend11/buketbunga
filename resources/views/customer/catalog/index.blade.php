@extends('layouts.app')

@section('content')
<section class="page-header catalog-page-header">
    <div class="container">
        <div>
            <span class="eyebrow">Flowers &amp; Stories</span>
            <h1>Katalog Buket</h1>
            <p>Rangkaian untuk perayaan, ucapan, dan cerita yang ingin disampaikan secara hangat.</p>
        </div>
        <figure class="catalog-photo">
            @include('customer.partials.photo-slideshow', [
                'slides' => config('catalog.hero_slides'),
                'label' => 'Rangkaian bunga di katalog',
            ])
        </figure>
    </div>
</section>
<section class="container catalog-content">
    <div class="catalog-toolbar">
        <form class="filter-form catalog-filter-form" method="GET" action="{{ route('catalog.index') }}">
            <label class="catalog-search-field">
                Cari rangkaian
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau jenis bunga" autocomplete="off">
            </label>
            <label>
                Kategori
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
            <button class="button" type="submit">Terapkan</button>
        </form>
        <div class="catalog-results">
            <p class="catalog-count" role="status" aria-live="polite">
                {{ $products->total() }} rangkaian ditemukan
            </p>
            @if(request()->filled('q') || request()->filled('kategori') || request()->filled('sort'))
                <a class="catalog-reset" href="{{ route('catalog.index') }}">Hapus filter</a>
            @endif
        </div>
    </div>
    <div class="product-grid">
        @forelse($products as $product)
            @php
                $imagePath = $product->image_path;
                $isLocalImage = is_string($imagePath)
                    && (str_starts_with($imagePath, 'demo/') || str_starts_with($imagePath, 'bloome/'));
                $isLocalProduct = $isDemoCatalog;
            @endphp
            <article class="product-card" id="product-{{ $product->slug }}" tabindex="-1">
                @if($isLocalProduct)
                    <div class="product-image">
                @else
                    <a class="product-image" href="{{ route('catalog.show', $product->slug) }}" aria-label="Lihat {{ $product->name }}{{ $product->is_available ? '' : ', tidak tersedia' }}">
                @endif
                    @unless($isLocalProduct)
                        <span class="availability-badge {{ $product->is_available ? 'availability-badge--available' : 'availability-badge--unavailable' }}">
                            {{ $product->is_available ? 'Tersedia' : 'Habis' }}
                        </span>
                    @endunless
                    @if($product->image_path)
                        <img src="{{ $isLocalImage ? asset('images/' . $product->image_path) : \Illuminate\Support\Facades\Storage::disk('public')->url($product->image_path) }}"
                             alt="{{ $product->name }}"
                             width="1200" height="1600" loading="lazy" decoding="async">
                    @else
                        <span class="product-image-fallback">BLOOMÉ</span>
                    @endif
                @if($isLocalProduct)
                    </div>
                @else
                    </a>
                @endif
                <div class="product-card-body">
                    @if($isLocalProduct)
                        <h3>{{ $product->name }}</h3>
                    @else
                        <h3><a href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a></h3>
                    @endif
                    <div class="product-meta">
                        <span class="product-category">{{ $product->category->name }}</span>
                        <span class="product-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
                    </div>
                    @unless($isLocalProduct)
                        <a class="product-card-link" href="{{ route('catalog.show', $product->slug) }}">Lihat detail &amp; personalisasi</a>
                    @endunless
                </div>
            </article>
        @empty
            <div class="empty-state">
                <span class="eyebrow">Pilihan rangkaian</span>
                <h2>Belum menemukan yang dicari?</h2>
                <p>Ubah kata pencarian atau filter kategori untuk melihat rangkaian lainnya.</p>
                <a class="button button-secondary" href="{{ route('custom.create') }}">Diskusikan buket custom</a>
            </div>
        @endforelse
    </div>
    @if($products->hasPages())
        <div class="catalog-pagination">{{ $products->links() }}</div>
    @endif
</section>
@if($isDemoCatalog && !request()->filled('q') && !request()->filled('kategori'))
    @if(!empty($visualGallery['bouquets']))
        <section class="section visual-gallery-section">
            <div class="container">
                <div class="section-heading">
                    <div><span class="eyebrow">Rangkaian BLOOMÉ</span><h2>Ragam warna floral</h2></div>
                </div>
                <div class="visual-gallery-track" role="list" tabindex="0" aria-label="Foto rangkaian bunga BLOOMÉ">
                    @foreach($visualGallery['bouquets'] as $image)
                        <figure class="visual-gallery-card" role="listitem">
                            <img src="{{ asset('images/' . $image['path']) }}"
                                 alt="{{ $image['alt'] }}"
                                 width="1200" height="1600" loading="lazy" decoding="async">
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    @if(!empty($visualGallery['inspiration']))
        <section class="section visual-gallery-section visual-gallery-section--inspiration">
            <div class="container">
                <div class="section-heading">
                    <div><span class="eyebrow">Inspirasi floral</span><h2>Warna dan bentuk</h2></div>
                </div>
                <div class="visual-gallery-track" role="list" tabindex="0" aria-label="Inspirasi bunga">
                    @foreach($visualGallery['inspiration'] as $image)
                        <figure class="visual-gallery-card" role="listitem">
                            <img src="{{ asset('images/' . $image['path']) }}"
                                 alt="{{ $image['alt'] }}"
                                 width="1200" height="1600" loading="lazy" decoding="async">
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endif
@endsection
