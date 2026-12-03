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
<body>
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
                <a href="{{ route('custom.create') }}">Konsultasi Custom</a>
                <a href="{{ route('static.about') }}">Tentang</a>
                <a href="{{ route('static.contact') }}">Kontak</a>
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a class="brand" href="{{ route('home') }}">BLOOMÉ</a>
                    <p>Flowers & Stories</p>
                </div>
                <div>
                    <h3>Jelajahi</h3>
                    <p><a href="{{ route('catalog.index') }}">Katalog</a></p>
                    <p><a href="{{ route('custom.create') }}">Konsultasi Custom</a></p>
                </div>
                <div>
                    <h3>Toko Bunga</h3>
                    <p><a href="{{ route('static.about') }}">Tentang BLOOMÉ</a></p>
                    <p><a href="{{ route('static.contact') }}">Kontak</a></p>
                </div>
            </div>
            <div class="footer-bottom">BLOOMÉ — Flowers & Stories, Samarinda</div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
