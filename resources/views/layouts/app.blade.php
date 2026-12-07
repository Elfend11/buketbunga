<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'BLOOMÉ — Flowers & Stories' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body_class')">
    <div class="announcement">Buket personal untuk setiap cerita istimewa</div>
    <header class="site-header">
        <div class="container nav-wrap">
            <a class="brand" href="{{ route('home') }}">BLOOMÉ</a>
            <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="main-navigation" aria-label="Buka navigasi">
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
            </button>
            <nav class="main-nav" id="main-navigation" data-main-nav aria-label="Navigasi utama">
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('catalog.index') }}">Katalog</a>
                <a href="{{ route('static.about') }}">Tentang</a>
            </nav>
            <div class="nav-account" aria-label="Akun dan chat pelanggan">
                @auth('web')
                    <a class="nav-pill" href="{{ route('chat.index') }}">Chat</a>
                    <a class="nav-pill" href="{{ route('orders.index') }}">Pesanan</a>
                    <span class="nav-user-name">{{ Auth::guard('web')->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav-link-btn" type="submit">Keluar</button>
                    </form>
                @else
                    <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                    <a class="nav-pill nav-pill--primary" href="{{ route('register') }}">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @if(session('success') || session('info') || session('error') || session('warning'))
            <div class="container flash-stack">
                @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                @if(session('info'))<div class="alert alert-info">{{ session('info') }}</div>@endif
                @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
                @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <a class="brand footer-signature" href="{{ route('home') }}">BLOOMÉ</a>
    </footer>

    @stack('scripts')
</body>
</html>
