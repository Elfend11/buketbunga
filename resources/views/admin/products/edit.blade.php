@extends('layouts.admin')
@section('content')
<div class="admin-toolbar"><h1>Edit Produk</h1></div>
<form class="form-grid" method="POST" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data">
@csrf @method('PUT')
<label>Kategori<select name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected($product->category_id == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
<label>Nama<input name="name" value="{{ old('name', $product->name) }}" required></label>
<label>Harga Dasar<input type="number" name="price" value="{{ old('price', $product->price) }}" min="1000" required></label>
<label>Deskripsi<textarea name="description" required>{{ old('description', $product->description) }}</textarea></label>
<label>Foto Baru (opsional)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
<label><input type="checkbox" name="is_available" value="1" @checked($product->is_available)>Tersedia</label>
<button class="button" type="submit">Simpan Perubahan</button>
</form>

<section style="margin-top:32px">
<h2>Galeri Foto</h2>
<form class="form-grid" method="POST" action="{{ route('admin.products.gallery.store', $product->id) }}" enctype="multipart/form-data">
@csrf
<label>Foto galeri<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
<label><input type="checkbox" name="is_primary" value="1"> Jadikan foto utama</label>
<button class="button" type="submit">Tambah Foto</button>
</form>
<div class="grid" style="margin-top:20px">
@foreach($product->images as $image)
<article class="card">
<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->image_path) }}" alt="Galeri {{ $product->name }}" style="width:100%;height:180px;object-fit:cover">
@if($image->is_primary)<p><strong>Foto utama</strong></p>@endif
<form method="POST" action="{{ route('admin.products.gallery.destroy', [$product->id, $image->id]) }}">@csrf @method('DELETE')<button class="button button-secondary" type="submit">Hapus</button></form>
</article>
@endforeach
</div>
</section>
@endsection
