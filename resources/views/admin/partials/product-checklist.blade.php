@php
    $selectedProductIds = collect($selectedProductIds ?? [])->map(fn ($id) => (string) $id)->all();
    $productFieldName = $productFieldName ?? 'product_ids[]';
@endphp
<fieldset class="admin-fieldset">
    <legend>
        Produk terkait
        <span>Opsional · Pilih produk katalog yang menggunakan opsi ini</span>
    </legend>
    @if($products->isEmpty())
        <p class="admin-help-text">Belum ada produk di katalog. Tambahkan produk terlebih dahulu.</p>
    @else
        <div class="admin-product-checklist">
            @foreach($products as $product)
                <label class="admin-product-check">
                    <input type="checkbox" name="{{ $productFieldName }}" value="{{ $product->id }}"
                           @checked(in_array((string) $product->id, $selectedProductIds, true))>
                    <span class="admin-product-check-copy">
                        <strong>{{ $product->name }}</strong>
                        <small>
                            @if($product->price_confirmed)
                                Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                            @else
                                Harga perlu dikonfirmasi
                            @endif
                        </small>
                    </span>
                    <span class="admin-product-check-status {{ $product->is_available && $product->price_confirmed ? 'is-available' : 'is-unavailable' }}">
                        {{ !$product->price_confirmed ? 'Perlu konfirmasi' : ($product->is_available ? 'Aktif' : 'Habis') }}
                    </span>
                </label>
            @endforeach
        </div>
    @endif
</fieldset>
