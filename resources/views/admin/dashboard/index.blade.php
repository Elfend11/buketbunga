@extends('layouts.admin')
@section('content')
<div class="admin-toolbar"><h1>Ringkasan BLOOMÉ</h1></div>
<div class="stat-grid">
    <article class="stat-card"><strong>{{ $stats['categories'] }}</strong><span>Kategori</span></article>
    <article class="stat-card"><strong>{{ $stats['products'] }}</strong><span>Produk</span></article>
    <article class="stat-card"><strong>{{ $stats['available_products'] }}</strong><span>Produk tersedia</span></article>
    <article class="stat-card"><strong>{{ $stats['personalization_options'] }}</strong><span>Opsi personalisasi</span></article>
    <article class="stat-card"><strong>{{ $stats['add_ons'] }}</strong><span>Add-on</span></article>
</div>
@endsection
