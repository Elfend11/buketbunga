@extends('layouts.admin')
@section('content')
<h1>Dashboard</h1>
<div class="grid">
    <article class="card"><h2>{{ $stats['categories'] }}</h2><p>Kategori</p></article>
    <article class="card"><h2>{{ $stats['products'] }}</h2><p>Produk</p></article>
    <article class="card"><h2>{{ $stats['available_products'] }}</h2><p>Produk tersedia</p></article>
    <article class="card"><h2>{{ $stats['personalization_options'] }}</h2><p>Opsi personalisasi</p></article>
    <article class="card"><h2>{{ $stats['add_ons'] }}</h2><p>Add-on</p></article>
</div>
@endsection
