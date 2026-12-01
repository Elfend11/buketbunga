@extends('layouts.admin')
@section('content')
<div class="admin-toolbar"><h1>Kategori</h1></div>
<form class="form-grid" method="POST" action="{{ route('admin.categories.store') }}">
    @csrf
    <label>Nama<input name="name" value="{{ old('name') }}" required></label>
    <label>Deskripsi<textarea name="description">{{ old('description') }}</textarea></label>
    <button class="button" type="submit">Tambah kategori</button>
</form>
<div class="table-wrap" style="margin-top:24px">
<table><thead><tr><th>Nama</th><th>Produk</th><th>Aksi</th></tr></thead>
<tbody>
@foreach($categories as $category)
<tr>
    <td>{{ $category->name }}</td><td>{{ $category->products_count }}</td>
    <td>
        <details class="table-edit">
            <summary>Edit</summary>
            <form class="form-grid table-edit-form" method="POST" action="{{ route('admin.categories.update', $category->id) }}">
                @csrf @method('PUT')
                <label>Nama<input name="name" value="{{ $category->name }}" required></label>
                <label>Deskripsi<textarea name="description">{{ $category->description }}</textarea></label>
                <label><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Aktif</label>
                <button class="button" type="submit">Perbarui kategori</button>
            </form>
        </details>
        <form method="POST" action="{{ route('admin.categories.destroy', $category->id) }}" onsubmit="return confirm('Hapus kategori?')">
            @csrf @method('DELETE')<button class="button button-secondary" type="submit">Hapus</button>
        </form>
    </td>
</tr>
@endforeach
</tbody></table></div>
@endsection
