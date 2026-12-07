@extends('layouts.admin')

@section('content')
<header class="admin-page-header">
    <div>
        <span class="eyebrow">Katalog · perbarui informasi</span>
        <h1>Edit produk</h1>
        <p>Perbarui detail, harga dasar, ketersediaan, dan galeri {{ $product->name }}.</p>
    </div>
    <div class="table-actions">
        <a class="button button-secondary" href="{{ route('admin.personalization.index', ['product_id' => $product->id]) }}">Kelola opsi personalisasi</a>
        <a class="button button-secondary" href="{{ route('admin.products.index') }}">Kembali ke produk</a>
    </div>
</header>

<section class="admin-panel admin-form-panel">
    <div class="admin-panel-heading">
        <span class="admin-panel-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m14 5 5 5M4 20l4.3-.9L19 8.4 15.6 5 4.9 15.7 4 20Z"/></svg>
        </span>
        <div><h2>Detail produk</h2><p>Perubahan akan langsung tercermin pada katalog.</p></div>
    </div>

    <form class="admin-form-grid admin-form-grid--two" method="POST" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <label class="admin-field">
            <span>Kategori <span class="admin-required-mark">*</span></span>
            <select name="category_id" required>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-field">
            <span>Nama produk <span class="admin-required-mark">*</span></span>
            <input type="text" name="name" value="{{ old('name', $product->name) }}" maxlength="150" required>
            @error('name')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        @include('admin.partials.money-field', [
            'id' => 'product-' . $product->id . '-price',
            'name' => 'price',
            'label' => 'Harga dasar',
            'value' => old('price', (string) $product->price),
            'min' => 1000,
            'step' => 1000,
            'required' => true,
            'error' => $errors->first('price'),
        ])
        <label class="admin-field admin-field--full">
            <span>Deskripsi <span class="admin-required-mark">*</span></span>
            <textarea name="description" rows="5" required>{{ old('description', $product->description) }}</textarea>
            @error('description')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <div class="admin-current-image admin-field--full">
            <span class="admin-current-image-preview">
                @if($product->image_url)
                    <img src="{{ $product->image_url }}" alt="Foto utama {{ $product->name }}">
                @else
                    <span class="admin-product-thumb-fallback" aria-hidden="true">Foto belum tersedia</span>
                @endif
            </span>
            <span><strong>Foto utama saat ini</strong><small>Unggah file baru jika ingin menggantinya.</small></span>
        </div>
        <label class="admin-field admin-field--full">
            <span>Ganti foto utama <span class="admin-optional-mark">Opsional</span></span>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            <small class="admin-help-text">Format JPG, PNG, atau WebP.</small>
            @error('image')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-inline-choice admin-field--full">
            <input type="hidden" name="price_confirmed" value="0">
            <input type="checkbox" name="price_confirmed" value="1" @checked(old('price_confirmed', $product->price_confirmed))>
            <span>Harga sudah dikonfirmasi owner</span>
            @error('price_confirmed')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-inline-choice admin-field--full">
            <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available))>
            <span>Produk tersedia untuk dipesan</span>
        </label>
        <p class="admin-help-text admin-field--full">Produk tanpa harga terkonfirmasi otomatis tetap tidak tersedia di katalog customer.</p>
        <div class="admin-form-actions admin-field--full">
            <a class="button button-secondary" href="{{ route('admin.products.index') }}">Batal</a>
            <button class="button" type="submit">Simpan perubahan</button>
        </div>
    </form>
</section>

<section class="admin-panel admin-gallery-panel">
    <div class="admin-panel-heading">
        <span class="admin-panel-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="m4 17 5-4 3.5 2.5 3.5-4 4.5 4"/></svg>
        </span>
        <div><h2>Galeri foto</h2><p>Tambahkan foto pendukung atau tetapkan gambar utama.</p></div>
    </div>

    <form class="admin-gallery-upload" method="POST" action="{{ route('admin.products.gallery.store', $product->id) }}" enctype="multipart/form-data">
        @csrf
        <label class="admin-field">
            <span>Foto galeri <span class="admin-required-mark">*</span></span>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            @error('image')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-inline-choice">
            <input type="checkbox" name="is_primary" value="1">
            <span>Jadikan foto utama</span>
        </label>
        <button class="button button-secondary" type="submit">Tambah foto</button>
    </form>

    @if($product->images->isEmpty())
        <div class="admin-inline-empty">Belum ada foto tambahan untuk produk ini.</div>
    @else
        <div class="admin-gallery-grid">
            @foreach($product->images as $image)
                <article class="admin-gallery-card">
                    <img src="{{ $image->image_url }}" alt="Galeri {{ $product->name }}" loading="lazy">
                    <div class="admin-gallery-card-footer">
                        @if($image->is_primary)<span class="admin-status-pill is-required"><span aria-hidden="true"></span>Utama</span>@else<span class="admin-help-text">Foto produk</span>@endif
                        <form method="POST" action="{{ route('admin.products.gallery.destroy', [$product->id, $image->id]) }}"
                              data-confirm="Foto ini akan dihapus dari galeri produk."
                              data-confirm-title="Hapus foto?"
                              data-confirm-label="Ya, hapus foto">
                            @csrf
                            @method('DELETE')
                            <button class="admin-icon-button admin-icon-button--danger" type="submit" aria-label="Hapus foto galeri">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4.5 7h15M10 11v6m4-6v6M6.5 7l.8 13h9.4l.8-13M9 7V4h6v3"/></svg>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
