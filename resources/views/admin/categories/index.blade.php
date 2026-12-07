@extends('layouts.admin')

@section('content')
<header class="admin-page-header">
    <div>
        <span class="eyebrow">Katalog · pengelompokan</span>
        <h1>Kategori</h1>
        <p>Kelompokkan produk agar pelanggan lebih mudah menemukan buket.</p>
    </div>
    <span class="admin-page-count">{{ $categories->total() }} kategori</span>
</header>

<div class="admin-management-layout admin-management-layout--categories">
    <section class="admin-panel admin-create-panel">
        <div class="admin-panel-heading">
            <span class="admin-panel-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 5.5h16M4 12h16M4 18.5h16"/><circle cx="7" cy="5.5" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="10" cy="18.5" r="1.5"/></svg>
            </span>
            <div>
                <h2>Buat kategori</h2>
                <p>Kategori baru langsung tersedia untuk produk.</p>
            </div>
        </div>
        <form class="admin-form-grid" method="POST" action="{{ route('admin.categories.store') }}">
            @csrf
            <label class="admin-field">
                <span>Nama kategori <span class="admin-required-mark">*</span></span>
                <input type="text" name="name" value="{{ old('name') }}" maxlength="100" required placeholder="Contoh: Buket wisuda">
                @error('name')<small class="admin-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="admin-field">
                <span>Deskripsi <span class="admin-optional-mark">Opsional</span></span>
                <textarea name="description" rows="4" maxlength="500" placeholder="Deskripsi singkat kategori">{{ old('description') }}</textarea>
                @error('description')<small class="admin-field-error">{{ $message }}</small>@enderror
            </label>
            <button class="button admin-submit-button" type="submit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambahkan kategori
            </button>
        </form>
    </section>

    <section class="admin-records-section">
        <div class="admin-records-heading">
            <div>
                <h2>Kategori katalog</h2>
                <p>Kelola nama, deskripsi, dan status publikasi.</p>
            </div>
            <form class="admin-search-form" method="GET" action="{{ route('admin.categories.index') }}">
                <label class="sr-only" for="category-search">Cari kategori</label>
                <input id="category-search" type="search" name="q" value="{{ $search }}" placeholder="Cari kategori">
                <button class="button button-secondary" type="submit" aria-label="Cari kategori">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4 4"/></svg>
                    <span>Cari</span>
                </button>
            </form>
        </div>

        <div class="admin-category-list">
            @forelse($categories as $category)
                <article class="admin-category-card">
                    <div class="admin-category-summary">
                        <span class="admin-category-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3.5 14 9l5.5 2-5.5 2-2 5.5L10 13l-5.5-2L10 9l2-5.5Z"/></svg>
                        </span>
                        <span class="admin-category-copy">
                            <strong>{{ $category->name }}</strong>
                            <small>{{ $category->products_count }} produk · {{ $category->is_active ? 'Aktif di katalog' : 'Tidak aktif' }}</small>
                            @if($category->description)<span>{{ $category->description }}</span>@endif
                        </span>
                        <details class="admin-edit-disclosure admin-category-edit">
                            <summary>
                                <span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m14 5 5 5M4 20l4.3-.9L19 8.4 15.6 5 4.9 15.7 4 20Z"/></svg>
                                    Edit
                                </span>
                                <svg class="admin-disclosure-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <form class="admin-form-grid admin-edit-form" method="POST" action="{{ route('admin.categories.update', $category->id) }}">
                                @csrf
                                @method('PUT')
                                <label class="admin-field">
                                    <span>Nama kategori</span>
                                    <input type="text" name="name" value="{{ $category->name }}" maxlength="100" required>
                                </label>
                                <label class="admin-field">
                                    <span>Deskripsi</span>
                                    <textarea name="description" rows="3" maxlength="500">{{ $category->description }}</textarea>
                                </label>
                                <label class="admin-inline-choice">
                                    <input type="checkbox" name="is_active" value="1" @checked($category->is_active)>
                                    <span>Aktif di katalog</span>
                                </label>
                                <button class="button button-secondary" type="submit">Simpan perubahan</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category->id) }}"
                              data-confirm="Kategori hanya dapat dihapus jika tidak memiliki produk."
                              data-confirm-title="Hapus kategori?"
                              data-confirm-label="Ya, hapus kategori">
                            @csrf
                            @method('DELETE')
                            <button class="admin-icon-button admin-icon-button--danger" type="submit" aria-label="Hapus kategori {{ $category->name }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4.5 7h15M10 11v6m4-6v6M6.5 7l.8 13h9.4l.8-13M9 7V4h6v3"/></svg>
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="admin-empty-state">
                    <span class="admin-empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 5.5h16M4 12h16M4 18.5h16"/></svg>
                    </span>
                    <h3>{{ $search !== '' ? 'Kategori tidak ditemukan' : 'Belum ada kategori' }}</h3>
                    <p>{{ $search !== '' ? 'Coba kata kunci lain atau reset pencarian.' : 'Tambahkan kategori untuk mulai mengatur katalog BLOOMÉ.' }}</p>
                    @if($search !== '')<a class="chat-inline-link" href="{{ route('admin.categories.index') }}">Hapus pencarian</a>@endif
                </div>
            @endforelse
        </div>
        @include('admin.partials.pagination', ['paginator' => $categories, 'label' => 'kategori'])
    </section>
</div>
@endsection
