@extends('layouts.app')

@section('content')
<section class="page-header">
    <div class="container">
        <span class="eyebrow">Rancangan khusus</span>
        <h1>Konsultasi buket custom</h1>
        <p>Tentukan jenis bunga, tema warna, ukuran, estimasi budget, kartu ucapan, dan catatan khusus untuk diteruskan ke ruang chat BLOOMÉ.</p>
    </div>
</section>
<section class="container detail-layout">
    <div class="story-copy">
        <span class="eyebrow">Alur pemesanan custom</span>
        <h2>Rangkai sesuai ceritamu.</h2>
        <p>Setelah mengisi detail di samping, ringkasan custom bouquet akan otomatis masuk ke ruang chat BLOOMÉ agar kamu dan owner dapat mendiskusikan desain, foto referensi, lokasi, serta harga final secara langsung.</p>
        @guest('web')
            <p class="muted">Belum masuk? Kamu dapat mengisi detail sekarang—sistem akan mengarahkan ke halaman masuk/daftar terlebih dahulu sebelum membuka ruang chat pemesanan.</p>
        @endguest
    </div>
    <div class="detail-summary">
        <form class="form-grid" method="GET" action="{{ route('chat.start') }}">
            <input type="hidden" name="mode" value="custom">
            <label>
                Jenis bunga yang diinginkan
                <input type="text" name="flower_type" required maxlength="120" value="{{ old('flower_type') }}" placeholder="Contoh: Mawar pink, lily, baby's breath">
            </label>
            <label>
                Nuansa / warna utama
                <input type="text" name="color_theme" required maxlength="120" value="{{ old('color_theme') }}" placeholder="Contoh: Blush pink & warm white">
            </label>
            <label>
                Ukuran buket
                <select name="size" required>
                    <option value="Petite">Petite (ringkas)</option>
                    <option value="Medium" selected>Medium (standar)</option>
                    <option value="Grand">Grand (besar &amp; penuh)</option>
                </select>
            </label>
            <label>
                Perkiraan budget (Rp, opsional)
                <input type="number" name="budget" min="0" step="1000" value="{{ old('budget') }}" placeholder="Contoh: 250000">
            </label>
            <label>
                Isi kartu ucapan (opsional)
                <textarea name="greeting_card" maxlength="500" placeholder="Tuliskan pesan singkat untuk penerima">{{ old('greeting_card') }}</textarea>
            </label>
            <label>
                Permintaan khusus (opsional)
                <textarea name="special_notes" maxlength="1000" placeholder="Preferensi wrapping, pita, waktu acara, atau catatan tambahan">{{ old('special_notes') }}</textarea>
            </label>
            <button class="button" type="submit">Lanjutkan ke Chat Pemesanan</button>
        </form>
    </div>
</section>
@endsection
