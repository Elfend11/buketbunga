@extends('layouts.admin')

@section('content')
<header class="admin-page-header">
    <div>
        <span class="eyebrow">BLOOMÉ · profil dan operasional</span>
        <h1>Pengaturan</h1>
        <p>Perbarui profil administrator dan informasi toko yang digunakan pelanggan.</p>
    </div>
</header>

<form class="admin-settings-form" method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    @method('PUT')

    <section class="admin-panel admin-settings-panel">
        <div class="admin-panel-heading">
            <span class="admin-panel-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
            </span>
            <div><h2>Profil administrator</h2><p>Nama yang digunakan pada sesi pengelolaan toko.</p></div>
        </div>
        <div class="admin-form-grid admin-form-grid--two">
            <label class="admin-field admin-field--full">
                <span>Nama administrator <span class="admin-required-mark">*</span></span>
                <input type="text" name="name" value="{{ old('name', $admin->name) }}" maxlength="100" required autocomplete="name">
                @error('name')<small class="admin-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="admin-field">
                <span>Kata sandi saat ini</span>
                <input type="password" name="current_password" autocomplete="current-password">
                <small class="admin-help-text">Diperlukan jika ingin mengganti kata sandi.</small>
                @error('current_password')<small class="admin-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="admin-field">
                <span>Kata sandi baru</span>
                <input type="password" name="new_password" autocomplete="new-password" minlength="8">
                <small class="admin-help-text">Kosongkan jika tidak ingin mengganti kata sandi.</small>
                @error('new_password')<small class="admin-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="admin-field admin-field--full">
                <span>Konfirmasi kata sandi baru</span>
                <input type="password" name="new_password_confirmation" autocomplete="new-password" minlength="8">
            </label>
        </div>
    </section>

    <section class="admin-panel admin-settings-panel">
        <div class="admin-panel-heading">
            <span class="admin-panel-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 10.5 12 4l8 6.5V20H4v-9.5Z"/><path d="M9 20v-6h6v6"/></svg>
            </span>
            <div><h2>Informasi toko</h2><p>Informasi ini ditampilkan di website dan percakapan pelanggan.</p></div>
        </div>
        <div class="admin-form-grid admin-form-grid--two">
            <label class="admin-field">
                <span>Nomor WhatsApp resmi <span class="admin-optional-mark">Opsional</span></span>
                <input type="tel" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}" maxlength="20" placeholder="Contoh: +62 812 3456 7890" autocomplete="tel">
                <small class="admin-help-text">Gunakan nomor bisnis yang telah dikonfirmasi.</small>
                @error('whatsapp_number')<small class="admin-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="admin-field">
                <span>Jam operasional <span class="admin-optional-mark">Opsional</span></span>
                <input type="text" name="operational_hours" value="{{ old('operational_hours', $settings['operational_hours']) }}" maxlength="255" placeholder="Contoh: Senin–Sabtu, 09.00–18.00">
                @error('operational_hours')<small class="admin-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="admin-field admin-field--full">
                <span>Alamat toko <span class="admin-optional-mark">Opsional</span></span>
                <textarea name="shop_address" rows="4" maxlength="500" placeholder="Alamat toko BLOOMÉ">{{ old('shop_address', $settings['shop_address']) }}</textarea>
                @error('shop_address')<small class="admin-field-error">{{ $message }}</small>@enderror
            </label>
        </div>
    </section>

    <div class="admin-form-actions">
        <button class="button" type="submit">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1Z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/></svg>
            Simpan pengaturan
        </button>
    </div>
</form>
@endsection
