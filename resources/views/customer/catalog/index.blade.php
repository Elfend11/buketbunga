@extends('layouts.app')

@section('content')
<section class="page-header catalog-page-header">
    <div class="container">
        <div>
            <h1>Katalog Buket</h1>
            <p>Rangkaian untuk perayaan, ucapan, dan cerita yang ingin disampaikan secara hangat.</p>
        </div>
        <figure class="catalog-photo catalog-photo--collage">
            <img src="{{ asset('images/demo/flowers/buket-pastel.webp') }}"
                 alt="Foto demonstrasi buket mawar bernuansa pastel; bukan foto produk asli BLOOMÉ"
                 width="1600" height="900" fetchpriority="high" decoding="async">
            <div class="catalog-photo-side">
                <img src="{{ asset('images/demo/flowers/tulip-bouquet.webp') }}"
                     alt="Foto demonstrasi buket tulip warna putih, merah muda, dan ungu"
                     width="1600" height="1600" decoding="async">
                <img src="{{ asset('images/demo/flowers/mixed-rose-bouquet.webp') }}"
                     alt="Foto demonstrasi buket mawar merah muda dan bunga ungu"
                     width="1038" height="1415" decoding="async">
            </div>
            <figcaption class="demo-image-label">Foto demonstrasi · bukan foto asli BLOOMÉ</figcaption>
        </figure>
    </div>
</section>
<section class="container">
    @if($isDemoCatalog)
        <aside class="demo-catalog-notice" aria-label="Informasi mode demo">
            <strong>MODE DEMO LOKAL</strong>
            <p>Nama, foto, dan harga di bawah hanya contoh untuk preview desain. Ini bukan katalog resmi BLOOMÉ dan tidak dapat dipesan.</p>
        </aside>
    @endif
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
            @php $isDemoProduct = $isDemoCatalog || str_starts_with($product->image_path ?? '', 'demo/'); @endphp
            <article class="product-card">
                @if($isDemoProduct)
                    <div class="product-image">
                @else
                    <a class="product-image" href="{{ route('catalog.show', $product->slug) }}" aria-label="Lihat {{ $product->name }}{{ $product->is_available ? '' : ', tidak tersedia' }}">
                @endif
                    @unless($isDemoProduct)
                        <span class="availability-badge {{ $product->is_available ? 'availability-badge--available' : 'availability-badge--unavailable' }}">
                            {{ $product->is_available ? 'Tersedia' : 'Habis' }}
                        </span>
                    @endunless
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
                @if($isDemoProduct)
                    </div>
                @else
                    </a>
                @endif
                <div class="product-card-body">
                    @if($isDemoProduct)
                        <span class="demo-product-label">DEMO · contoh</span>
                        <h3>{{ $product->name }}</h3>
                    @else
                        <h3><a href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a></h3>
                    @endif
                    <div class="product-meta">
                        <span class="product-category">{{ $product->category->name }}</span>
                        <span class="product-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
                    </div>
                    @if($isDemoProduct)
                        <span class="demo-price-note">Harga contoh · tidak dapat dipesan</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty-state"><p>Tidak ada produk yang cocok. Coba kategori lain.</p></div>
        @endforelse
    </div>
    {{ $products->links() }}
</section>
@endsection
