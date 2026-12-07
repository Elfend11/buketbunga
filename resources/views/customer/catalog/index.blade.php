@extends('layouts.app')

@section('content')
<section class="page-header catalog-page-header">
    <div class="container">
        <div>
            <span class="eyebrow">Flowers &amp; Stories</span>
            <h1>Katalog Buket</h1>
            <p>Rangkaian untuk perayaan, ucapan, dan cerita yang ingin disampaikan secara hangat.</p>
        </div>
        @if($photoSlides->isNotEmpty())
        <figure class="catalog-photo">
            @include('customer.partials.photo-slideshow', [
                'slides' => $photoSlides,
                'label' => 'Rangkaian bunga di katalog',
            ])
        </figure>
        @endif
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
            <article class="product-card" id="product-{{ $product->slug }}" tabindex="-1">
                <a class="product-image" href="{{ route('catalog.show', $product->slug) }}" aria-label="Lihat {{ $product->name }}{{ $product->is_available && $product->price_confirmed ? '' : ', belum dapat dipesan' }}">
                    <span class="availability-badge {{ $product->is_available && $product->price_confirmed ? 'availability-badge--available' : 'availability-badge--unavailable' }}">
                        @if(!$product->price_confirmed)
                            Perlu konfirmasi
                        @else
                            {{ $product->is_available ? 'Tersedia' : 'Habis' }}
                        @endif
                    </span>
                    @if($product->image_url)
                        <img src="{{ $product->image_url }}"
                             alt="{{ $product->name }}"
                             width="1200" height="1600" loading="lazy" decoding="async">
                    @else
                        <span class="product-image-fallback">BLOOMÉ</span>
                    @endif
                </a>
                <div class="product-card-body">
                    <h3><a href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a></h3>
                    <div class="product-meta">
                        <span class="product-category">{{ $product->category->name }}</span>
                        @if(!$product->price_confirmed)
                            <span class="product-price">Harga perlu dikonfirmasi</span>
                        @else
                            <span class="product-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
                        @endif
                    </div>
                    <a class="product-card-link" href="{{ route('catalog.show', $product->slug) }}">Lihat detail &amp; personalisasi</a>
                </div>
            </article>
        @empty
            <div class="empty-state">
                <span class="eyebrow">Pilihan rangkaian</span>
                <h2>{{ request()->filled('q') || request()->filled('kategori') ? 'Belum menemukan yang dicari?' : 'Katalog sedang disiapkan' }}</h2>
                <p>{{ request()->filled('q') || request()->filled('kategori') ? 'Ubah kata pencarian atau filter kategori untuk melihat rangkaian lainnya.' : 'Owner BLOOMÉ sedang menyiapkan produk yang tersimpan untuk katalog.' }}</p>
                <a class="button button-secondary" href="{{ route('custom.create') }}">Diskusikan buket custom</a>
            </div>
        @endforelse
    </div>
    @if($products->hasPages())
        <div class="catalog-pagination">{{ $products->links() }}</div>
    @endif
</section>
@if(!request()->filled('q') && !request()->filled('kategori'))
    @if($catalogPhotos->isNotEmpty())
        <section class="section visual-gallery-section">
            <div class="container">
                <div class="section-heading">
                    <div><span class="eyebrow">Foto dari katalog</span><h2>Ragam rangkaian BLOOMÉ</h2></div>
                </div>
                <div class="visual-gallery-track" role="list" tabindex="0" aria-label="Foto rangkaian bunga BLOOMÉ">
                    @foreach($catalogPhotos as $image)
                        <figure class="visual-gallery-card" role="listitem">
                            <img src="{{ $image['url'] }}"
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
