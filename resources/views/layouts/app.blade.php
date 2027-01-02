<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ERP PT Mirasa Food Industry')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background-color: #f8fafc;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        main {
            flex: 1;
            width: 100%;
            max-width: 100%;
            margin: 1.25rem 0;
            padding: 0 1.75rem;
        }

        @media (max-width: 768px) {
            main {
                padding: 0 0.85rem;
                margin: 0.85rem 0;
            }
        }

        .table-compact th,
        .table-compact td {
            padding: 0.5rem 0.45rem !important;
            vertical-align: middle;
        }

        .table-compact .form-control {
            padding: 0.4rem 0.5rem !important;
            font-size: 0.825rem !important;
            border-radius: 6px !important;
        }

        .alert {
            padding: 1rem 1.25rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.925rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Standar Global Tombol Reset Filter ERP (SSOT: <x-btn-reset />) */
        .btn-erp-reset {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            height: 38px;
            padding: 0 0.85rem;
            background: #ffffff;
            color: #475569;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.8125rem;
            font-weight: 600;
            line-height: 1;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            flex-shrink: 0;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .btn-erp-reset:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .btn-erp-reset svg {
            flex-shrink: 0;
        }

        .btn-erp-reset.is-reset-hidden {
            display: none !important;
        }

        /* Pastikan field error tetap bergaris merah meski sedang dalam kondisi focus */
        .po-input-error:focus,
        .is-invalid:focus {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.18) !important;
            outline: none !important;
        }

        .alert-success {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-error {
            background-color: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            overflow: hidden;
        }

        .card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.625rem 1.125rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #0284c7;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #0369a1;
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .btn-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        .btn-danger:hover {
            background: #fecaca;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.8rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            text-align: left;
            padding: 0.875rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
        }

        td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
        }

        tr:hover td {
            background: #fafafa;
        }

        .badge {
            display: inline-block;
            padding: 0.25rem 0.625rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-info {
            background: #e0f2fe;
            color: #0369a1;
        }

        .badge-success {
            background: #ecfdf5;
            color: #065f46;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.375rem;
            font-weight: 600;
            font-size: 0.875rem;
            color: #334155;
        }

        .form-control {
            width: 100%;
            padding: 0.625rem 0.875rem;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            font-size: 0.925rem;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-control:focus {
            border-color: #0284c7;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        .form-error {
            color: #dc2626;
            font-size: 0.8rem;
            margin-top: 0.25rem;
        }

        /* Laravel & Bootstrap Pagination Controls Styling */
        nav[role="navigation"] {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        nav[role="navigation"] svg,
        .pagination svg,
        nav svg:not(.sb-tree-active-svg) {
            width: 1.15rem !important;
            height: 1.15rem !important;
            max-width: 1.15rem !important;
            max-height: 1.15rem !important;
            display: inline-block !important;
            vertical-align: middle !important;
        }

        nav[role="navigation"] div,
        nav[role="navigation"] span,
        nav[role="navigation"] a {
            font-size: 0.825rem !important;
        }

        .pagination {
            display: flex;
            list-style: none;
            gap: 0.25rem;
            align-items: center;
            padding: 0;
            margin: 0;
        }

        .page-item .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.35rem 0.65rem;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            min-width: 2rem;
            height: 2rem;
        }

        .page-item.active .page-link {
            background: #0284c7;
            color: #ffffff;
            border-color: #0284c7;
        }

        .page-item.disabled .page-link {
            color: #94a3b8;
            background: #f8fafc;
            border-color: #e2e8f0;
            cursor: not-allowed;
        }

        /* Modal Popup Styling */
        .modal-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .modal-backdrop.show {
            display: flex;
        }

        .modal-dialog {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            width: 100%;
            max-width: 620px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            animation: modalSlideIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-16px) scale(0.97);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f172a;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #94a3b8;
            line-height: 1;
            transition: color 0.15s;
        }

        .modal-close:hover {
            color: #334155;
        }

        .modal-body {
            padding: 1.5rem;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #f1f5f9;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            background: #f8fafc;
        }

        footer {
            text-align: center;
            padding: 1.5rem;
            color: #94a3b8;
            font-size: 0.85rem;
            border-top: 1px solid #e2e8f0;
            margin-top: auto;
        }

        /* ============================================================
           GLOBAL STANDARD SMART ACTION DROPDOWN (MIRASA ERP)
           ============================================================ */
        .btn-action-trigger {
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: #1e293b;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 0.32rem 0.75rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .btn-action-trigger:hover,
        .btn-action-trigger.active {
            background: #f0fdf4;
            border-color: #059669;
            color: #059669;
        }

        .action-dropdown-menu {
            display: none;
            position: fixed;
            z-index: 999999 !important;
            min-width: 195px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            padding: 0.35rem 0;
            text-align: left;
            overflow: hidden;
            animation: fadeInSmartDropdown 0.12s ease-out;
        }

        @keyframes fadeInSmartDropdown {
            from {
                opacity: 0;
                transform: scale(0.96);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .action-dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.55rem 0.95rem;
            font-size: 0.8125rem;
            font-weight: 500;
            color: #1e293b;
            text-decoration: none;
            transition: background 0.12s ease, color 0.12s ease;
            cursor: pointer;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
            box-sizing: border-box;
        }

        .action-dropdown-item:hover {
            background: #f0fdf4;
            color: #059669;
        }

        .action-dropdown-item.danger-item {
            color: #dc2626;
        }

        .action-dropdown-item.danger-item:hover {
            background: #fef2f2;
            color: #dc2626;
        }

        .action-dropdown-divider {
            height: 1px;
            background: #f1f5f9;
            margin: 0.3rem 0;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/layouts/sidebar.css') }}?v={{ filemtime(public_path('css/layouts/sidebar.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/layouts/erp-toast.css') }}?v={{ filemtime(public_path('css/layouts/erp-toast.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/components/row-stepper.css') }}?v={{ filemtime(public_path('css/components/row-stepper.css')) }}">
    @stack('styles')
</head>

<body>
    <script>
        (function () {
            try {
                if (window.innerWidth <= 900 || localStorage.getItem('sbClosed') === '1') {
                    document.body.classList.add('sb-closed');
                }
            } catch (e) {
                if (window.innerWidth <= 900) document.body.classList.add('sb-closed');
            }
        })();
    </script>

    <button type="button" id="sbToggle" class="sb-icon-btn" onclick="toggleSidebar()" title="Buka menu (Ctrl+B)" aria-label="Buka menu">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    </button>
    <div class="sb-overlay" id="sbOverlay" onclick="toggleSidebar()"></div>

    <aside class="sb-sidebar" id="sbSidebar" aria-label="Navigasi Utama">
        {{-- HEADER SIDEBAR --}}
        <div class="sb-header">
            <a href="{{ Auth::check() ? route(Auth::user()->getDashboardRoute()) : url('/') }}" class="sb-brand">
                <img src="{{ asset('images/logo.png') }}" alt="Logo PT Mirasa" class="sb-brand-logo">
                <div class="sb-brand-text">
                    <span class="sb-brand-name">MIRASA</span>
                    <span class="sb-brand-sub">FOOD ERP</span>
                </div>
            </a>
            <button type="button" id="sbCollapse" class="sb-icon-btn" onclick="toggleSidebar()" title="Sembunyikan menu (Ctrl+B)" aria-label="Sembunyikan menu">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="16" rx="2" stroke-width="1.8" />
                    <path stroke-linecap="round" stroke-width="1.8" d="M9 4v16" />
                </svg>
            </button>
        </div>

        @auth
            @php
                $sbCounts = \App\Services\SidebarBadgeService::getCounts();
            @endphp
            {{-- SEARCH BAR --}}
            <div class="sb-search-wrap">
                <div class="sb-search-box" id="sbSearchBox">
                    <svg class="sb-search-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                    </svg>
                    <input type="text" id="sbSearchInput" class="sb-search-input" placeholder="Search..." autocomplete="off" aria-label="Cari menu navigasi">
                    <kbd class="sb-search-kbd">Ctrl+K</kbd>
                    <button type="button" id="sbSearchClear" class="sb-search-clear" title="Bersihkan pencarian" aria-label="Bersihkan pencarian">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- TREE NAVIGATION (5 SECTIONS) --}}
            <nav class="sb-nav" id="sbNav">
                {{-- SECTION 1: UTAMA --}}
                @if (Auth::user()->canAccessDashboard() || Auth::user()->canApprovePo())
                    <div class="sb-section">
                        <div class="sb-section-label">UTAMA</div>

                        @if (Auth::user()->canAccessDashboard())
                            <a href="{{ route('dashboard') }}" class="sb-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                                <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z" />
                                </svg>
                                <span class="sb-nav-label">Dashboard</span>
                            </a>
                        @endif

                        @if (Auth::user()->canAccessPortalAtasan())
                            <a href="{{ route(Auth::user()->getPortalAtasanEntryRoute()) }}"
                                class="sb-nav-item sb-nav-approval {{ request()->routeIs('gudang.po.approval_center*', 'gudang.po.review') ? 'active' : '' }}"
                                title="Buka Ruang Kerja Eksekutif / Portal Pimpinan">
                                <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span class="sb-nav-label">Portal Pimpinan</span>
                                @if ($sbCounts['po_pending_approval'] > 0)
                                    <span class="sb-badge sb-badge-dark">{{ $sbCounts['po_pending_approval'] }}</span>
                                @endif
                            </a>
                        @endif
                    </div>
                @endif

                {{-- SECTION 2: PENGADAAN & STOK --}}
                @if (Auth::user()->canAccessPo() || Auth::user()->canAccessRetur() || Auth::user()->canAccessHutang() || Auth::user()->canAccessQc() || Auth::user()->canAccessTerima() || Auth::user()->canAccessStok() || Auth::user()->canAccessAdjustment() || Auth::user()->canAccessStokProduksi())
                    <div class="sb-section">
                        <div class="sb-section-label">PENGADAAN &amp; STOK</div>

                        {{-- Accordion: Pembelian --}}
                        @if (Auth::user()->canAccessPo() || Auth::user()->canAccessRetur() || Auth::user()->canAccessHutang())
                            @php
                                $pembelianBadge = (Auth::user()->canAccessPo() ? $sbCounts['po_revision'] : 0)
                                    + (Auth::user()->canAccessHutang() ? ($sbCounts['unbilled_total'] ?? $sbCounts['unbilled_grn']) : 0);
                                $isPembelianActive = request()->routeIs('gudang.po.*', 'gudang.retur.*')
                                    || (request()->routeIs('keuangan.hutang.*') && !request()->routeIs('keuangan.hutang.create_gas'));
                            @endphp
                            <div class="sb-acc {{ $isPembelianActive ? 'is-open has-active' : '' }}" data-acc-key="pembelian">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isPembelianActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="sb-nav-label">Pembelian</span>
                                    @if ($pembelianBadge > 0)
                                        <span class="sb-badge sb-badge-dark sb-parent-badge">{{ $pembelianBadge }}</span>
                                    @endif
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()->canAccessPo())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.po.index') }}" class="sb-tree-item {{ request()->routeIs('gudang.po.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                                        </svg>
                                                        <span class="sb-tree-label">Purchase Order (PO Beli)</span>
                                                        @if ($sbCounts['po_revision'] > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['po_revision'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessRetur())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.retur.index') }}" class="sb-tree-item {{ request()->routeIs('gudang.retur.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l-4-4m0 0l4-4m-4 4h11a4 4 0 010 8h-1" />
                                                        </svg>
                                                        <span class="sb-tree-label">Retur Pembelian Bahan</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessHutang())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.hutang.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.hutang.*') && !request()->routeIs('keuangan.hutang.create_gas') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Faktur Pembelian</span>
                                                        @php $unbilledFakturBadge = $sbCounts['unbilled_total'] ?? $sbCounts['unbilled_grn']; @endphp
                                                        @if ($unbilledFakturBadge > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $unbilledFakturBadge }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Accordion: Penerimaan & QC --}}
                        @if (Auth::user()->canAccessQc() || Auth::user()->canAccessTerima())
                            @php
                                $penerimaanQcBadge = (Auth::user()->canAccessQc() ? $sbCounts['qc_pending'] : 0)
                                    + (Auth::user()->canAccessTerima() ? $sbCounts['grn_pending_queue'] : 0);
                                $isPenerimaanQcActive = request()->routeIs('qc.inbound.*', 'gudang.terima.*', 'gudang.kemasan-sirkular.*');
                            @endphp
                            <div class="sb-acc {{ $isPenerimaanQcActive ? 'is-open has-active' : '' }}" data-acc-key="penerimaan-qc">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isPenerimaanQcActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="sb-nav-label">Penerimaan &amp; QC</span>
                                    @if ($penerimaanQcBadge > 0)
                                        <span class="sb-badge sb-badge-dark sb-parent-badge">{{ $penerimaanQcBadge }}</span>
                                    @endif
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()->canAccessQc())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('qc.inbound.index') }}" class="sb-tree-item {{ (request()->routeIs('qc.inbound.*') && request('view') !== 'mobile') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                                        </svg>
                                                        <span class="sb-tree-label">QC Inbound &amp; Laborat</span>
                                                        @if ($sbCounts['qc_pending'] > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['qc_pending'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessTerima())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.terima.index') }}" class="sb-tree-item {{ request()->routeIs('gudang.terima.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Penerimaan Barang (GRN)</span>
                                                        @if ($sbCounts['grn_pending_queue'] > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['grn_pending_queue'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.kemasan-sirkular.index') }}" class="sb-tree-item {{ request()->routeIs('gudang.kemasan-sirkular.*') && !request()->routeIs('gudang.kemasan-sirkular.mobile') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                        </svg>
                                                        <span class="sb-tree-label">Terima Karton Balikan</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessQc())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('qc.inbound.index', ['view' => 'mobile']) }}" class="sb-tree-item sb-tree-mobile {{ (request()->routeIs('qc.inbound.*') && request('view') === 'mobile') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">QC Lapangan</span>
                                                        <span class="sb-pill-hp">HP</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessTerima())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.kemasan-sirkular.mobile') }}" class="sb-tree-item sb-tree-mobile {{ request()->routeIs('gudang.kemasan-sirkular.mobile') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Checker Karton</span>
                                                        <span class="sb-pill-hp">HP</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Accordion: Gudang & Stok --}}
                        @if (Auth::user()->canAccessStok() || Auth::user()->canAccessAdjustment() || Auth::user()->canAccessStokProduksi())
                            @php
                                $isGudangStokActive = request()->routeIs(
                                    'gudang.stok.index',
                                    'gudang.stok.ledger',
                                    'gudang.stok.rekap*',
                                    'gudang.adjustment.*',
                                    'gudang.transfer.*',
                                    'produksi.stok.index',
                                    'produksi.stok.ledger'
                                );
                            @endphp
                            <div class="sb-acc {{ $isGudangStokActive ? 'is-open has-active' : '' }}" data-acc-key="gudang-stok">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isGudangStokActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                    <span class="sb-nav-label">Gudang &amp; Stok</span>
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()->canAccessStok())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.stok.index') }}" class="sb-tree-item {{ request()->routeIs('gudang.stok.index') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Stok Bahan Baku &amp; Penolong</span>
                                                    </a>
                                                </li>
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.stok.ledger') }}" class="sb-tree-item {{ request()->routeIs('gudang.stok.ledger') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                                                        </svg>
                                                        <span class="sb-tree-label">Kartu Stok Bahan</span>
                                                    </a>
                                                </li>
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.stok.rekap') }}" class="sb-tree-item {{ request()->routeIs('gudang.stok.rekap*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Rekap Saldo &amp; Nilai</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessAdjustment())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.adjustment.index') }}" class="sb-tree-item {{ request()->routeIs('gudang.adjustment.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Stock Opname Fisik</span>
                                                    </a>
                                                </li>
                                            @endif
                                            <li class="sb-tree-node">
                                                <a href="{{ route('gudang.transfer.index') }}" class="sb-tree-item {{ request()->routeIs('gudang.transfer.*') ? 'active' : '' }}">
                                                    <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                                    </svg>
                                                    <span class="sb-tree-label">Transfer Antar-Gudang</span>
                                                </a>
                                            </li>
                                            @if (Auth::user()->canAccessStokProduksi())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.stok.index') }}" class="sb-tree-item {{ request()->routeIs('produksi.stok.index') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Stok WIP &amp; Barang Jadi</span>
                                                    </a>
                                                </li>
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.stok.ledger') }}" class="sb-tree-item {{ request()->routeIs('produksi.stok.ledger') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                                                        </svg>
                                                        <span class="sb-tree-label">Kartu Stok WIP &amp; FG</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- SECTION 3: PRODUKSI & PENJUALAN --}}
                @if (Auth::user()->canAccessProduksiModule() || Auth::user()->canAccessPenjualanModule())
                    <div class="sb-section">
                        <div class="sb-section-label">PRODUKSI &amp; PENJUALAN</div>

                        {{-- Accordion: Produksi --}}
                        @if (Auth::user()->canAccessProduksiModule())
                            @php
                                $produksiBadge = (Auth::user()->canAccessPemakaian() ? $sbCounts['spk_draft'] : 0)
                                    + (Auth::user()->canAccessProduksi() ? $sbCounts['wip_pending'] : 0)
                                    + (Auth::user()->canAccessProduksi() ? ($sbCounts['kemas_operator_submitted'] ?? 0) : 0)
                                    + (Auth::user()->canAccessProduksi() && Auth::user()->canCreateProduksi() ? ($sbCounts['rework_pending'] ?? 0) : 0);
                                $isProduksiActive = request()->routeIs(
                                    'gudang.pemakaian.*',
                                    'produksi.index',
                                    'produksi.create',
                                    'produksi.rework*',
                                    'produksi.packaging.index',
                                    'produksi.packaging.show',
                                    'produksi.packaging.create',
                                    'produksi.packaging.rekap*',
                                    'produksi.packaging.hpp.create',
                                    'produksi.packaging.mobile',
                                    'produksi.mobile*',
                                    'produksi.rekap*',
                                    'produksi.hpp.create',
                                    'produksi.cng-monitoring*',
                                    'produksi.adjust-cng-harian*',
                                    'produksi.adjust-utilitas*'
                                );
                            @endphp
                            <div class="sb-acc {{ $isProduksiActive ? 'is-open has-active' : '' }}" data-acc-key="produksi">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isProduksiActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                    </svg>
                                    <span class="sb-nav-label">Produksi</span>
                                    @if ($produksiBadge > 0)
                                        <span class="sb-badge sb-badge-dark sb-parent-badge">{{ $produksiBadge }}</span>
                                    @endif
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()->canAccessPemakaian())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('gudang.pemakaian.index') }}" class="sb-tree-item {{ request()->routeIs('gudang.pemakaian.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Pemakaian Bahan (SPK)</span>
                                                        @if ($sbCounts['spk_draft'] > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['spk_draft'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessProduksi())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.index') }}" class="sb-tree-item {{ request()->routeIs('produksi.index') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Hasil Olahan Masak (WIP)</span>
                                                        @if ($sbCounts['wip_pending'] > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['wip_pending'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessPackaging())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.packaging.index') }}" class="sb-tree-item {{ request()->routeIs('produksi.packaging.index') || request()->routeIs('produksi.packaging.show') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Pengemasan Barang Jadi</span>
                                                        @if (($sbCounts['kemas_operator_submitted'] ?? 0) > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['kemas_operator_submitted'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessRework())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.rework.index') }}" class="sb-tree-item {{ request()->routeIs('produksi.rework*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                        </svg>
                                                        <span class="sb-tree-label">Sortir Ulang (Rework)</span>
                                                        @if (($sbCounts['rework_pending'] ?? 0) > 0)
                                                            <span class="sb-badge sb-badge-dark" title="{{ $sbCounts['rework_pending'] }} antrean batch menunggu sortir ulang">{{ $sbCounts['rework_pending'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessRekapHpp())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.rekap') }}" class="sb-tree-item {{ request()->routeIs('produksi.rekap*') || request()->routeIs('produksi.packaging.rekap*') || request()->routeIs('produksi.hpp.*') || request()->routeIs('produksi.packaging.hpp.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                                        </svg>
                                                        <span class="sb-tree-label">Buku Rekapitulasi HPP</span>
                                                        @if ($sbCounts['hpp_pending'] > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['hpp_pending'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessCngMonitoring())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.cng-monitoring') }}" class="sb-tree-item {{ request()->routeIs('produksi.cng-monitoring*', 'produksi.adjust-cng-harian*', 'produksi.adjust-utilitas*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Monitoring Gas CNG</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessProduksiMobile())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.mobile') }}" target="_blank" class="sb-tree-item sb-tree-mobile {{ request()->routeIs('produksi.mobile*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Form Hasil Produksi HP</span>
                                                        <span class="sb-pill-hp">HP</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessPackagingMobile())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('produksi.packaging.mobile') }}" target="_blank" class="sb-tree-item sb-tree-mobile {{ request()->routeIs('produksi.packaging.mobile') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Form Packaging</span>
                                                        <span class="sb-pill-hp">HP</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Accordion: Penjualan --}}
                        @if (Auth::user()->canAccessPenjualanModule())
                            @php
                                $penjualanBadge = $sbCounts['so_pending_ship']
                                    + (Auth::user()?->canAccessFaktur() ? ($sbCounts['faktur_unpaid'] ?? 0) : 0);
                                $isPenjualanActive = request()->routeIs(
                                    'penjualan.so.*',
                                    'penjualan.langsung.*',
                                    'penjualan.bahan-penolong.*',
                                    'penjualan.retur.*',
                                    'penjualan.pengeluaran.*',
                                    'penjualan.faktur.*',
                                    'penjualan.laporan.*'
                                );
                            @endphp
                            <div class="sb-acc {{ $isPenjualanActive ? 'is-open has-active' : '' }}" data-acc-key="penjualan">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isPenjualanActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                    </svg>
                                    <span class="sb-nav-label">Penjualan</span>
                                    @if ($penjualanBadge > 0)
                                        <span class="sb-badge sb-badge-dark sb-parent-badge">{{ $penjualanBadge }}</span>
                                    @endif
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()?->canAccessSo())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('penjualan.so.index') }}" class="sb-tree-item {{ request()->routeIs('penjualan.so.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                                        </svg>
                                                        <span class="sb-tree-label">PO Penjualan (SO)</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()?->canAccessDirectSales())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('penjualan.langsung.index') }}" class="sb-tree-item {{ request()->routeIs('penjualan.langsung.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Penjualan Langsung</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()?->canAccessPenjualanBp())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('penjualan.bahan-penolong.index') }}" class="sb-tree-item {{ request()->routeIs('penjualan.bahan-penolong.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Penjualan Bumbu &amp; BP</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()?->canAccessPengeluaran())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('penjualan.pengeluaran.index') }}" class="sb-tree-item {{ request()->routeIs('penjualan.pengeluaran.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                                                        </svg>
                                                        <span class="sb-tree-label">Pengeluaran Barang (SJ)</span>
                                                        @if ($sbCounts['so_pending_ship'] > 0)
                                                            <span class="sb-badge sb-badge-dark" title="{{ $sbCounts['so_pending_ship'] }} antrean PO menunggu pengeluaran barang">{{ $sbCounts['so_pending_ship'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()?->canAccessFaktur())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('penjualan.faktur.index') }}" class="sb-tree-item {{ request()->routeIs('penjualan.faktur.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Faktur Penjualan &amp; Piutang</span>
                                                        @if (($sbCounts['faktur_unpaid'] ?? 0) > 0)
                                                            <span class="sb-badge sb-badge-dark" title="{{ $sbCounts['faktur_unpaid'] }} faktur menunggu pelunasan">{{ $sbCounts['faktur_unpaid'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()?->canAccessSo() || Auth::user()?->canAccessFaktur() || Auth::user()?->isSuperAdmin())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('penjualan.laporan.index') }}" class="sb-tree-item {{ request()->routeIs('penjualan.laporan.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Rekapitulasi Penjualan</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()?->canAccessReturPenjualan())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('penjualan.retur.index') }}" class="sb-tree-item {{ request()->routeIs('penjualan.retur.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l-4-4m0 0l4-4m-4 4h11a4 4 0 010 8h-1" />
                                                        </svg>
                                                        <span class="sb-tree-label">Retur Penjualan</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- SECTION 4: KEUANGAN & AKUNTANSI --}}
                @if (Auth::user()->canAccessTransaksiKeuangan() || Auth::user()->canAccessAkuntansi())
                    <div class="sb-section">
                        <div class="sb-section-label">KEUANGAN &amp; AKUNTANSI</div>

                        {{-- Accordion: Keuangan (Kasir) --}}
                        @if (Auth::user()->canAccessTransaksiKeuangan())
                            @php
                                $keuanganBadge = (Auth::user()->canAccessBayarPiutang() ? ($sbCounts['piutang_terbuka'] ?? 0) : 0)
                                    + (Auth::user()->canAccessBayarHutang() ? ($sbCounts['hutang_terbuka'] ?? 0) : 0);
                                $isKeuanganActive = request()->routeIs(
                                    'keuangan.kas_bank.*',
                                    'keuangan.kas_masuk.*',
                                    'keuangan.bayar_piutang.*',
                                    'keuangan.bayar.*',
                                    'keuangan.kas_keluar.*'
                                );
                            @endphp
                            <div class="sb-acc {{ $isKeuanganActive ? 'is-open has-active' : '' }}" data-acc-key="keuangan">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isKeuanganActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="sb-nav-label">Keuangan (Kasir)</span>
                                    @if ($keuanganBadge > 0)
                                        <span class="sb-badge sb-badge-dark sb-parent-badge">{{ $keuanganBadge }}</span>
                                    @endif
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()->canAccessKasBank())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.kas_bank.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.kas_bank.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Saldo &amp; Mutasi Kas/Bank</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessKasMasuk())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.kas_masuk.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.kas_masuk.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13l-3 3m0 0l-3-3m3 3V8m0 13a9 9 0 110-18 9 9 0 010 18z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Kas Masuk (BKM)</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessBayarPiutang())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.bayar_piutang.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.bayar_piutang.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Terima Pembayaran Customer</span>
                                                        @if (($sbCounts['piutang_terbuka'] ?? 0) > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['piutang_terbuka'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessBayarHutang())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.bayar.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.bayar.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Bayar Hutang Supplier</span>
                                                        @if (($sbCounts['hutang_terbuka'] ?? 0) > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['hutang_terbuka'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessKasKeluar())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.kas_keluar.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.kas_keluar.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 11l3-3m0 0l3 3m-3-3v8m0-13a9 9 0 110 18 9 9 0 010-18z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Kas Keluar Operasional</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Accordion: Akuntansi --}}
                        @if (Auth::user()->canAccessAkuntansi())
                            @php
                                $akuntansiBadge = Auth::user()->canAccessVerifikasiJurnal() ? $sbCounts['total_pending_jurnal'] : 0;
                                $isAkuntansiActive = request()->routeIs(
                                    'keuangan.verifikasi_jurnal.*',
                                    'keuangan.jurnal.*',
                                    'keuangan.buku_besar.*',
                                    'keuangan.coa.*',
                                    'master.kategori_pengeluaran.*',
                                    'master.kategori_penerimaan.*',
                                    'keuangan.laporan.index',
                                    'keuangan.laporan.laba_rugi',
                                    'keuangan.laporan.neraca',
                                    'keuangan.laporan.arus_kas',
                                    'keuangan.laporan.neraca_saldo'
                                ) || request()->is('keuangan/laporan');
                            @endphp
                            <div class="sb-acc {{ $isAkuntansiActive ? 'is-open has-active' : '' }}" data-acc-key="akuntansi">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isAkuntansiActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span class="sb-nav-label">Akuntansi</span>
                                    @if ($akuntansiBadge > 0)
                                        <span class="sb-badge sb-badge-dark sb-parent-badge">{{ $akuntansiBadge }}</span>
                                    @endif
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()->canAccessVerifikasiJurnal())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.verifikasi_jurnal.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.verifikasi_jurnal.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Verifikasi Jurnal</span>
                                                        @if ($sbCounts['total_pending_jurnal'] > 0)
                                                            <span class="sb-badge sb-badge-dark">{{ $sbCounts['total_pending_jurnal'] }}</span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessJurnal())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.jurnal.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.jurnal.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                                        </svg>
                                                        <span class="sb-tree-label">Jurnal Umum</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessBukuBesar())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.buku_besar.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.buku_besar.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                                        </svg>
                                                        <span class="sb-tree-label">Buku Besar</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessCoa())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.coa.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.coa.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                                                        </svg>
                                                        <span class="sb-tree-label">Daftar Akun (COA)</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessKategoriPengeluaran())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.kategori_pengeluaran.index') }}" class="sb-tree-item {{ request()->routeIs('master.kategori_pengeluaran.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Kategori Kas Keluar</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessKategoriPenerimaan())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.kategori_penerimaan.index') }}" class="sb-tree-item {{ request()->routeIs('master.kategori_penerimaan.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Kategori Kas Masuk</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessLaporanRingkasan())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.laporan.index') }}" class="sb-tree-item {{ (request()->routeIs('keuangan.laporan.index') || request()->is('keuangan/laporan')) ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Ringkasan Eksekutif</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessLaporanLabaRugi())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.laporan.laba_rugi') }}" class="sb-tree-item {{ request()->routeIs('keuangan.laporan.laba_rugi') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                                        </svg>
                                                        <span class="sb-tree-label">Laporan Laba Rugi</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessLaporanNeraca())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.laporan.neraca') }}" class="sb-tree-item {{ request()->routeIs('keuangan.laporan.neraca') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                                                        </svg>
                                                        <span class="sb-tree-label">Neraca Keuangan</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessLaporanArusKas())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.laporan.arus_kas') }}" class="sb-tree-item {{ request()->routeIs('keuangan.laporan.arus_kas') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Laporan Arus Kas</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessLaporanNeracaSaldo())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.laporan.neraca_saldo') }}" class="sb-tree-item {{ request()->routeIs('keuangan.laporan.neraca_saldo') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Neraca Saldo</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- SECTION 5: SDM & SISTEM --}}
                @if (Auth::user()->canAccessKaryawan() || Auth::user()->canAccessManajemenKaryawan() || Auth::user()->canAccessMasterData() || Auth::user()->canManageUsers() || Auth::user()->isSuperAdmin() || Auth::user()->canAccessJurnal() || Auth::user()->canAccessCoa())
                    <div class="sb-section">
                        <div class="sb-section-label">SDM &amp; SISTEM</div>

                        {{-- Accordion: Karyawan / SDM --}}
                        @if (Auth::user()->canAccessKaryawan() || Auth::user()->canAccessManajemenKaryawan())
                            @php
                                $isSdmActive = request()->routeIs(
                                    'master.karyawan.*',
                                    'manajemen.fingerprint.*',
                                    'manajemen.jadwal.*',
                                    'manajemen.absensi.*',
                                    'manajemen.payroll.*',
                                    'manajemen.payroll_harian.*'
                                );
                            @endphp
                            <div class="sb-acc {{ $isSdmActive ? 'is-open has-active' : '' }}" data-acc-key="sdm">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isSdmActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="sb-nav-label">Karyawan / SDM</span>
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()->canAccessKaryawan())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.karyawan.index') }}" class="sb-tree-item {{ request()->routeIs('master.karyawan.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Data Master Karyawan</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessFingerprint())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('manajemen.fingerprint.index') }}" class="sb-tree-item {{ request()->routeIs('manajemen.fingerprint.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Fingerprint Karyawan</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessAbsensi())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('manajemen.jadwal.index') }}" class="sb-tree-item {{ request()->routeIs('manajemen.jadwal.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Jadwal &amp; Shift Kerja</span>
                                                    </a>
                                                </li>
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('manajemen.absensi.index') }}" class="sb-tree-item {{ request()->routeIs('manajemen.absensi.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Presensi &amp; Kehadiran</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessPayroll())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('manajemen.payroll.index') }}" class="sb-tree-item {{ request()->routeIs('manajemen.payroll.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Rekap Gaji &amp; Payroll</span>
                                                    </a>
                                                </li>
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('manajemen.payroll_harian.index') }}" class="sb-tree-item {{ request()->routeIs('manajemen.payroll_harian.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Rincian Payroll Harian</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Accordion: Master & Sistem --}}
                        @if (Auth::user()->canAccessMasterData() || Auth::user()->canManageUsers() || Auth::user()->isSuperAdmin() || Auth::user()->canAccessJurnal() || Auth::user()->canAccessCoa())
                            @php
                                $isMasterSistemActive = request()->routeIs(
                                    'master.barang.*',
                                    'master.satuan.*',
                                    'master.resep.*',
                                    'master.lini_produksi.*',
                                    'master.supplier.*',
                                    'master.customer.*',
                                    'master.perusahaan.*',
                                    'master.gudang.*',
                                    'master.pajak.*',
                                    'keuangan.pengaturan_jurnal.*',
                                    'admin.users.index',
                                    'admin.users.permissions*',
                                    'admin.roles.*'
                                );
                            @endphp
                            <div class="sb-acc {{ $isMasterSistemActive ? 'is-open has-active' : '' }}" data-acc-key="master-sistem">
                                <button type="button" class="sb-acc-trigger" onclick="toggleSbAccordion(this)" aria-expanded="{{ $isMasterSistemActive ? 'true' : 'false' }}">
                                    <svg class="sb-nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="sb-nav-label">Master &amp; Sistem</span>
                                    <svg class="sb-acc-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 6l6 6-6 6" />
                                    </svg>
                                </button>
                                <div class="sb-acc-panel">
                                    <div class="sb-acc-inner">
                                        <ul class="sb-tree-list">
                                            @if (Auth::user()->isSuperAdmin() || Auth::user()->canDo('master_barang_view'))
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.barang.index') }}" class="sb-tree-item {{ request()->routeIs('master.barang.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Katalog Master Barang</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessSatuan())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.satuan.index') }}" class="sb-tree-item {{ request()->routeIs('master.satuan.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                                                        </svg>
                                                        <span class="sb-tree-label">Satuan Ukur (UoM)</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessResep())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.resep.index') }}" class="sb-tree-item {{ request()->routeIs('master.resep.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Formula Resep (BOM)</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessLiniProduksi())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.lini_produksi.index') }}" class="sb-tree-item {{ request()->routeIs('master.lini_produksi.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                                        </svg>
                                                        <span class="sb-tree-label">Lini Produksi</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessSupplier())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.supplier.index') }}" class="sb-tree-item {{ request()->routeIs('master.supplier.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Master Supplier</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessCustomer())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.customer.index') }}" class="sb-tree-item {{ request()->routeIs('master.customer.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Master Customer</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessPerusahaan())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.perusahaan.index') }}" class="sb-tree-item {{ request()->routeIs('master.perusahaan.*', 'master.gudang.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Perusahaan &amp; Fasilitas</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canAccessPajak())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('master.pajak.index') }}" class="sb-tree-item {{ request()->routeIs('master.pajak.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Master Pajak &amp; Tarif</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->isSuperAdmin() || Auth::user()->canAccessJurnal() || Auth::user()->canAccessCoa())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('keuangan.pengaturan_jurnal.index') }}" class="sb-tree-item {{ request()->routeIs('keuangan.pengaturan_jurnal.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                                        </svg>
                                                        <span class="sb-tree-label">Pemetaan Jurnal Otomatis</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if (Auth::user()->canManageUsers())
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('admin.roles.index') }}" class="sb-tree-item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Manajemen Peran (Roles)</span>
                                                    </a>
                                                </li>
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('admin.users.permissions') }}" class="sb-tree-item {{ request()->routeIs('admin.users.permissions*') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Matriks Hak Akses</span>
                                                    </a>
                                                </li>
                                                <li class="sb-tree-node">
                                                    <a href="{{ route('admin.users.index') }}" class="sb-tree-item {{ request()->routeIs('admin.users.index') ? 'active' : '' }}">
                                                        <svg class="sb-tree-icon" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                        </svg>
                                                        <span class="sb-tree-label">Pengguna Sistem (Users)</span>
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="sb-search-empty" id="sbSearchEmpty">
                    <div class="sb-search-empty-title">Menu tidak ditemukan</div>
                    <div>Coba kata kunci lain atau tekan Esc untuk reset.</div>
                </div>
            </nav>
        @else
            <nav class="sb-nav" id="sbNav"></nav>
        @endauth

        {{-- STICKY FOOTER PROFILE --}}
        <div class="sb-footer">
            @auth
                @php
                    $roleBg = '#0284c7';
                    $roleLabel = Auth::user()->role_cd;
                    $roleTheme = 'role-badge-default';
                    if (Auth::user()->isSuperAdmin()) {
                        $roleBg = '#dc2626';
                        $roleTheme = 'role-badge-superadmin';
                    } elseif (Auth::user()->isProduksi()) {
                        $roleBg = '#ea580c';
                        $roleTheme = 'role-badge-produksi';
                    } elseif (Auth::user()->isPurchasing()) {
                        $roleBg = '#d97706';
                        $roleTheme = 'role-badge-purchasing';
                    } elseif (Auth::user()->isGudang()) {
                        $roleBg = '#059669';
                        $roleTheme = 'role-badge-gudang';
                    }
                    $nameParts = explode(' ', trim(Auth::user()->name));
                    $userInitials = count($nameParts) > 1
                        ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1))
                        : strtoupper(substr(Auth::user()->name, 0, 2));
                @endphp

                <div class="sb-footer-row">
                    <button type="button" id="sbProfileTrigger" class="sb-profile-trigger"
                        onclick="toggleProfileMenu(event)" aria-expanded="false" aria-haspopup="true"
                        title="Profil &amp; Pengaturan Akun">
                        <div class="sb-avatar" style="background: {{ $roleBg }};">
                            <span>{{ $userInitials }}</span>
                            <span class="sb-online-dot"></span>
                        </div>
                        <div class="sb-profile-meta">
                            <div class="sb-profile-name">{{ Auth::user()->name }}</div>
                            <div class="sb-profile-sub">
                                <span class="sb-role-pill {{ $roleTheme }}">{{ $roleLabel }}</span>
                                @if (Auth::user()->gudang)
                                    <span class="sb-loc-text">{{ Auth::user()->gudang->gudang_cd ?? Auth::user()->gudang->gudang_nm }}</span>
                                @endif
                            </div>
                        </div>
                        <svg class="sb-profile-chevron" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                        </svg>
                    </button>

                    <form action="{{ route('logout') }}" method="POST" style="display: inline; flex-shrink: 0;">
                        @csrf
                        <button type="submit" class="sb-quick-logout" title="Keluar / Logout Cepat" aria-label="Logout">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </button>
                    </form>
                </div>

                <div class="sb-profile-menu" id="sbProfileMenu" role="menu">
                    <div class="sb-pm-header">
                        <div class="sb-pm-avatar" style="background: {{ $roleBg }};">
                            {{ $userInitials }}
                        </div>
                        <div class="sb-pm-info">
                            <div class="sb-pm-name">{{ Auth::user()->name }}</div>
                            <div style="margin-top: 2px;">
                                <span class="sb-role-pill {{ $roleTheme }}">{{ $roleLabel }}</span>
                            </div>
                            <div class="sb-pm-meta">
                                @if (Auth::user()->email)
                                    <span>{{ Auth::user()->email }}</span>
                                @endif
                                @if (Auth::user()->gudang)
                                    <span>Lokasi: {{ Auth::user()->gudang->gudang_nm }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if (Auth::user()->canManageUsers() || Auth::user()->canAccessPortalAtasan())
                        <div class="sb-pm-actions">
                            @if (Auth::user()->canManageUsers())
                                <a href="{{ route('admin.users.index') }}" class="sb-pm-action-link">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <span>Kelola Akun &amp; Hak Akses</span>
                                </a>
                            @endif
                            @if (Auth::user()->canAccessPortalAtasan())
                                <a href="{{ route(Auth::user()->getPortalAtasanEntryRoute()) }}" class="sb-pm-action-link is-danger">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    <span>Portal Pimpinan</span>
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="sb-pm-switch">
                        <div class="sb-pm-switch-head">
                            <span>Ganti Pengguna Cepat</span>
                            <span class="sb-pm-switch-tag">Dev / Testing</span>
                        </div>
                        <div class="sb-pm-switch-list">
                            @php
                                $switchUsers = \App\Models\User::where('active_st', true)->where('deleted_st', false)->orderBy('id')->get();
                            @endphp
                            @foreach ($switchUsers as $su)
                                @php
                                    $suParts = explode(' ', trim($su->name));
                                    $suInitials = count($suParts) > 1
                                        ? strtoupper(substr($suParts[0], 0, 1) . substr($suParts[1], 0, 1))
                                        : strtoupper(substr($su->name, 0, 2));
                                    $suBg = '#64748b';
                                    if ($su->isSuperAdmin())
                                        $suBg = '#dc2626';
                                    elseif ($su->isProduksi())
                                        $suBg = '#ea580c';
                                    elseif ($su->isPurchasing())
                                        $suBg = '#d97706';
                                    elseif ($su->isGudang())
                                        $suBg = '#059669';
                                    $isCurrent = $su->id === Auth::id();
                                @endphp
                                <a href="{{ route('quick.login', $su->id) }}"
                                    class="sb-pm-switch-item {{ $isCurrent ? 'active' : '' }}">
                                    <div class="sb-pm-switch-avatar" style="background: {{ $suBg }};">
                                        {{ $suInitials }}
                                    </div>
                                    <div class="sb-pm-switch-meta">
                                        <div class="sb-pm-switch-name">{{ $su->name }}</div>
                                        <div class="sb-pm-switch-role">
                                            <span>{{ $su->role_cd }}</span>
                                            @if ($su->gudang)
                                                <span>&bull; {{ $su->gudang->gudang_cd ?? $su->gudang->gudang_nm }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($isCurrent)
                                        <span class="sb-pm-switch-active">Aktif</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="sb-pm-footer">
                        <form action="{{ route('logout') }}" method="POST" style="margin: 0; width: 100%;">
                            @csrf
                            <button type="submit" class="sb-pm-logout">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Keluar dari Sistem (Sign Out)</span>
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm" style="width: 100%; justify-content: center;">
                    Masuk / Login
                </a>
            @endauth
        </div>
    </aside>

    <main>
        @yield('content')
    </main>

    <footer>
        &copy; {{ date('Y') }} ERP PT Mirasa Food Industry &bull; Pabrik Pengolahan F&amp;B Singkong
    </footer>

    <script src="{{ asset('js/layouts/sidebar.js') }}?v={{ filemtime(public_path('js/layouts/sidebar.js')) }}"></script>
    <script>
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('show');
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('show');
            }
        }

        window.addEventListener('click', function (e) {
            if (e.target.classList.contains('modal-backdrop')) {
                e.target.classList.remove('show');
            }
        });

        window.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-backdrop.show').forEach(m => m.classList.remove('show'));
            }
        });

        // AJAX Helper untuk auto-generate kode master
        async function fetchNextCode(type, targetInputId, extraParams = {}) {
            const input = document.getElementById(targetInputId);
            if (!input) return;

            let url = '{{ route("ajax.generate_code") }}?type=' + encodeURIComponent(type);
            for (const [key, value] of Object.entries(extraParams)) {
                if (value) url += '&' + encodeURIComponent(key) + '=' + encodeURIComponent(value);
            }

            try {
                const btn = document.querySelector(`[data-target="${targetInputId}"]`);
                if (btn) {
                    btn.classList.add('loading');
                    btn.disabled = true;
                }

                const res = await fetch(url);
                const data = await res.json();
                if (data.status === 'success' && data.code) {
                    input.value = data.code;
                }

                if (btn) {
                    btn.classList.remove('loading');
                    btn.disabled = false;
                }
            } catch (err) {
                console.error('Gagal mengambil kode otomatis:', err);
            }
        }

        // Debounce helper untuk meng-generate kode dari nama saat user selesai mengetik
        let debounceTimers = {};
        function debounceCodeFromName(type, nameInputId, codeInputId, extraParams = {}) {
            clearTimeout(debounceTimers[codeInputId]);
            debounceTimers[codeInputId] = setTimeout(() => {
                const nameInput = document.getElementById(nameInputId);
                const codeInput = document.getElementById(codeInputId);
                const nameVal = nameInput ? nameInput.value.trim() : '';

                if (nameVal && nameVal.length >= 3 && codeInput) {
                    fetchNextCode(type, codeInputId, { ...extraParams, name: nameVal });
                }
            }, 500);
        }

        // Global Standar Smart Action Dropdown (Auto-fallback ke seluruh modul ERP)
        let globalActiveActionDropdown = null;
        window.toggleSmartActionDropdown = function (button, event, menuId) {
            if (event) {
                event.stopPropagation();
                event.preventDefault();
            }
            const menu = document.getElementById(menuId);
            if (!menu) return;

            if (globalActiveActionDropdown === menu) {
                menu.style.display = 'none';
                button.classList.remove('active');
                globalActiveActionDropdown = null;
                return;
            }

            if (globalActiveActionDropdown) {
                globalActiveActionDropdown.style.display = 'none';
                document.querySelectorAll('.btn-action-trigger.active').forEach(b => b.classList.remove('active'));
            }

            const rect = button.getBoundingClientRect();
            const menuWidth = 195;
            const windowWidth = window.innerWidth;
            const windowHeight = window.innerHeight;

            let left = rect.right - menuWidth;
            if (left < 10) left = 10;
            if (left + menuWidth > windowWidth - 10) {
                left = windowWidth - menuWidth - 10;
            }

            let top = rect.bottom + 4;
            const estimatedHeight = 130;
            if (top + estimatedHeight > windowHeight - 10 && rect.top > estimatedHeight) {
                top = rect.top - estimatedHeight - 4;
            }

            menu.style.position = 'fixed';
            menu.style.top = top + 'px';
            menu.style.left = left + 'px';
            menu.style.display = 'block';
            button.classList.add('active');
            globalActiveActionDropdown = menu;
        };

        document.addEventListener('click', function (e) {
            if (globalActiveActionDropdown && !globalActiveActionDropdown.contains(e.target) && !e.target.closest('.btn-action-trigger')) {
                globalActiveActionDropdown.style.display = 'none';
                document.querySelectorAll('.btn-action-trigger.active').forEach(b => b.classList.remove('active'));
                globalActiveActionDropdown = null;
            }
        });

        window.addEventListener('scroll', function (e) {
            if (globalActiveActionDropdown) {
                if (e.target && (globalActiveActionDropdown.contains(e.target) || (e.target.closest && e.target.closest('.action-dropdown-menu')))) {
                    return;
                }
                globalActiveActionDropdown.style.display = 'none';
                document.querySelectorAll('.btn-action-trigger.active').forEach(b => b.classList.remove('active'));
                globalActiveActionDropdown = null;
            }
        }, true);
    </script>
    @php
        $erpFlashMessages = [
            'success' => session('success'),
            'warning' => session('warning'),
            'error' => session('error'),
            'errors' => (isset($errors) && $errors->any()) ? $errors->all() : [],
        ];
    @endphp
    <script>
        window.erpFlashMessages = @json($erpFlashMessages);
        window.ERP_ACTIVE_PPN_RATE = {{ \App\Models\MasterData\MstPajak::getActiveSalesPpnRate() }};
        window.ERP_ACTIVE_PPN_LABEL = @json(\App\Models\MasterData\MstPajak::getActiveSalesPpnLabel());
    </script>
    <script src="{{ asset('js/layouts/erp-toast.js') }}?v={{ filemtime(public_path('js/layouts/erp-toast.js')) }}"></script>
    <script>
        (function () {
            function syncErpAutoHideReset(btn) {
                const scope = btn.closest('form, .sj-filter-bar, .fk-filter-bar, .rt-filter-bar, .po-filter-form, .lap-table-filter-bar, .ledger-filter-form') || btn.parentElement;
                if (!scope) return;
                let hasActive = false;
                scope.querySelectorAll('input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select').forEach(function (el) {
                    if (el.disabled) return;
                    const val = (el.value || '').trim();
                    const upper = val.toUpperCase();
                    if (val !== '' && upper !== 'ALL' && upper !== 'SEMUA') {
                        hasActive = true;
                    }
                });
                btn.classList.toggle('is-reset-hidden', !hasActive);
            }

            function initErpAutoHideResets() {
                document.querySelectorAll('.btn-erp-reset[data-auto-hide="true"]').forEach(function (btn) {
                    syncErpAutoHideReset(btn);
                    const scope = btn.closest('form, .sj-filter-bar, .fk-filter-bar, .rt-filter-bar, .po-filter-form, .lap-table-filter-bar, .ledger-filter-form') || btn.parentElement;
                    if (scope && !scope.__erpAutoHideResetBound) {
                        scope.__erpAutoHideResetBound = true;
                        const update = function () {
                            scope.querySelectorAll('.btn-erp-reset[data-auto-hide="true"]').forEach(syncErpAutoHideReset);
                        };
                        scope.addEventListener('input', update);
                        scope.addEventListener('change', update);
                        scope.addEventListener('click', function () { setTimeout(update, 30); });
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initErpAutoHideResets);
            } else {
                initErpAutoHideResets();
            }
        })();
    </script>
    <script src="{{ asset('js/components/row-stepper.js') }}?v={{ filemtime(public_path('js/components/row-stepper.js')) }}"></script>
    @stack('scripts')
</body>

</html>
