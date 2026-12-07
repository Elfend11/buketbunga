@extends('layouts.app')

@section('content')
<section class="page-header custom-bouquet-header">
    <div class="container">
        <span class="eyebrow">Rancangan khusus BLOOMÉ</span>
        <h1>Konsultasi buket custom</h1>
        <p>Rancang buket yang terasa personal untuk orang dan momen istimewa.</p>
    </div>
</section>

<div class="container custom-bouquet-layout">
    <section class="custom-bouquet-card" aria-labelledby="custom-bouquet-title">
        <div class="custom-bouquet-card-head">
            <span class="eyebrow">Form custom bouquet</span>
            <h2 id="custom-bouquet-title">Ceritakan buket impianmu</h2>
            <p>Isi detail utama, lalu tinjau ringkasannya sebelum dikirim ke chat.</p>
        </div>

        <form class="form-grid custom-bouquet-form" method="POST" action="{{ route('chat.custom.start') }}"
              enctype="multipart/form-data" data-custom-bouquet-form>
            @csrf
            <input type="hidden" name="mode" value="custom">

            <div class="custom-bouquet-fields" data-custom-form-fields>
                <label>
                    Nama pemesan
                    <input type="text" name="customer_name" required maxlength="120"
                           value="{{ old('customer_name', Auth::guard('web')->user()?->name) }}"
                           placeholder="Nama yang dapat dihubungi">
                    @error('customer_name')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label class="custom-bouquet-field--full">
                    Referensi rangkaian katalog <span class="custom-bouquet-optional">(opsional)</span>
                    <select name="catalog_reference_key" data-custom-catalog-reference>
                        <option value="">Tanpa referensi katalog</option>
                        @foreach($catalogProducts as $product)
                            <option value="{{ $product['key'] }}" @selected(old('catalog_reference_key') === $product['key'])>
                                {{ $product['name'] }} · {{ $product['category'] }}
                                @if(!$product['price_confirmed'])
                                    — harga perlu dikonfirmasi
                                @else
                                    — harga dasar Rp {{ number_format($product['price'], 0, ',', '.') }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    <small>Referensi katalog membantu owner memahami gaya yang kamu inginkan; pilihan ini belum mengunci desain atau harga custom.</small>
                    @if($catalogProducts->isEmpty())
                        <small>Belum ada produk referensi tersimpan. Owner akan menyiapkan quotation dari brief kamu.</small>
                    @endif
                    @error('catalog_reference_key')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <div class="custom-reference-upload custom-bouquet-field--full">
                    <label for="custom-reference-image">
                        Foto referensi buket <span class="custom-bouquet-optional">(opsional)</span>
                        <input id="custom-reference-image" type="file" name="reference_image"
                               accept="image/jpeg,image/png,image/webp" data-custom-reference-image>
                        <small>JPG, PNG, atau WebP, maksimal 5 MB. Pilih foto sendiri atau gunakan referensi katalog di atas.</small>
                        @error('reference_image')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    </label>
                    <div class="custom-reference-upload-preview" data-custom-reference-preview hidden>
                        <img data-custom-reference-preview-image alt="Pratinjau foto referensi buket">
                        <div>
                            <span class="custom-reference-upload-name" data-custom-reference-preview-name></span>
                            <button class="custom-reference-upload-remove" type="button" data-custom-reference-remove>Hapus foto</button>
                        </div>
                    </div>
                </div>

                <div class="custom-catalog-builder custom-bouquet-field--full" data-custom-catalog-builder hidden>
                    <div class="custom-catalog-builder-head">
                        <strong data-custom-catalog-title>Opsi dari katalog</strong>
                        <span data-custom-catalog-guidance>Pilih referensi untuk melihat opsi yang tersedia.</span>
                    </div>
                    <div class="custom-catalog-option-groups" data-custom-catalog-options></div>
                    @error('catalog_option_value_ids')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    <div class="custom-catalog-estimate" data-custom-catalog-estimate hidden>
                        <div><span>Harga dasar referensi</span><strong data-estimate-base></strong></div>
                        <div><span>Variasi katalog</span><strong data-estimate-options></strong></div>
                        <div class="custom-catalog-estimate-total"><span>Estimasi referensi</span><strong data-estimate-total></strong></div>
                    </div>
                    <p class="custom-catalog-price-note" data-custom-catalog-price-note hidden></p>
                </div>

                <label>
                    Jenis bunga yang diinginkan
                    <input type="text" name="flower_type" required maxlength="120" value="{{ old('flower_type') }}"
                           placeholder="Contoh: mawar pink, lily, baby's breath">
                    @error('flower_type')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label>
                    Tema atau kombinasi warna
                    <input type="text" name="color_theme" required maxlength="120" value="{{ old('color_theme') }}"
                           placeholder="Contoh: blush pink dan putih hangat">
                    @error('color_theme')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label>
                    Ukuran atau skala yang diinginkan
                    <input type="text" name="size" required maxlength="60" value="{{ old('size') }}"
                           placeholder="Contoh: ukuran mini, sekitar 30 cm, atau ikuti referensi">
                    @error('size')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label>
                    Estimasi budget (Rp, opsional)
                    <input type="number" name="budget" min="0" max="100000000" step="1000"
                           value="{{ old('budget') }}" placeholder="Contoh: 250000">
                    <small>Ini perkiraan budget, bukan harga final.</small>
                    @error('budget')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label>
                    Tujuan atau momen pemberian
                    <input type="text" name="occasion" required maxlength="120" value="{{ old('occasion') }}"
                           placeholder="Contoh: wisuda, ulang tahun, atau ucapan terima kasih">
                    @error('occasion')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label>
                    Tanggal dibutuhkan <span class="custom-bouquet-optional">(opsional)</span>
                    <input type="date" name="needed_date" min="{{ now()->toDateString() }}" value="{{ old('needed_date') }}">
                    <small>Ketersediaan bunga pada tanggal ini akan dikonfirmasi owner.</small>
                    @error('needed_date')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label>
                    Wrapping atau finishing yang diinginkan <span class="custom-bouquet-optional">(opsional)</span>
                    <input type="text" name="wrapping_request" maxlength="160" value="{{ old('wrapping_request') }}"
                           placeholder="Warna atau gaya wrapping">
                    <small>Pilihan berharga tampil mengikuti data produk katalog bila tersedia; permintaan lain perlu quotation.</small>
                    @error('wrapping_request')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label class="custom-bouquet-field--full">
                    Teks kartu ucapan <span class="custom-bouquet-optional">(opsional)</span>
                    <textarea name="greeting_card" maxlength="500" rows="3"
                              placeholder="Tuliskan pesan singkat untuk penerima">{{ old('greeting_card') }}</textarea>
                    @error('greeting_card')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>

                <label class="custom-bouquet-field--full">
                    Catatan atau permintaan khusus <span class="custom-bouquet-optional">(opsional)</span>
                    <textarea name="special_notes" maxlength="1000" rows="3"
                              placeholder="Preferensi wrapping, pita, atau detail lain">{{ old('special_notes') }}</textarea>
                    @error('special_notes')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                </label>
            </div>

            <div class="custom-bouquet-review" data-custom-review hidden>
                <div class="custom-bouquet-review-head">
                    <span class="eyebrow">Periksa kembali</span>
                    <h3 tabindex="-1" data-custom-review-title>Ringkasan pilihanmu</h3>
                    <p>Pastikan detailnya sudah sesuai. Kamu masih bisa kembali untuk mengubah pilihan.</p>
                </div>
                <dl class="custom-bouquet-review-list">
                    <div><dt>Nama pemesan</dt><dd data-custom-summary="customer_name"></dd></div>
                    <div><dt>Jenis bunga</dt><dd data-custom-summary="flower_type"></dd></div>
                    <div><dt>Referensi katalog</dt><dd data-custom-summary="catalog_reference_key"></dd></div>
                    <div><dt>Tema warna</dt><dd data-custom-summary="color_theme"></dd></div>
                    <div><dt>Ukuran</dt><dd data-custom-summary="size"></dd></div>
                    <div><dt>Opsi katalog</dt><dd data-custom-summary="catalog_option_values"></dd></div>
                    <div><dt>Harga referensi</dt><dd data-custom-summary="catalog_estimate"></dd></div>
                    <div><dt>Estimasi budget</dt><dd data-custom-summary="budget"></dd></div>
                    <div><dt>Momen</dt><dd data-custom-summary="occasion"></dd></div>
                    <div><dt>Tanggal dibutuhkan</dt><dd data-custom-summary="needed_date"></dd></div>
                    <div><dt>Wrapping/finishing</dt><dd data-custom-summary="wrapping_request"></dd></div>
                    <div><dt>Kartu ucapan</dt><dd data-custom-summary="greeting_card"></dd></div>
                    <div><dt>Catatan khusus</dt><dd data-custom-summary="special_notes"></dd></div>
                    <div>
                        <dt>Foto referensi</dt>
                        <dd>
                            <span data-custom-reference-no-image>Belum ada foto referensi.</span>
                            <span class="custom-reference-review-image" data-custom-reference-review hidden>
                                <img data-custom-reference-review-image alt="Pratinjau foto referensi custom bouquet">
                                <span data-custom-reference-review-name></span>
                            </span>
                        </dd>
                    </div>
                </dl>
                <p class="custom-bouquet-budget-note">Estimasi katalog hanya membandingkan produk dan opsi yang tercatat; tidak termasuk perubahan desain custom atau pengiriman. Budget dan harga final tetap dikonfirmasi owner di chat.</p>
                <div class="custom-bouquet-review-actions">
                    <button class="button button-secondary" type="button" data-custom-edit>Kembali dan ubah</button>
                    <button class="button" type="submit">Konfirmasi dan lanjutkan ke chat</button>
                </div>
            </div>

            <button class="button custom-bouquet-review-trigger" type="submit" data-custom-review-trigger>
                Buat Ringkasan Pesanan
            </button>
        </form>
    </section>

    <aside class="custom-bouquet-story">
        <span class="eyebrow">Dibuat khusus untuk ceritamu</span>
        <h2>Rangkai sesuai bayanganmu.</h2>
        <p>Ceritakan bunga, warna, ukuran, dan momen yang ingin kamu rayakan. Owner BLOOMÉ akan membantu menyempurnakan detailnya langsung di chat.</p>
        <div class="custom-bouquet-promise">
            <strong>Budget adalah estimasi</strong>
            <span>Harga dan ketersediaan bunga akan dikonfirmasi owner sebelum pesanan diproses.</span>
        </div>
        <div class="custom-bouquet-promise">
            <strong>Punya foto referensi?</strong>
            <span>Unggah foto JPG, PNG, atau WebP dan tinjau pratinjaunya sebelum ringkasan dikirim ke chat.</span>
        </div>
        @guest('web')
            <p class="custom-bouquet-login-note">Masuk atau buat akun sebelum mengonfirmasi agar ringkasan dan foto referensi masuk ke percakapanmu.</p>
        @endguest
    </aside>
    <script type="application/json" id="custom-catalog-data">@json($catalogProducts)</script>
    <script type="application/json" id="custom-catalog-old-options">@json(collect(old('catalog_option_value_ids', []))->flatten()->values())</script>
</div>
@endsection
