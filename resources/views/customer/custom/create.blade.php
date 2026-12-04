@extends('layouts.app')
@section('content')
<section class="page-header"><div class="container"><span class="eyebrow">Rancangan khusus</span><h1>Konsultasi buket custom</h1><p>Ceritakan suasana, warna, ukuran, waktu kebutuhan, dan anggaran agar pemilik dapat membantu merancangnya.</p></div></section>
<section class="container detail-layout">
    <div class="story-copy">
        <span class="eyebrow">Mulai percakapan</span>
        <h2>Arahkan ide Anda kepada kami.</h2>
        <p>Ketersediaan bunga, detail rangkaian, harga akhir, dan pengiriman dikonfirmasi langsung melalui WhatsApp.</p>
    </div>
    <div class="estimate-panel">
        @if($whatsappUrl)
            <a class="button" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp untuk konsultasi</a>
        @else
            <div class="alert alert-error">Nomor WhatsApp bisnis belum dikonfigurasi. Admin dapat mengatur nomor melalui Pengaturan.</div>
        @endif
    </div>
</section>
@endsection
