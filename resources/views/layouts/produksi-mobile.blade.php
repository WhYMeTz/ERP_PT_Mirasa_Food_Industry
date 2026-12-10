<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>@yield('title', 'Produksi WIP Lapangan - PT Mirasa Food Industry')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/qc-layout.css') }}?v={{ filemtime(public_path('css/gudang/qc/qc-layout.css')) }}">
    <style>
        .qc-appbar-inner { max-width: 580px; margin: 0 auto; gap: 0.5rem; }
        .qc-brand-section { min-width: 0; flex: 1; }
        .qc-brand-text { min-width: 0; }
        .qc-brand-title { flex-wrap: nowrap; gap: 0.35rem; white-space: nowrap; }
        .qc-brand-badge { white-space: nowrap; flex-shrink: 0; }
        .qc-brand-sub { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }
        .qc-top-actions { flex-shrink: 0; gap: 0.35rem; }
        .btn-mode-web-mob {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: auto !important;
            height: 32px !important;
            padding: 0 0.7rem !important;
            font-size: 0.74rem !important;
            font-weight: 700 !important;
            color: #0f172a !important;
            background: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 9999px !important;
            text-decoration: none !important;
            white-space: nowrap !important;
            gap: 0.3rem;
            transition: all 0.15s ease;
        }
        .btn-mode-web-mob:hover {
            background: #0f172a !important;
            color: #ffffff !important;
            border-color: #0f172a !important;
        }
        @media (max-width: 400px) {
            .qc-brand-title span:first-child { font-size: 0.88rem; }
            .qc-brand-badge { font-size: 0.6rem !important; padding: 0.1rem 0.35rem !important; }
            .qc-brand-sub { font-size: 0.66rem !important; }
            .btn-mode-web-mob { padding: 0 0.45rem !important; font-size: 0.68rem !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="qc-mobile-body">
    {{-- TOP APP BAR KHUSUS OPERASIONAL PRODUKSI HP --}}
    <header class="qc-top-appbar">
        <div class="qc-appbar-inner">
            <a href="{{ route('produksi.mobile') }}" class="qc-brand-section">
                <img src="{{ asset('images/logo.png') }}" alt="Logo PT Mirasa" class="qc-brand-logo" onerror="this.style.display='none'">
                <div class="qc-brand-text">
                    <div class="qc-brand-title">
                        <span>PT Mirasa</span>
                        <span class="qc-brand-badge">Produksi WIP</span>
                    </div>
                    <span class="qc-brand-sub">
                        {{ Auth::user()->name ?? 'Operator Produksi' }} &bull; Lapangan
                    </span>
                </div>
            </a>

            @if (Auth::user()?->isSuperAdmin() || Auth::user()?->canDo('produksi_view'))
                <div class="qc-top-actions">
                    <a href="{{ route('produksi.index') }}" class="btn-mode-web-mob" title="Buka Mode Tampilan Web ERP Desktop">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Mode Web</span>
                    </a>
                </div>
            @endif
        </div>
    </header>

    {{-- KONTEN UTAMA --}}
    <main class="qc-main-content">
        @if (session('success') && !request()->routeIs('produksi.mobile'))
            <div class="alert-qc alert-qc-success">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="alert-qc alert-qc-error">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    {{-- BOTTOM NAVIGATION BAR (INPUT, RIWAYAT, KELUAR) --}}
    <nav class="qc-bottom-nav">
        <div class="qc-bottom-nav-inner">
            <a href="{{ route('produksi.mobile') }}" class="qc-nav-item {{ request()->routeIs('produksi.mobile') ? 'active' : '' }}">
                <svg class="qc-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Input WIP</span>
            </a>

            <a href="{{ route('produksi.mobile.riwayat') }}" class="qc-nav-item {{ request()->routeIs('produksi.mobile.riwayat') ? 'active' : '' }}">
                <svg class="qc-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                <span>Riwayat</span>
            </a>

            <form action="{{ route('mobile.logout') }}" method="POST" style="display: contents;">
                @csrf
                <button type="submit" class="qc-nav-item" onclick="return confirm('Keluar dari aplikasi?');">
                    <svg class="qc-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </nav>

    @stack('scripts')
</body>
</html>
