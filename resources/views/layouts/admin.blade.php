@php
    $adminNotices = array_values(array_filter([
        ['type' => 'success', 'message' => session('success')],
        ['type' => 'error', 'message' => session('error')],
        ['type' => 'warning', 'message' => session('warning')],
        ['type' => 'info', 'message' => session('info')],
    ], fn ($notice) => filled($notice['message'])));
@endphp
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
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js'])
</head>
<body class="admin-body @yield('body_class')">
    <aside class="admin-sidebar" id="admin-sidebar">
        <div class="admin-brand-lockup">
            <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="BLOOMÉ Admin, ke dashboard">
                <span class="admin-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M16 26V13m0 7c-5.7 0-9-3.1-9-8.5 5.4 0 9 2.8 9 8.5Zm0-4c0-5.7 3.6-8.5 9-8.5 0 5.4-3.3 8.5-9 8.5Z"/>
                        <path d="M16 13c-3.4-2-3.7-5.8 0-8.4 3.7 2.6 3.4 6.4 0 8.4Z"/>
                    </svg>
                </span>
                <span>BLOOMÉ</span>
            </a>
            <span class="admin-brand-caption">STUDIO · ADMIN</span>
        </div>

        <div class="admin-sidebar-section-label">Workspace</div>
        <nav class="admin-nav" aria-label="Navigasi admin">
            <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')]) @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1"/><rect x="13.5" y="3.5" width="7" height="7" rx="1"/><rect x="3.5" y="13.5" width="7" height="7" rx="1"/><rect x="13.5" y="13.5" width="7" height="7" rx="1"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.chat.index') }}" @class(['is-active' => request()->routeIs('admin.chat.*')]) @if(request()->routeIs('admin.chat.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5 8.1 8.1 0 0 1-3.2-.7L4 20l1.5-4A7.4 7.4 0 0 1 4.5 12 7.5 7.5 0 0 1 12 4.5h.5A7.5 7.5 0 0 1 20 11.5Z"/><path d="M8.5 12h.01m3.5 0h.01m3.5 0h.01"/></svg>
                <span>Live Chat</span>
                @php($adminUnreadChats = (int) \App\Models\Conversation::sum('owner_unread_count'))
                @if($adminUnreadChats > 0)
                    <span class="admin-nav-badge">{{ $adminUnreadChats }}</span>
                @endif
            </a>
            <a href="{{ route('admin.orders.index') }}" @class(['is-active' => request()->routeIs('admin.orders.*')]) @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 4h14l1 16H4L5 4Z"/><path d="M9 8a3 3 0 0 0 6 0"/></svg>
                <span>Pesanan</span>
            </a>
            <span class="admin-sidebar-section-label admin-sidebar-section-label--spaced">Katalog &amp; kustomisasi</span>
            <a href="{{ route('admin.categories.index') }}" @class(['is-active' => request()->routeIs('admin.categories.*')]) @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 5.5h16M4 12h16M4 18.5h16"/><circle cx="7" cy="5.5" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="10" cy="18.5" r="1.5"/></svg>
                <span>Kategori</span>
            </a>
            <a href="{{ route('admin.products.index') }}" @class(['is-active' => request()->routeIs('admin.products.*')]) @if(request()->routeIs('admin.products.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 3 8.5 4.5v9L12 21l-8.5-4.5v-9L12 3Z"/><path d="m3.8 7.7 8.2 4.5 8.2-4.5M12 12.2V21"/></svg>
                <span>Produk</span>
            </a>
            <span class="admin-sidebar-section-label admin-sidebar-section-label--spaced">Toko</span>
            <a href="{{ route('admin.settings.index') }}" @class(['is-active' => request()->routeIs('admin.settings.*')]) @if(request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8.6 8.6 0 0 1-1.8 1.1l-.3 1.8h-2.8l-.3-1.8a8.6 8.6 0 0 1-1.8-1.1l-1.7.7-1.4-2.4 1.4-1.1a7.8 7.8 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8.6 8.6 0 0 1 1.8-1.1l.3-1.8h2.8l.3 1.8a8.6 8.6 0 0 1 1.8 1.1l1.7-.7 1.4 2.4-1.4 1.1a7.8 7.8 0 0 1 0 2Z"/></svg>
                <span>Pengaturan</span>
            </a>
        </nav>

        <div class="admin-sidebar-footer">
            <div class="admin-owner-chip">
                <span class="admin-owner-avatar">{{ \Illuminate\Support\Str::of(Auth::guard('admin')->user()->name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}</span>
                <span><strong>{{ Auth::guard('admin')->user()->name }}</strong><small>Administrator</small></span>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="admin-logout-button" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M10 4H5v16h5M14 8l4 4-4 4m4-4H9"/></svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <main class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-context">
                <div data-admin-controls></div>
                <span class="admin-topbar-overline">BLOOMÉ · FLOWERS &amp; STORIES</span>
                <span class="admin-topbar-caption">Ruang kerja pemilik</span>
            </div>
            <a class="admin-topbar-store-link" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">
                <span class="admin-online-dot" aria-hidden="true"></span>
                <span>Lihat website</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M14 4h6v6m-.5-5.5L11 13"/><path d="M18 13v6H5V6h6"/></svg>
            </a>
        </header>

        <div class="admin-content">
            <div class="admin-flash-fallback" data-admin-flash-fallback>
                @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
                @if(session('warning'))<div class="alert alert-warning" role="status">{{ session('warning') }}</div>@endif
                @if(session('info'))<div class="alert alert-info" role="status">{{ session('info') }}</div>@endif
            </div>

            @if($errors->any())
                <div class="admin-validation-summary" role="alert">
                    <div class="admin-validation-summary-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3.5 21 20H3L12 3.5Z"/><path d="M12 9v4.5M12 17.2h.01"/></svg>
                    </div>
                    <div>
                        <strong>Periksa kembali formulir</strong>
                        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script id="admin-notifications" type="application/json">@json($adminNotices)</script>
    @stack('scripts')
</body>
</html>
