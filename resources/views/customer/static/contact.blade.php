@extends('layouts.app')
@section('content')
<section class="page-header"><div class="container"><span class="eyebrow">Hubungi toko bunga BLOOMÉ</span><h1>Kontak BLOOMÉ</h1><p>Informasi berikut diambil dari pengaturan resmi yang dikelola pemilik.</p></div></section>
<section class="container section">
    <div class="info-grid">
        <article class="info-item"><h3>Alamat</h3><p>{{ $contact['address'] ?: 'Belum dikonfigurasi' }}</p></article>
        <article class="info-item"><h3>Jam operasional</h3><p>{{ $contact['hours'] ?: 'Belum dikonfigurasi' }}</p></article>
        <article class="info-item"><h3>WhatsApp</h3><p>{{ $contact['whatsapp'] ?: 'Belum dikonfigurasi' }}</p></article>
    </div>
</section>
@endsection
