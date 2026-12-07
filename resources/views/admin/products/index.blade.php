@extends('layouts.admin')

@section('content')
<header class="admin-page-header">
    <div>
        <span class="eyebrow">Katalog · koleksi BLOOMÉ</span>
        <h1>Produk</h1>
        <p>Perbarui koleksi buket, harga dasar, foto, dan ketersediaan produk.</p>
    </div>
    <a class="button" href="{{ route('admin.products.create') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Tambah produk
    </a>
</header>

<form class="admin-filter-form" method="GET" action="{{ route('admin.products.index') }}">
    <label>
        Cari produk
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama produk">
    </label>
    <label>
        Kategori
        <select name="kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('kategori') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <button class="button" type="submit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4"/></svg>
        Terapkan filter
    </button>
    @if(request()->filled('q') || request()->filled('kategori'))
        <a class="chat-inline-link" href="{{ route('admin.products.index') }}">Reset</a>
    @endif
</form>

@if($products->isEmpty())
    <div class="admin-empty-state admin-empty-state--panel">
        <span class="admin-empty-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m12 3 8.5 4.5v9L12 21l-8.5-4.5v-9L12 3Z"/><path d="m3.8 7.7 8.2 4.5 8.2-4.5M12 12.2V21"/></svg>
        </span>
        <h2>{{ request('q') || request('kategori') ? 'Produk tidak ditemukan' : 'Belum ada produk' }}</h2>
        <p>{{ request('q') || request('kategori') ? 'Ubah kata kunci atau filter, atau tampilkan seluruh katalog.' : 'Tambahkan produk pertama agar katalog BLOOMÉ siap dikelola.' }}</p>
        @if(request('q') || request('kategori'))
            <a class="button button-secondary" href="{{ route('admin.products.index') }}">Tampilkan semua</a>
        @else
            <a class="button" href="{{ route('admin.products.create') }}">Tambah produk</a>
        @endif
    </div>
@else
    <div class="admin-table-panel">
        <div class="admin-table-caption">
            <div><strong>{{ $products->total() }} produk</strong><span>Kelola informasi yang tampil di katalog.</span></div>
        </div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr><th>Produk</th><th>Kategori</th><th>Harga dasar</th><th>Ketersediaan</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                        <tr>
                            <td>
                                <div class="admin-product-cell">
                                    <span class="admin-product-thumb">
                                        @if($product->image_url)
                                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
                                        @else
                                            <span class="admin-product-thumb-fallback" aria-hidden="true">BLOOMÉ</span>
                                        @endif
                                    </span>
                                    <span><strong>{{ $product->name }}</strong><small>{{ \Illuminate\Support\Str::limit($product->description, 70) }}</small></span>
                                </div>
                            </td>
                            <td>{{ $product->category?->name ?? 'Tanpa kategori' }}</td>
                            <td>
                                @if($product->price_confirmed)
                                    <strong class="admin-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</strong>
                                @else
                                    <span class="admin-status-pill is-unavailable"><span aria-hidden="true"></span>Perlu konfirmasi</span>
                                @endif
                            </td>
                            <td>
                                <span class="admin-status-pill {{ $product->is_available && $product->price_confirmed ? 'is-available' : 'is-unavailable' }}">
                                    <span aria-hidden="true"></span>
                                    @if(!$product->price_confirmed)
                                        Harga belum dikonfirmasi
                                    @else
                                        {{ $product->is_available ? 'Tersedia' : 'Habis' }}
                                    @endif
                                </span>
                            </td>
                            <td>
                                <div class="admin-table-actions">
                                    <a class="admin-action-link" href="{{ route('admin.products.edit', $product->id) }}">Edit</a>
                                    <a class="admin-action-link" href="{{ route('admin.personalization.index', ['product_id' => $product->id]) }}">
                                        Opsi ({{ $product->personalizationOptions->count() }})
                                    </a>
                                    @if($product->price_confirmed)
                                        <form method="POST" action="{{ route('admin.products.toggle', $product->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="admin-action-link" type="submit">{{ $product->is_available ? 'Tandai habis' : 'Aktifkan' }}</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}"
                                          data-confirm="Produk beserta foto katalog terkait akan dihapus."
                                          data-confirm-title="Hapus produk?"
                                          data-confirm-label="Ya, hapus produk">
                                        @csrf
                                        @method('DELETE')
                                        <button class="admin-action-link is-danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $products, 'label' => 'produk'])
    </div>
@endif
@endsection
