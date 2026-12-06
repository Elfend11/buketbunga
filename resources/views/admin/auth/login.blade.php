@extends('layouts.app')
@section('content')
<section class="admin-login-page">
    <div class="admin-login-panel">
    <span class="eyebrow">BLOOMÉ — Flowers & Stories</span>
    <h1>Login Admin</h1>
    @if($errors->any())
        <div class="alert alert-error">{{ $errors->first() }}</div>
    @endif
    <form class="form-grid" method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required>
        </label>
        <label>Password
            <span class="password-field">
                <input type="password" name="password" required>
                <button class="password-toggle" type="button" data-password-toggle
                        aria-label="Tampilkan password" aria-pressed="false">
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
        <label><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button class="button" type="submit">Masuk</button>
    </form>
    </div>
</section>
@endsection
