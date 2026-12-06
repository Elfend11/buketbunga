@extends('layouts.app')

@section('content')
<section class="auth-page">
    <div class="auth-card">
        <span class="eyebrow">Akun Pelanggan BLOOMÉ</span>
        <h1>Masuk untuk Memesan</h1>
        <p class="auth-lead">Masuk ke akunmu untuk memulai chat pemesanan, berkonsultasi dengan Asisten BLOOMÉ maupun owner, serta memantau status buketmu.</p>

        @if($errors->any())
            <div class="alert alert-error">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form class="form-grid" method="POST" action="{{ route('login.submit') }}">
            @csrf
            <label>
                Email
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com">
            </label>
            <label>
                Kata sandi
                <span class="password-field">
                    <input type="password" name="password" required autocomplete="current-password" placeholder="Minimal 8 karakter">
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
            <label class="choice-row">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span>Ingat sesi saya di perangkat ini</span>
            </label>
            <button class="button" type="submit">Masuk &amp; Lanjutkan</button>
        </form>

        <p class="auth-switch">
            Belum memiliki akun? <a href="{{ route('register') }}">Daftar sekarang</a>
        </p>
    </div>
</section>
@endsection
