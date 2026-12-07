@extends('layouts.app')

@section('content')
<section class="page-header">
    <div class="container">
        <span class="eyebrow">Percakapan BLOOMÉ</span>
        <h1>Mulai konsultasi</h1>
        <p>Owner dan tim BLOOMÉ siap membantu memilih buket, membahas personalisasi, dan meninjau pesanan.</p>
    </div>
</section>

<section class="container section">
    <article class="order-panel">
        <h2>Ruang chat baru</h2>
        <p class="muted">Percakapan baru akan dibuat setelah kamu menekan tombol di bawah.</p>
        <form method="POST" action="{{ route('chat.create') }}">
            @csrf
            <button class="button" type="submit">Mulai Chat dengan BLOOMÉ</button>
        </form>
        <a class="chat-inline-link" href="{{ route('catalog.index') }}">Lihat katalog produk</a>
    </article>
</section>
@endsection
