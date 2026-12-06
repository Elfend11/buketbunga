@extends('layouts.app')

@section('content')
<section class="auth-page">
    <div class="auth-card">
        <span class="eyebrow">Buat Akun Baru</span>
        <h1>Daftar Pelanggan</h1>
        <p class="auth-lead">Buat akun agar riwayat chat, foto referensi, lokasi pengiriman, dan status pesananmu tersimpan dengan aman.</p>

        @if($errors->any())
            <div class="alert alert-error">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form class="form-grid" method="POST" action="{{ route('register.submit') }}">
            @csrf
            <label>
                Nama lengkap
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" placeholder="Nama lengkap Anda">
            </label>
            <label>
                Email
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email" placeholder="nama@email.com">
            </label>
            <label>
                Nomor HP (opsional)
                <input type="text" name="phone" value="{{ old('phone') }}" maxlength="25" autocomplete="tel" placeholder="0812xxxxxxxx">
            </label>
            <label>
                Alamat pengantaran utama (opsional)
                <textarea name="address" maxlength="500" placeholder="Alamat lengkap di Samarinda atau sekitar">{{ old('address') }}</textarea>
            </label>
            <label>
                Kata sandi
                <span class="password-field">
                    <input type="password" name="password" required autocomplete="new-password" placeholder="Minimal 8 karakter">
                    <button class="password-toggle" type="button" data-password-toggle
                            aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <svg class="password-icon password-icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/>
                            <circle cx="12" cy="12" r="2.75"/>
                        </svg>
                        <svg class="password-icon password-icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="m3 3 18 18"/>
                            <path d="M10.6 6.1A9.9 9.9 0 0 1 12 6c6 0 9.5 6 9.5 6a17 17 0 0 1-3.2 3.9"/>
                            <path d="M6.2 6.5C3.9 8.1 2.5 12 2.5 12s3.5 6 9.5 6a9.7 9.7 0 0 0 4.1-.9"/>
                        </svg>
                    </button>
                </span>
            </label>
            <label>
                Konfirmasi kata sandi
                <span class="password-field">
                    <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Ulangi kata sandi">
                    <button class="password-toggle" type="button" data-password-toggle
                            aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false">
                        <svg class="password-icon password-icon-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12s-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/>
                            <circle cx="12" cy="12" r="2.75"/>
                        </svg>
                        <svg class="password-icon password-icon-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="m3 3 18 18"/>
                            <path d="M10.6 6.1A9.9 9.9 0 0 1 12 6c6 0 9.5 6 9.5 6a17 17 0 0 1-3.2 3.9"/>
                            <path d="M6.2 6.5C3.9 8.1 2.5 12 2.5 12s3.5 6 9.5 6a9.7 9.7 0 0 0 4.1-.9"/>
                        </svg>
                    </button>
                </span>
            </label>
            <button class="button" type="submit">Buat Akun &amp; Lanjutkan</button>
        </form>

        <p class="auth-switch">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
        </p>
    </div>
</section>
@endsection
