@extends('layouts.app')

@section('content')
<section class="about-hero">
    <div class="container about-hero-grid">
        <div class="about-copy">
            <span class="eyebrow">Flowers &amp; Stories</span>
            <h1>Tentang BLOOMÉ</h1>
            <p class="about-brand-line">BLOOMÉ — Flowers &amp; Stories</p>
            <p class="about-description">BLOOMÉ adalah florist di Samarinda yang merangkai buket bunga untuk momen istimewa. Pelanggan dapat menjelajahi katalog, memilih personalisasi, melihat estimasi harga, lalu mengonfirmasi ketersediaan dan pengiriman melalui chat pemesanan BLOOMÉ di website ini. WhatsApp owner tetap tersedia untuk kontak umum dan konsultasi.</p>
        </div>
        @if($photoSlides->isNotEmpty())
        <figure class="about-image">
            @include('customer.partials.photo-slideshow', [
                'slides' => $photoSlides,
                'label' => 'Rangkaian bunga BLOOMÉ',
            ])
        </figure>
        @endif
    </div>
</section>

<section class="about-contact-section">
    <div class="container">
        <div class="about-contact-heading">
            <span class="eyebrow">Informasi bisnis</span>
            <h2>Hubungi BLOOMÉ</h2>
        </div>
        <div class="about-contact-grid">
            <a class="about-contact-item" href="mailto:{{ $contact['email'] }}">
                <span class="about-contact-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <rect x="3.25" y="5.25" width="17.5" height="13.5" rx="2.2"></rect>
                        <path d="m4.5 7 7.5 6 7.5-6"></path>
                    </svg>
                </span>
                <span class="about-contact-copy">
                    <span class="about-contact-label">Email</span>
                    <strong>{{ $contact['email'] }}</strong>
                </span>
            </a>
            @if($contact['whatsapp_url'] && $contact['whatsapp_number'])
                <a class="about-contact-item" href="{{ $contact['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer">
                    <span class="about-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M20.2 11.7a8.2 8.2 0 0 1-12.1 7.2l-4.3 1.1 1.1-4.2a8.2 8.2 0 1 1 15.3-4.1Z"></path>
                            <path d="M8.6 8.2c.2-.4.4-.4.7-.4h.4c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.5.6c-.2.2-.2.4 0 .6.5.9 1.2 1.5 2.1 2 .2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.6-.1l1.6.8c.3.1.4.3.3.6-.1.5-.3 1-.7 1.3-.5.4-1.1.6-1.8.5-1.2-.2-2.6-.9-3.8-2-1.2-1.1-2-2.5-2.2-3.6-.2-.9.2-1.7.9-2.1Z"></path>
                        </svg>
                    </span>
                    <span class="about-contact-copy">
                        <span class="about-contact-label">WhatsApp</span>
                        <strong>{{ $contact['whatsapp_number'] }}</strong>
                    </span>
                </a>
            @endif
            <div class="about-contact-item about-contact-address">
                <span class="about-contact-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M19 10.1c0 5-7 10.1-7 10.1S5 15.1 5 10.1a7 7 0 1 1 14 0Z"></path>
                        <circle cx="12" cy="10" r="2.2"></circle>
                    </svg>
                </span>
                <span class="about-contact-copy">
                    <span class="about-contact-label">Alamat</span>
                    <address>{{ $contact['address'] }}</address>
                </span>
            </div>
        </div>
    </div>
</section>
@endsection
