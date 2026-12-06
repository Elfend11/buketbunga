@extends('layouts.app')
@section('content')
<section class="page-header"><div class="container"><span class="eyebrow">Hubungi toko bunga BLOOMÉ</span><h1>Kontak BLOOMÉ</h1><p>Informasi kontak, lokasi toko, dan akses langsung ke chat pemesanan BLOOMÉ di Samarinda.</p></div></section>
<section class="container section">
    <div class="info-grid">
        <article class="info-item"><h3>Alamat</h3><p>{{ $contact['address'] }}</p></article>
        <article class="info-item"><h3>Email</h3><p><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></p></article>
        @if($contact['hours'])
            <article class="info-item"><h3>Jam operasional</h3><p>{{ $contact['hours'] }}</p></article>
        @endif
    </div>
    <p class="contact-actions">
        <a class="button" href="{{ $contact['chat_url'] }}">Mulai Chat di Website</a>
        @if($contact['whatsapp_url'])
            <a class="button button-secondary" href="{{ $contact['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp</a>
        @endif
    </p>
</section>
@endsection
