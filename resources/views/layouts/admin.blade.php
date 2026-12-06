<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin — BLOOMÉ' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    <aside class="admin-sidebar">
        <a class="brand" href="{{ route('admin.dashboard') }}">BLOOMÉ</a>
        <nav class="admin-nav" aria-label="Navigasi admin">
            <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')])>Dashboard</a>
            <a href="{{ route('admin.chat.index') }}" @class(['is-active' => request()->routeIs('admin.chat.*')])>
                Live Chat
                @php($adminUnreadChats = (int) \App\Models\Conversation::sum('owner_unread_count'))
                @if($adminUnreadChats > 0)
                    <span class="admin-nav-badge">{{ $adminUnreadChats }}</span>
                @endif
            </a>
            <a href="{{ route('admin.orders.index') }}" @class(['is-active' => request()->routeIs('admin.orders.*')])>Pesanan</a>
            <a href="{{ route('admin.categories.index') }}" @class(['is-active' => request()->routeIs('admin.categories.*')])>Kategori</a>
            <a href="{{ route('admin.products.index') }}" @class(['is-active' => request()->routeIs('admin.products.*')])>Produk</a>
            <a href="{{ route('admin.personalization.index') }}" @class(['is-active' => request()->routeIs('admin.personalization.*')])>Personalisasi</a>
            <a href="{{ route('admin.addons.index') }}" @class(['is-active' => request()->routeIs('admin.addons.*')])>Add-on</a>
            <a href="{{ route('admin.settings.index') }}" @class(['is-active' => request()->routeIs('admin.settings.*')])>Pengaturan</a>
        </nav>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button class="button button-secondary" type="submit">Keluar</button>
        </form>
    </aside>
    <main class="admin-main">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
        @if(session('warning'))<div class="alert alert-warning" role="status">{{ session('warning') }}</div>@endif
        @if(session('info'))<div class="alert alert-info" role="status">{{ session('info') }}</div>@endif
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
