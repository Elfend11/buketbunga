@extends('layouts.admin')

@section('content')
<header class="admin-page-header">
    <div>
        <span class="eyebrow">Katalog · pilihan pelanggan</span>
        <h1>{{ $selectedProduct ? 'Opsi · ' . $selectedProduct->name : 'Opsi personalisasi produk' }}</h1>
        <p>
            {{ $selectedProduct ? 'Atur pilihan dan nilai yang berlaku untuk produk ini.' : 'Atur variasi kustomisasi dan hubungkan setiap opsi ke produk yang sesuai.' }}
            @if($selectedProduct)
                <a class="chat-inline-link" href="{{ route('admin.products.edit', $selectedProduct->id) }}">Kembali ke produk</a>
            @endif
        </p>
    </div>
    <span class="admin-page-count">{{ $options->total() }} opsi</span>
</header>

<section class="admin-panel admin-create-panel admin-create-panel--wide">
    <div class="admin-panel-heading">
        <span class="admin-panel-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3.5 14 9l5.5 2-5.5 2-2 5.5L10 13l-5.5-2L10 9l2-5.5Z"/></svg>
        </span>
        <div>
            <h2>Buat opsi personalisasi</h2>
            <p>Hubungkan opsi ke produk yang memang menawarkan pilihan tersebut.</p>
        </div>
    </div>

    <form class="admin-form-grid admin-form-grid--two" method="POST" action="{{ route('admin.personalization.store', $selectedProduct ? ['product_id' => $selectedProduct->id] : []) }}">
        @csrf
        <label class="admin-field">
            <span>Nama opsi <span class="admin-required-mark">*</span></span>
            <input type="text" name="name" value="{{ old('name') }}" maxlength="100" required placeholder="Contoh: Warna wrapping">
            @error('name')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-field">
            <span>Tipe pilihan</span>
            <select name="type" required>
                <option value="select" @selected(old('type', 'select') === 'select')>Daftar pilihan</option>
                <option value="radio" @selected(old('type') === 'radio')>Pilihan tunggal</option>
                <option value="color_swatch" @selected(old('type') === 'color_swatch')>Swatch warna</option>
            </select>
            @error('type')<small class="admin-field-error">{{ $message }}</small>@enderror
        </label>
        <label class="admin-inline-choice">
            <input type="checkbox" name="is_required" value="1" @checked(old('is_required'))>
            <span>Wajib dipilih pelanggan</span>
        </label>
        @include('admin.partials.product-checklist', [
            'products' => $products,
            'selectedProductIds' => old('product_ids', $selectedProduct ? [$selectedProduct->id] : []),
        ])
        <button class="button admin-submit-button" type="submit">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Buat opsi
        </button>
    </form>
</section>

<section class="admin-records-section admin-personalization-records">
    <div class="admin-records-heading">
        <div>
            <h2>Opsi tersimpan</h2>
            <p>Kelola nilai dan harga tambahan tanpa meninggalkan halaman.</p>
        </div>
        <form class="admin-search-form" method="GET" action="{{ route('admin.personalization.index') }}">
            @if($selectedProduct)<input type="hidden" name="product_id" value="{{ $selectedProduct->id }}">@endif
            <label class="sr-only" for="personalization-search">Cari opsi personalisasi</label>
            <input id="personalization-search" type="search" name="q" value="{{ $search }}" placeholder="Cari nama opsi">
            <button class="button button-secondary" type="submit" aria-label="Cari opsi">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4"/></svg>
                <span>Cari</span>
            </button>
        </form>
    </div>

    <div class="admin-record-list">
        @forelse($options as $option)
            <article class="admin-option-card">
                <header class="admin-option-heading">
                    <div class="admin-option-title">
                        <div class="admin-option-title-line">
                            <h3>{{ $option->name }}</h3>
                            <span class="admin-type-pill">{{ $option->type === 'color_swatch' ? 'Swatch warna' : ($option->type === 'radio' ? 'Pilihan tunggal' : 'Daftar pilihan') }}</span>
                            <span class="admin-status-pill {{ $option->is_required ? 'is-required' : 'is-optional' }}">
                                <span aria-hidden="true"></span>{{ $option->is_required ? 'Wajib' : 'Opsional' }}
                            </span>
                        </div>
                        <p>
                            {{ $option->products->isNotEmpty() ? 'Untuk: ' . $option->products->pluck('name')->join(', ') : 'Belum dihubungkan ke produk tertentu' }}
                            · {{ $option->values->count() }} nilai pilihan
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.personalization.destroy', $option->id) }}"
                          data-confirm="Opsi dan seluruh nilainya akan dihapus dari katalog. Tindakan ini tidak dapat dibatalkan."
                          data-confirm-title="Hapus opsi personalisasi?"
                          data-confirm-label="Ya, hapus opsi">
                        @csrf
                        @method('DELETE')
                        <button class="admin-text-danger" type="submit" aria-label="Hapus opsi {{ $option->name }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4.5 7h15M10 11v6m4-6v6M6.5 7l.8 13h9.4l.8-13M9 7V4h6v3"/></svg>
                            Hapus opsi
                        </button>
                    </form>
                </header>

                <details class="admin-edit-disclosure">
                    <summary>
                        <span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m14 5 5 5M4 20l4.3-.9L19 8.4 15.6 5 4.9 15.7 4 20Z"/></svg>
                            Edit opsi dan relasi produk
                        </span>
                        <svg class="admin-disclosure-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <form class="admin-form-grid admin-form-grid--two admin-edit-form" method="POST" action="{{ route('admin.personalization.update', $option->id) }}">
                        @csrf
                        @method('PUT')
                        <label class="admin-field">
                            <span>Nama opsi</span>
                            <input type="text" name="name" value="{{ $option->name }}" maxlength="100" required>
                        </label>
                        <label class="admin-field">
                            <span>Tipe pilihan</span>
                            <select name="type" required>
                                <option value="select" @selected($option->type === 'select')>Daftar pilihan</option>
                                <option value="radio" @selected($option->type === 'radio')>Pilihan tunggal</option>
                                <option value="color_swatch" @selected($option->type === 'color_swatch')>Swatch warna</option>
                            </select>
                        </label>
                        <label class="admin-inline-choice">
                            <input type="checkbox" name="is_required" value="1" @checked($option->is_required)>
                            <span>Wajib dipilih pelanggan</span>
                        </label>
                        @include('admin.partials.product-checklist', [
                            'products' => $products,
                            'selectedProductIds' => $option->products->modelKeys(),
                        ])
                        <button class="button admin-submit-button" type="submit">Simpan opsi</button>
                    </form>
                </details>

                <section class="admin-values-section">
                    <div class="admin-values-heading">
                        <div>
                            <h4>Nilai pilihan</h4>
                            <p>Harga tambahan per nilai ditampilkan dalam Rupiah.</p>
                        </div>
                        <details class="admin-add-value">
                            <summary class="button button-secondary">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                Tambah nilai
                            </summary>
                            <form class="admin-value-form" method="POST" action="{{ route('admin.personalization.values.store', $option->id) }}">
                                @csrf
                                <label class="admin-field">
                                    <span>Nama nilai <span class="admin-required-mark">*</span></span>
                                    <input type="text" name="value_name" maxlength="100" required placeholder="Contoh: Dusty rose">
                                </label>
                                @include('admin.partials.money-field', [
                                    'id' => 'option-' . $option->id . '-new-value-price',
                                    'name' => 'additional_price',
                                    'label' => 'Harga tambahan',
                                    'value' => '0',
                                    'min' => 0,
                                    'step' => 500,
                                    'required' => true,
                                    'error' => '',
                                ])
                                <label class="admin-field">
                                    <span>Kode warna <span class="admin-optional-mark">Opsional</span></span>
                                    <input type="text" name="color_hex" maxlength="20" placeholder="#E99AAF">
                                </label>
                                <label class="admin-inline-choice">
                                    <input type="checkbox" name="is_available" value="1" checked>
                                    <span>Tersedia</span>
                                </label>
                                <button class="button" type="submit">Simpan nilai</button>
                            </form>
                        </details>
                    </div>

                    @if($option->values->isEmpty())
                        <div class="admin-inline-empty">Belum ada nilai pilihan. Tambahkan nilai agar opsi ini bisa digunakan di katalog.</div>
                    @else
                        <div class="admin-value-list">
                            @foreach($option->values as $value)
                                <article class="admin-value-card">
                                    <div class="admin-value-summary">
                                        <span class="admin-swatch" aria-hidden="true">
                                            @if(preg_match('/^#[0-9a-fA-F]{6}$/', (string) $value->color_hex))
                                                <span style="background-color: {{ $value->color_hex }}"></span>
                                            @else
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 17.5 9.5 12l3.5 3.5 3-3 4 5H4Z"/><circle cx="9" cy="8" r="2"/></svg>
                                            @endif
                                        </span>
                                        <span class="admin-value-name">{{ $value->value_name }}</span>
                                        <strong class="admin-price">+Rp {{ number_format((float) $value->additional_price, 0, ',', '.') }}</strong>
                                        <span class="admin-status-pill {{ $value->is_available ? 'is-available' : 'is-unavailable' }}">
                                            <span aria-hidden="true"></span>{{ $value->is_available ? 'Tersedia' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                    <details class="admin-value-edit">
                                        <summary>Edit nilai</summary>
                                        <form class="admin-value-form admin-value-form--edit" method="POST" action="{{ route('admin.personalization.values.update', [$option->id, $value->id]) }}">
                                            @csrf
                                            @method('PUT')
                                            <label class="admin-field">
                                                <span>Nama nilai</span>
                                                <input type="text" name="value_name" value="{{ $value->value_name }}" maxlength="100" required>
                                            </label>
                                            @include('admin.partials.money-field', [
                                                'id' => 'option-' . $option->id . '-value-' . $value->id . '-price',
                                                'name' => 'additional_price',
                                                'label' => 'Harga tambahan',
                                                'value' => (string) $value->additional_price,
                                                'min' => 0,
                                                'step' => 500,
                                                'required' => true,
                                                'error' => '',
                                            ])
                                            <label class="admin-field">
                                                <span>Kode warna</span>
                                                <input type="text" name="color_hex" value="{{ $value->color_hex }}" maxlength="20" placeholder="#E99AAF">
                                            </label>
                                            <label class="admin-inline-choice">
                                                <input type="checkbox" name="is_available" value="1" @checked($value->is_available)>
                                                <span>Tersedia</span>
                                            </label>
                                            <button class="button button-secondary" type="submit">Perbarui nilai</button>
                                        </form>
                                        <form class="admin-value-delete" method="POST" action="{{ route('admin.personalization.values.destroy', [$option->id, $value->id]) }}"
                                              data-confirm="Nilai ini akan dihapus dari opsi personalisasi."
                                              data-confirm-title="Hapus nilai pilihan?"
                                              data-confirm-label="Ya, hapus nilai">
                                            @csrf
                                            @method('DELETE')
                                            <button class="admin-text-danger" type="submit">Hapus nilai</button>
                                        </form>
                                    </details>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            </article>
        @empty
            <div class="admin-empty-state">
                <span class="admin-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 3.5 14 9l5.5 2-5.5 2-2 5.5L10 13l-5.5-2L10 9l2-5.5Z"/></svg>
                </span>
                <h3>{{ $search !== '' ? 'Opsi tidak ditemukan' : 'Belum ada opsi personalisasi' }}</h3>
                <p>{{ $search !== '' ? 'Coba kata kunci lain atau reset pencarian.' : 'Buat opsi agar pelanggan dapat menyesuaikan buket sesuai preferensi mereka.' }}</p>
                @if($search !== '')                <a class="chat-inline-link" href="{{ route('admin.personalization.index', $selectedProduct ? ['product_id' => $selectedProduct->id] : []) }}">Hapus pencarian</a>@endif
            </div>
        @endforelse
    </div>

    @include('admin.partials.pagination', ['paginator' => $options, 'label' => 'personalisasi'])
</section>
@endsection
