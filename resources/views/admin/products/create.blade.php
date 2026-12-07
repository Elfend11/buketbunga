@extends('layouts.admin')

@section('content')
<header class="admin-page-header">
    <div>
        <span class="eyebrow">Katalog · produk baru</span>
        <h1>Tambah produk</h1>
        <p>Lengkapi detail produk agar pelanggan mendapatkan informasi yang akurat.</p>
    </div>
    <a class="button button-secondary" href="{{ route('admin.products.index') }}">Kembali ke produk</a>
</header>

@if($categories->isEmpty())
    <div class="admin-inline-notice" role="status">
        <span>Tambahkan kategori terlebih dahulu sebelum membuat produk baru.</span>
        <a class="chat-inline-link" href="{{ route('admin.categories.index') }}">Kelola kategori</a>
    </div>
@endif

<section class="admin-panel admin-form-panel">
    <div class="admin-panel-heading">
        <span class="admin-panel-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m12 3 8.5 4.5v9L12 21l-8.5-4.5v-9L12 3Z"/><path d="m3.8 7.7 8.2 4.5 8.2-4.5M12 12.2V21"/></svg>
        </span>
        <div><h2>Informasi produk</h2><p>Harga dan foto utama akan digunakan di katalog publik.</p></div>
    </div>

    <form class="admin-form-grid admin-form-grid--two" method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="admin-field">
            <span>Kategori <span class="admin-required-mark">*</span></span>
            <select name="category_id" required @disabled($categories->isEmpty())>
                <option value="">Pilih kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-field">
            <span>Nama produk <span class="admin-required-mark">*</span></span>
            <input type="text" name="name" value="{{ old('name') }}" maxlength="150" required placeholder="Contoh: Seruni Senja">
            @error('name')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        @include('admin.partials.money-field', [
            'id' => 'product-create-price',
            'name' => 'price',
            'label' => 'Harga dasar',
            'value' => old('price', ''),
            'min' => 1000,
            'step' => 1000,
            'required' => true,
            'error' => $errors->first('price'),
        ])
        <label class="admin-field admin-field--full">
            <span>Deskripsi <span class="admin-required-mark">*</span></span>
            <textarea name="description" rows="5" required placeholder="Ceritakan detail bunga, ukuran, dan karakter buket">{{ old('description') }}</textarea>
            @error('description')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-field admin-field--full">
            <span>Foto utama <span class="admin-required-mark">*</span></span>
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            <small class="admin-help-text">Format JPG, PNG, atau WebP. Ikuti batas ukuran unggah yang ditetapkan server.</small>
            @error('image')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-inline-choice admin-field--full">
            <input type="hidden" name="price_confirmed" value="0">
            <input type="checkbox" name="price_confirmed" value="1" @checked(old('price_confirmed', true))>
            <span>Harga sudah dikonfirmasi owner</span>
            @error('price_confirmed')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-inline-choice admin-field--full">
            <input type="checkbox" name="is_available" value="1" @checked(old('is_available', true))>
            <span>Produk tersedia untuk dipesan</span>
        </label>
        <p class="admin-help-text admin-field--full">Produk tanpa harga terkonfirmasi otomatis tetap tidak tersedia di katalog customer.</p>
        <div class="admin-form-actions admin-field--full">
            <a class="button button-secondary" href="{{ route('admin.products.index') }}">Batal</a>
            <button class="button" type="submit" @disabled($categories->isEmpty())>Simpan produk</button>
        </div>
    </form>
</section>
@endsection
