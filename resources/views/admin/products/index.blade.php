@extends('layouts.admin')
@section('content')
<div class="admin-toolbar">
    <h1>Produk</h1><a class="button" href="{{ route('admin.products.create') }}">Tambah Produk</a>
</div>
<form class="filter-form" method="GET" style="margin-bottom:20px">
    <label>Pencarian
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama produk">
    </label>
    <label>Kategori
        <select name="kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('kategori') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </label>
    <button class="button" type="submit">Tampilkan</button>
</form>
<div class="table-wrap">
<table><thead><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Ketersediaan</th><th>Aksi</th></tr></thead>
<tbody>
@foreach($products as $product)
<tr>
    <td>{{ $product->name }}</td><td>{{ $product->category->name }}</td>
    <td>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</td>
    <td><span class="status">{{ $product->is_available ? 'Tersedia' : 'Habis' }}</span></td>
    <td><div class="table-actions">
        <a href="{{ route('admin.products.edit', $product->id) }}">Edit</a>
        <form method="POST" action="{{ route('admin.products.toggle', $product->id) }}">@csrf @method('PATCH')<button class="link-button" type="submit">{{ $product->is_available ? 'Tandai habis' : 'Tandai tersedia' }}</button></form>
        <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}" onsubmit="return confirm('Hapus produk beserta gambar terkait?')">@csrf @method('DELETE')<button class="link-button" type="submit">Hapus</button></form>
    </div></td>
</tr>
@endforeach
</tbody></table></div>
{{ $products->links() }}
@endsection
