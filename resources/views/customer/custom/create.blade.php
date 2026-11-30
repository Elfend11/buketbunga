@extends('layouts.app')
@section('content')
<section class="page-header"><div class="container"><h1>Konsultasi Buket Custom</h1></div></section>
<section class="container" style="padding-top:32px">
    <p>Sampaikan ide bunga, warna, ukuran, tanggal kebutuhan, dan anggaran Anda langsung kepada pemilik melalui WhatsApp.</p>
    @if($whatsappUrl)
        <a class="button" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">Konsultasi via WhatsApp</a>
    @else
        <div class="alert alert-error">Nomor WhatsApp bisnis belum dikonfigurasi. Admin dapat mengatur nomor melalui Pengaturan.</div>
    @endif
</section>
@endsection
